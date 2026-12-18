"use server";

import { randomUUID } from "node:crypto";
import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { requireRole } from "@/lib/auth";
import { inspectImage } from "@/lib/image-upload";
import { createSupabaseServerClient, createSupabaseServiceClient } from "@/lib/supabase/server";

export async function updateHomepageHeroImage(formData: FormData) {
  const user = await requireRole(["admin"]);
  const image = formData.get("hero_image");
  if (!(image instanceof File) || image.size === 0) {
    redirect("/dashboard/site-settings?error=image");
  }

  const imageData = await inspectImage(image);
  if (!imageData) redirect("/dashboard/site-settings?error=image");

  const imagePath = `site/hero/${randomUUID()}.${imageData.extension}`;
  const serviceClient = createSupabaseServiceClient();
  const { error: uploadError } = await serviceClient.storage
    .from("newsroom-media")
    .upload(imagePath, imageData.bytes, {
      contentType: image.type,
      upsert: false,
    });
  if (uploadError) redirect("/dashboard/site-settings?error=upload");

  const supabase = await createSupabaseServerClient();
  const { data: saved, error: saveError } = await supabase
    .from("site_settings")
    .update({
      hero_image: imagePath,
      updated_at: new Date().toISOString(),
      updated_by: user.id,
    })
    .eq("setting_key", "homepage")
    .select("setting_key")
    .single();

  if (saveError || !saved) {
    const { error: cleanupError } = await serviceClient.storage
      .from("newsroom-media")
      .remove([imagePath]);
    if (cleanupError) {
      throw new Error(
        `Could not save the homepage image (${saveError?.message ?? "unknown error"}) or remove its unused upload (${cleanupError.message}).`,
      );
    }
    redirect("/dashboard/site-settings?error=save");
  }

  revalidatePath("/");
  redirect("/dashboard/site-settings?saved=1");
}

export async function updateFounderSignature(formData: FormData) {
  const user = await requireRole(["admin"]);
  const image = formData.get("founder_signature");
  if (!(image instanceof File) || image.size === 0) {
    redirect("/dashboard/site-settings?error=signature-image");
  }

  const imageData = await inspectImage(image);
  if (!imageData) {
    redirect("/dashboard/site-settings?error=signature-image");
  }

  const imagePath = `site/signatures/${randomUUID()}.${imageData.extension}`;
  const serviceClient = createSupabaseServiceClient();
  const { error: uploadError } = await serviceClient.storage
    .from("newsroom-media")
    .upload(imagePath, imageData.bytes, {
      contentType: image.type,
      upsert: false,
    });
  if (uploadError) {
    redirect("/dashboard/site-settings?error=signature-upload");
  }

  const supabase = await createSupabaseServerClient();
  const { data: saved, error: saveError } = await supabase
    .from("site_settings")
    .update({
      founder_signature: imagePath,
      updated_at: new Date().toISOString(),
      updated_by: user.id,
    })
    .eq("setting_key", "homepage")
    .select("setting_key")
    .single();

  if (saveError || !saved) {
    const { error: cleanupError } = await serviceClient.storage
      .from("newsroom-media")
      .remove([imagePath]);
    if (cleanupError) {
      throw new Error(
        `Could not save the founder signature (${saveError?.message ?? "unknown error"}) or remove its unused upload (${cleanupError.message}).`,
      );
    }
    redirect("/dashboard/site-settings?error=signature-save");
  }

  revalidatePath("/dashboard/settings");
  revalidatePath("/dashboard/site-settings");
  redirect("/dashboard/site-settings?signature_saved=1");
}
