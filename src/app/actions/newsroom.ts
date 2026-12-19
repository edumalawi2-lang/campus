"use server";

import { randomUUID } from "node:crypto";
import { redirect } from "next/navigation";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { inspectImage } from "@/lib/image-upload";
import { createSupabaseServerClient } from "@/lib/supabase/server";
import { revalidatePath } from "next/cache";

function text(formData: FormData, key: string) {
  const value = formData.get(key);
  return typeof value === "string" ? value.trim() : "";
}

function slugify(value: string) {
  return value
    .normalize("NFKD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "")
    .slice(0, 150);
}

type ArticleAssistantResult =
  | { ok: true; text: string }
  | { ok: false; error: string };

type GeminiInteractionResponse = {
  status?: string;
  steps?: Array<{
    type?: string;
    content?: Array<{ type?: string; text?: string }>;
  }>;
  error?: { message?: string };
};

type ConversationMessage = {
  role: "user" | "assistant";
  text: string;
};

function conversationFromFormData(formData: FormData): ConversationMessage[] | null {
  const raw = text(formData, "conversation");
  if (!raw) return [];
  try {
    const parsed: unknown = JSON.parse(raw);
    if (!Array.isArray(parsed) || parsed.length > 30) return null;
    const messages: ConversationMessage[] = [];
    for (const entry of parsed) {
      if (
        typeof entry !== "object" ||
        entry === null ||
        !("role" in entry) ||
        !("text" in entry) ||
        (entry.role !== "user" && entry.role !== "assistant") ||
        typeof entry.text !== "string" ||
        entry.text.length > 50000
      ) {
        return null;
      }
      messages.push({ role: entry.role, text: entry.text });
    }
    return messages;
  } catch {
    return null;
  }
}

export async function assistArticle(formData: FormData): Promise<ArticleAssistantResult> {
  const user = await getCurrentUser();
  if (!user || !hasAnyRole(user, ["admin", "reporter", "writer", "editor"])) {
    return { ok: false, error: "Sign in with newsroom writing access to use AI assistance." };
  }

  const mode = text(formData, "mode");
  const instruction = text(formData, "instruction");
  const sourceText = text(formData, "source_text");
  const conversation = conversationFromFormData(formData);
  if (!["write", "edit", "polish"].includes(mode)) {
    return { ok: false, error: "Choose a valid AI assistance mode." };
  }
  if (instruction.length > 1000 || sourceText.length > 50000) {
    return { ok: false, error: "The AI request is too long." };
  }
  if (conversation === null) {
    return { ok: false, error: "The conversation history is invalid." };
  }
  if (mode === "write" && instruction.length < 10) {
    return { ok: false, error: "Describe what you want the article to cover." };
  }
  if (mode !== "write" && sourceText.length < 30) {
    return { ok: false, error: "Add at least 30 characters of story text to edit or polish." };
  }

  const apiKey = process.env.GEMINI_API_KEY;
  if (!apiKey) {
    return { ok: false, error: "AI assistance is not configured." };
  }

  const systemInstruction =
    "You are Campus Buzz's newsroom writing assistant. Help a Mzuzu University student journalist write accurate, clear, engaging campus news. Preserve facts and names from the provided text. Never invent quotes, statistics, events, or sources. Use a professional newspaper tone. Return only the article text, without headings, explanations, or markdown.";
  const taskInstruction =
    mode === "write"
      ? "Write a complete article from the user's notes."
      : mode === "edit"
        ? "Edit and restructure the article for clarity, accuracy, flow, and strong newsroom style."
        : "Polish the article for grammar, spelling, sentence flow, and concise professional style.";
  const conversationText = conversation
    .map((message) => `${message.role === "user" ? "User" : "Assistant"}: ${message.text}`)
    .join("\n\n");
  const input =
    mode === "write"
      ? `${taskInstruction}\n\nConversation so far:\n${conversationText || "No previous messages."}\n\nLatest user request:\n${instruction}`
      : `${taskInstruction}\n\nConversation so far:\n${conversationText || "No previous messages."}\n\nAdditional direction:\n${instruction || "No additional direction."}\n\nArticle text:\n${sourceText}`;

  let response: Response;
  const abortController = new AbortController();
  const timeout = setTimeout(() => abortController.abort(), 45_000);
  try {
    response = await fetch(
      "https://generativelanguage.googleapis.com/v1beta/interactions",
      {
        method: "POST",
        headers: {
          "Api-Revision": "2026-05-20",
          "Content-Type": "application/json",
          "x-goog-api-key": apiKey,
        },
        body: JSON.stringify({
          model: "gemini-3.5-flash",
          system_instruction: systemInstruction,
          input,
          generation_config: {
            thinking_level: "low",
            max_output_tokens: 3000,
          },
        }),
        cache: "no-store",
        signal: abortController.signal,
      },
    );
  } catch {
    return { ok: false, error: "The AI service could not be reached." };
  } finally {
    clearTimeout(timeout);
  }

  let data: GeminiInteractionResponse;
  try {
    data = await response.json() as GeminiInteractionResponse;
  } catch {
    return { ok: false, error: "The AI service returned an unreadable response." };
  }

  if (!response.ok) {
    return {
      ok: false,
      error: data.error?.message || `The AI service returned an error (${response.status}).`,
    };
  }

  const output = data.steps
    ?.filter((step) => step.type === "model_output")
    .flatMap((step) => step.content ?? [])
    .filter((content) => content.type === "text" && typeof content.text === "string")
    .map((content) => content.text)
    .join("\n")
    .trim();
  if (!output) {
    return { ok: false, error: "The AI service did not return article text." };
  }

  return { ok: true, text: output };
}

export async function saveArticle(formData: FormData) {
  const user = await getCurrentUser();
  if (!user || !hasAnyRole(user, ["admin", "reporter", "writer", "editor"])) {
    redirect("/dashboard?error=access");
  }

  const articleId = text(formData, "article_id");
  const title = text(formData, "title");
  const excerpt = text(formData, "excerpt");
  const body = text(formData, "body");
  const categoryId = Number(text(formData, "category_id"));
  const isFlash = formData.get("is_flash") === "on";
  const isTop = formData.get("is_top") === "on";
  const isBreaking = formData.get("is_breaking") === "on";
  const isTrending = formData.get("is_trending") === "on";
  const image = formData.get("featured_image");
  const hasFile = image instanceof File && image.size > 0;
  if (
    title.length < 5 ||
    title.length > 180 ||
    excerpt.length < 10 ||
    excerpt.length > 500 ||
    body.length < 30 ||
    body.length > 50000 ||
    !Number.isSafeInteger(categoryId) ||
    categoryId < 1
  ) {
    redirect("/dashboard/stories?error=invalid");
  }
  const imageData = hasFile && image instanceof File ? await inspectImage(image) : null;
  if (hasFile && !imageData) redirect("/dashboard/stories?error=image");

  const supabase = await createSupabaseServerClient();
  let existingImage: string | null = null;
  if (articleId) {
    const { data: existing, error } = await supabase
      .from("articles")
      .select("id, author_id, status, featured_image")
      .eq("id", articleId)
      .maybeSingle();
    if (error) throw new Error(`Could not load the draft before saving: ${error.message}`);
    if (!existing || (existing.author_id !== user.id && !user.roles.includes("admin"))) {
      redirect("/dashboard/stories?error=not-found");
    }
    if (existing.status === "published" || (existing.status !== "draft" && !user.roles.includes("admin"))) {
      redirect("/dashboard/stories?error=locked");
    }
    existingImage = existing.featured_image;
  }

  let featuredImage = existingImage;
  let uploadedPath: string | null = null;
  if (imageData && image instanceof File) {
    uploadedPath = `${user.id}/${randomUUID()}.${imageData.extension}`;
    const { error } = await supabase.storage
      .from("newsroom-media")
      .upload(uploadedPath, imageData.bytes, {
        contentType: image.type,
        upsert: false,
      });
    if (error) redirect("/dashboard/stories?error=upload");
    featuredImage = uploadedPath;
  }

  const record = {
    category_id: categoryId,
    slug: `${slugify(title) || "campus-story"}-${randomUUID().slice(0, 8)}`,
    title,
    excerpt,
    body,
    featured_image: featuredImage,
    is_flash: isFlash,
    is_top: isTop,
    is_breaking: isBreaking,
    is_trending: isTrending,
    review_note: "",
    updated_at: new Date().toISOString(),
  };
  const query = articleId
    ? supabase.from("articles").update(record).eq("id", articleId).select("id").single()
    : supabase.from("articles").insert({ ...record, author_id: user.id, status: "draft" }).select("id").single();
  const { data: saved, error: saveError } = await query;

  if (saveError || !saved) {
    if (uploadedPath) {
      const { error: cleanupError } = await supabase.storage
        .from("newsroom-media")
        .remove([uploadedPath]);
      if (cleanupError) {
        throw new Error(
          `Could not save the story (${saveError?.message ?? "unknown error"}) or remove its unused image (${cleanupError.message}).`,
        );
      }
    }
    redirect("/dashboard/stories?error=save");
  }

  redirect(`/dashboard/stories/${saved.id}?saved=1`);
}

export async function submitArticle(formData: FormData) {
  const user = await getCurrentUser();
  const articleId = text(formData, "article_id");
  if (!user || !hasAnyRole(user, ["admin", "reporter", "writer", "editor"])) {
    redirect("/dashboard?error=access");
  }
  const supabase = await createSupabaseServerClient();
  const { error } = await supabase.rpc("submit_article", { article_id: articleId });
  if (error) redirect(`/dashboard/stories/${articleId}?error=submit`);
  redirect("/dashboard/stories?submitted=1");
}

export async function reviewArticle(formData: FormData) {
  const user = await getCurrentUser();
  const articleId = text(formData, "article_id");
  const action = text(formData, "review_action");
  const feedback = text(formData, "feedback");
  if (!user || !hasAnyRole(user, ["admin", "publisher"])) {
    redirect("/dashboard?error=access");
  }
  const supabase = await createSupabaseServerClient();
  const { error } = await supabase.rpc("review_article", {
    article_id: articleId,
    review_action: action,
    feedback,
  });
  if (error) redirect(`/dashboard/stories/${articleId}?error=review`);
  redirect(
    action === "publish"
      ? "/dashboard/stories?published=1"
      : "/dashboard/stories?reviewed=1",
  );
}

export async function reviewRoleRequest(formData: FormData) {
  const user = await getCurrentUser();
  if (!user?.roles.includes("admin")) redirect("/dashboard?error=access");
  const requestId = Number(text(formData, "request_id"));
  const approve = text(formData, "decision") === "approve";
  if (!Number.isSafeInteger(requestId) || requestId < 1) {
    redirect("/dashboard/requests?error=invalid");
  }
  const supabase = await createSupabaseServerClient();
  const { error } = await supabase.rpc("review_role_request", {
    request_id: requestId,
    approve,
  });
  if (error) redirect("/dashboard/requests?error=review");
  redirect("/dashboard/requests?updated=1");
}

export async function saveCategory(formData: FormData) {
  const user = await getCurrentUser();
  if (!user?.roles.includes("admin")) redirect("/dashboard?error=access");
  const name = text(formData, "name");
  const description = text(formData, "description");
  if (name.length < 2 || name.length > 100 || description.length > 500) {
    redirect("/dashboard/categories?error=invalid");
  }
  const slug =
    name
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-|-$/g, "")
      .slice(0, 80) || "section";
  const supabase = await createSupabaseServerClient();
  const { error } = await supabase.from("news_categories").insert({ name, description, slug });
  if (error) redirect("/dashboard/categories?error=save");
  redirect("/dashboard/categories?saved=1");
}

export async function saveCustomPage(formData: FormData) {
  const user = await getCurrentUser();
  if (!user?.roles.includes("admin")) redirect("/dashboard?error=access");
  const pageId = text(formData, "page_id");
  const title = text(formData, "title");
  const body = text(formData, "body");
  const status = text(formData, "status");
  const slug =
    text(formData, "slug")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-|-$/g, "")
      .slice(0, 100);
  if (
    title.length < 2 ||
    title.length > 160 ||
    body.length < 1 ||
    body.length > 50000 ||
    !slug ||
    !["draft", "published"].includes(status)
  ) {
    redirect("/dashboard/pages?error=invalid");
  }
  const supabase = await createSupabaseServerClient();
  const values = {
    title,
    slug,
    body,
    status,
    updated_by: user.id,
    updated_at: new Date().toISOString(),
    published_at: status === "published" ? new Date().toISOString() : null,
  };
  const { error } = pageId
    ? await supabase
        .from("custom_pages")
        .update(values)
        .eq("id", pageId)
        .select("id")
        .single()
    : await supabase
        .from("custom_pages")
        .insert({ ...values, created_by: user.id })
        .select("id")
        .single();
  if (error) redirect("/dashboard/pages?error=save");
  redirect("/dashboard/pages?saved=1");
}

export async function updateArticlePlacement(formData: FormData) {
  const user = await getCurrentUser();
  if (!user || !hasAnyRole(user, ["admin", "publisher"])) {
    redirect("/dashboard?error=access");
  }
  const articleId = text(formData, "article_id");
  if (!articleId) redirect("/dashboard/stories?error=invalid");
  const supabase = await createSupabaseServerClient();
  const { error } = await supabase
    .from("articles")
    .update({
      is_flash: formData.get("is_flash") === "on",
      is_top: formData.get("is_top") === "on",
      is_breaking: formData.get("is_breaking") === "on",
      is_trending: formData.get("is_trending") === "on",
      updated_at: new Date().toISOString(),
    })
    .eq("id", articleId)
    .eq("status", "published");
  if (error) redirect(`/dashboard/stories/${articleId}?error=placement`);
  revalidatePath("/");
  revalidatePath("/news");
  redirect(`/dashboard/stories/${articleId}?saved=1`);
}

export async function updateProfile(formData: FormData) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  const name = text(formData, "name");
  const bio = text(formData, "profile_bio");
  const image = formData.get("profile_image");
  if (name.length < 2 || name.length > 80 || bio.length > 300) {
    redirect("/dashboard/settings?error=invalid");
  }

  const supabase = await createSupabaseServerClient();
  let profileImage = user.profileImage;
  if (image instanceof File && image.size > 0) {
    const imageData = await inspectImage(image);
    if (!imageData) redirect("/dashboard/settings?error=image");
    profileImage = `${user.id}/${randomUUID()}.${imageData.extension}`;
    const { error: uploadError } = await supabase.storage
      .from("newsroom-media")
      .upload(profileImage, imageData.bytes, {
        contentType: image.type,
        upsert: false,
      });
    if (uploadError) redirect("/dashboard/settings?error=upload");
  }

  const { error } = await supabase
    .from("profiles")
    .update({
      name,
      profile_bio: bio,
      profile_image: profileImage,
      updated_at: new Date().toISOString(),
    })
    .eq("id", user.id);
  if (error) redirect("/dashboard/settings?error=save");
  redirect("/dashboard/settings?saved=1");
}
