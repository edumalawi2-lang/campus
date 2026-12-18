import { requireRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";
import { AdminProfileCardDownload } from "@/components/admin-profile-card-download";

export const dynamic = "force-dynamic";

export default async function MembersPage() {
  await requireRole(["admin"]);
  const supabase = await createSupabaseServerClient();
  const [
    { data: profiles, error: profileError },
    { data: roles, error: rolesError },
    { data: settings, error: settingsError },
  ] =
    await Promise.all([
      supabase
        .from("profiles")
        .select("id, name, profile_bio, profile_image, created_at")
        .order("created_at"),
      supabase.from("user_roles").select("user_id, role"),
      supabase
        .from("site_settings")
        .select("founder_signature")
        .eq("setting_key", "homepage")
        .maybeSingle(),
    ]);
  if (profileError) throw new Error(`Could not load members: ${profileError.message}`);
  if (rolesError) throw new Error(`Could not load member roles: ${rolesError.message}`);
  if (settingsError) throw new Error(`Could not load founder signature: ${settingsError.message}`);
  const roleMap = new Map<string, string[]>();
  for (const row of roles) {
    roleMap.set(row.user_id, [...(roleMap.get(row.user_id) ?? []), row.role]);
  }
  const members = profiles.map((profile) => ({
    id: profile.id,
    name: profile.name,
    profile_bio: profile.profile_bio,
    profile_image: profile.profile_image,
    roles: roleMap.get(profile.id) ?? [],
  }));

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">ADMINISTRATION / PEOPLE</p>
          <h1>Members</h1>
          <p>Approved newsroom members and their assigned roles.</p>
        </div>
        <AdminProfileCardDownload
          members={members}
          hasFounderSignature={Boolean(settings?.founder_signature)}
        />
      </div>
      <div className="table-wrap">
        <table className="data-table">
          <thead><tr><th>Name</th><th>Roles</th><th>Joined</th><th>Profile</th></tr></thead>
          <tbody>
            {profiles.map((profile) => (
              <tr key={profile.id}>
                <td>{profile.name || "Unnamed member"}</td>
                <td>{(roleMap.get(profile.id) ?? []).join(", ") || "No newsroom role"}</td>
                <td>{new Date(profile.created_at).toLocaleDateString()}</td>
                <td>{profile.profile_bio || "—"}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}
