"use server";

import { redirect } from "next/navigation";
import { headers } from "next/headers";
import { createSupabaseServerClient, createSupabaseServiceClient } from "@/lib/supabase/server";

function value(formData: FormData, key: string) {
  const entry = formData.get(key);
  return typeof entry === "string" ? entry.trim() : "";
}

async function siteUrl() {
  const configuredUrl = process.env.NEXT_PUBLIC_SITE_URL?.trim();
  if (configuredUrl) return configuredUrl;

  const requestHeaders = await headers();
  const host = requestHeaders.get("x-forwarded-host") ?? requestHeaders.get("host");
  const protocol = requestHeaders.get("x-forwarded-proto")?.split(",")[0] ?? "https";
  if (!host) redirect("/register?error=setup");

  return `${protocol}://${host}`;
}

export async function signIn(formData: FormData) {
  const email = value(formData, "email").toLowerCase();
  const password = value(formData, "password");
  if (!email || !password) redirect("/login?error=required");

  const supabase = await createSupabaseServerClient();
  const { error } = await supabase.auth.signInWithPassword({ email, password });
  if (error) redirect("/login?error=credentials");
  redirect("/dashboard");
}

export async function signUp(formData: FormData) {
  const name = value(formData, "name");
  const bio = value(formData, "profile_bio");
  const email = value(formData, "email").toLowerCase();
  const password = value(formData, "password");
  const requestedRoles = formData
    .getAll("roles")
    .filter((entry): entry is string => typeof entry === "string");
  const allowedRoles = new Set(["reporter", "writer", "editor", "publisher"]);

  if (name.length < 2 || name.length > 80 || bio.length > 300 || !email || password.length < 12) {
    redirect("/register?error=invalid");
  }
  if (
    requestedRoles.length === 0 ||
    requestedRoles.some((role) => !allowedRoles.has(role))
  ) {
    redirect("/register?error=roles");
  }

  const supabase = await createSupabaseServerClient();
  const { data, error } = await supabase.auth.signUp({
    email,
    password,
    options: {
      emailRedirectTo: new URL("/auth/confirm", await siteUrl()).toString(),
      data: {
        full_name: name,
        profile_bio: bio,
        requested_roles: [...new Set(requestedRoles)],
      },
    },
  });

  if (error || !data.user) redirect("/register?error=signup");
  redirect("/register?registered=1");
}

export async function signOut() {
  const supabase = await createSupabaseServerClient();
  const { error } = await supabase.auth.signOut();
  if (error) redirect("/dashboard?error=signout");
  redirect("/");
}

export async function createFirstAdmin(formData: FormData) {
  const name = value(formData, "name");
  const email = value(formData, "email").toLowerCase();
  const password = value(formData, "password");
  if (name.length < 2 || name.length > 80 || !email || password.length < 12) {
    redirect("/setup?error=invalid");
  }

  const service = createSupabaseServiceClient();
  const { data: admins, error: lookupError } = await service
    .from("user_roles")
    .select("user_id")
    .eq("role", "admin")
    .limit(1);
  if (lookupError) throw new Error(`Could not check initial setup: ${lookupError.message}`);
  if (admins.length > 0) redirect("/setup?closed=1");

  const { data, error: createError } = await service.auth.admin.createUser({
    email,
    password,
    email_confirm: true,
    user_metadata: { full_name: name },
  });
  if (createError || !data.user) redirect("/setup?error=create");

  const { error: roleError } = await service.rpc("initialize_first_admin", {
    target_user_id: data.user.id,
  });
  if (roleError) {
    const { error: deleteError } = await service.auth.admin.deleteUser(data.user.id);
    if (deleteError) {
      throw new Error(
        `Initial admin setup failed (${roleError.message}) and the unused auth account could not be removed (${deleteError.message}).`,
      );
    }
    redirect("/setup?closed=1");
  }

  redirect("/login?setup=complete");
}
