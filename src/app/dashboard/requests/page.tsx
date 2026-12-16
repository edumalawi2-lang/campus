import { reviewRoleRequest } from "@/app/actions/newsroom";
import { requireRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function RoleRequestsPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; updated?: string }>;
}) {
  await requireRole(["admin"]);
  const { error, updated } = await searchParams;
  const supabase = await createSupabaseServerClient();
  const { data: requests, error: requestsError } = await supabase
    .from("user_role_requests")
    .select("id, user_id, role, requested_at")
    .eq("status", "pending")
    .order("requested_at");
  if (requestsError) throw new Error(`Could not load role requests: ${requestsError.message}`);

  const userIds = [...new Set(requests.map((request) => request.user_id))];
  const { data: profiles, error: profilesError } = userIds.length
    ? await supabase.from("profiles").select("id, name").in("id", userIds)
    : { data: [], error: null };
  if (profilesError) throw new Error(`Could not load requesting members: ${profilesError.message}`);
  const names = new Map(profiles.map((profile) => [profile.id, profile.name]));

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">ADMINISTRATION / PEOPLE</p>
          <h1>Role requests</h1>
          <p>Review access requests before assigning newsroom roles.</p>
        </div>
      </div>
      {updated && <p className="notice info">The role request was updated.</p>}
      {error && <p className="notice">The request could not be updated.</p>}
      {requests.length ? (
        <ul className="plain-list">
          {requests.map((request) => (
            <li key={request.id}>
              <strong>{names.get(request.user_id) ?? "Campus Buzz member"}</strong>
              <p>{request.role} · requested {new Date(request.requested_at).toLocaleDateString()}</p>
              <div className="inline-actions">
                <form action={reviewRoleRequest}>
                  <input type="hidden" name="request_id" value={request.id} />
                  <input type="hidden" name="decision" value="approve" />
                  <button className="news-button" type="submit">Approve</button>
                </form>
                <form action={reviewRoleRequest}>
                  <input type="hidden" name="request_id" value={request.id} />
                  <input type="hidden" name="decision" value="reject" />
                  <button className="news-button news-button-outline" type="submit">Reject</button>
                </form>
              </div>
            </li>
          ))}
        </ul>
      ) : <p className="notice info">There are no pending role requests.</p>}
    </section>
  );
}
