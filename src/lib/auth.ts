import { cache } from "react";
import { redirect } from "next/navigation";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export type CurrentUser = {
  id: string;
  email: string;
  name: string;
  profileImage: string | null;
  profileBio: string;
  roles: string[];
};

export const getCurrentUser = cache(async (): Promise<CurrentUser | null> => {
  const supabase = await createSupabaseServerClient();
  const {
    data: { user },
    error: authError,
  } = await supabase.auth.getUser();

  if (authError?.name === "AuthSessionMissingError") return null;
  if (authError) {
    throw new Error(`Could not verify the current user: ${authError.message}`);
  }
  if (!user) return null;

  const [{ data: profile, error: profileError }, { data: roleRows, error: rolesError }] =
    await Promise.all([
      supabase
        .from("profiles")
        .select("name, profile_image, profile_bio")
        .eq("id", user.id)
        .single(),
      supabase.from("user_roles").select("role").eq("user_id", user.id),
    ]);

  if (profileError) {
    throw new Error(`Could not load the user profile: ${profileError.message}`);
  }
  if (rolesError) {
    throw new Error(`Could not load newsroom roles: ${rolesError.message}`);
  }

  return {
    id: user.id,
    email: user.email ?? "",
    name: profile.name,
    profileImage: profile.profile_image,
    profileBio: profile.profile_bio,
    roles: roleRows.map((row) => row.role),
  };
});

export async function requireUser() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  return user;
}

export async function requireRole(allowedRoles: string[]) {
  const user = await requireUser();
  if (!user.roles.some((role) => allowedRoles.includes(role))) {
    redirect("/dashboard?error=access");
  }
  return user;
}

export function hasAnyRole(user: CurrentUser, allowedRoles: string[]) {
  return user.roles.some((role) => allowedRoles.includes(role));
}
