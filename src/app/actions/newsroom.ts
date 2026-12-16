"use server";

import { randomUUID } from "node:crypto";
import { redirect } from "next/navigation";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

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

async function inspectImage(file: File) {
  if (file.size > 5 * 1024 * 1024) return null;
  const bytes = new Uint8Array(await file.arrayBuffer());
  const isPng =
    file.type === "image/png" &&
    bytes.length >= 8 &&
    bytes[0] === 0x89 &&
    bytes[1] === 0x50 &&
    bytes[2] === 0x4e &&
    bytes[3] === 0x47 &&
    bytes[4] === 0x0d &&
    bytes[5] === 0x0a &&
    bytes[6] === 0x1a &&
    bytes[7] === 0x0a;
  const isJpeg =
    file.type === "image/jpeg" &&
    bytes.length >= 3 &&
    bytes[0] === 0xff &&
    bytes[1] === 0xd8 &&
    bytes[2] === 0xff;
  const isWebp =
    file.type === "image/webp" &&
    bytes.length >= 12 &&
    String.fromCharCode(...bytes.slice(0, 4)) === "RIFF" &&
    String.fromCharCode(...bytes.slice(8, 12)) === "WEBP";

  if (isJpeg) return { extension: "jpg", bytes };
  if (isPng) return { extension: "png", bytes };
  if (isWebp) return { extension: "webp", bytes };
  return null;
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
  redirect("/dashboard/stories?reviewed=1");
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

export async function updateProfile(formData: FormData) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  const name = text(formData, "name");
  const bio = text(formData, "profile_bio");
  const image = formData.get("profile_image");
  if (name.length < 2 || name.length > 80 || bio.length > 300) {
    redirect("/profile?error=invalid");
  }

  const supabase = await createSupabaseServerClient();
  let profileImage = user.profileImage;
  if (image instanceof File && image.size > 0) {
    const imageData = await inspectImage(image);
    if (!imageData) redirect("/profile?error=image");
    profileImage = `${user.id}/${randomUUID()}.${imageData.extension}`;
    const { error: uploadError } = await supabase.storage
      .from("newsroom-media")
      .upload(profileImage, imageData.bytes, {
        contentType: image.type,
        upsert: false,
      });
    if (uploadError) redirect("/profile?error=upload");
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
  if (error) redirect("/profile?error=save");
  redirect("/profile?saved=1");
}
