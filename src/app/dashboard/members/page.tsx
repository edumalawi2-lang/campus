import { requireRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function MembersPage() {
  await requireRole(["admin"]);
  const supabase = await createSupabaseServerClient();
  const [{ data: profiles, error: profileError }, { data: roles, error: rolesError }] =
    await Promise.all([
      supabase.from("profiles").select("id, name, profile_bio, created_at").order("created_at"),
      supabase.from("user_roles").select("user_id, role"),
    ]);
  if (profileError) throw new Error(`Could not load members: ${profileError.message}`);
  if (rolesError) throw new Error(`Could not load member roles: ${rolesError.message}`);
  const roleMap = new Map<string, string[]>();
  for (const row of roles) {
    roleMap.set(row.user_id, [...(roleMap.get(row.user_id) ?? []), row.role]);
  }

  return (
    <section className="page-wrap content-section">
      <p className="eyebrow">ADMIN / NEWSROOM</p>
      <h1 className="content-title">Members</h1>
      <p className="content-intro">Approved newsroom members and their assigned roles.</p>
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
