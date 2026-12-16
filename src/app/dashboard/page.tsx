import Link from "next/link";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { redirect } from "next/navigation";
import { signOut } from "@/app/actions/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function DashboardPage() {
  if (!isSupabaseConfigured()) {
    return (
      <section className="page-wrap content-section">
        <h1 className="content-title">Newsroom</h1>
        <p className="notice">Configure Supabase before signing in to the newsroom.</p>
      </section>
    );
  }
  const user = await getCurrentUser();
  if (!user) redirect("/login");

  const supabase = await createSupabaseServerClient();
  const { count, error } = await supabase
    .from("articles")
    .select("id", { count: "exact", head: true })
    .eq("author_id", user.id);
  if (error) throw new Error(`Could not load your story count: ${error.message}`);

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">CAMPUS BUZZ / NEWSROOM</p>
          <h1>Welcome, {user.name}</h1>
          <p>Your workspace for stories and newsroom activity.</p>
        </div>
        <form action={signOut}><button className="news-button news-button-outline" type="submit">Sign out</button></form>
      </div>
      {user.roles.length === 0 ? (
        <div className="notice info">
          Your account is active, but newsroom access is pending approval. You can update your profile while an administrator reviews your role request.
        </div>
      ) : (
        <div className="workspace-card">
          <div className="workspace-copy">
            <p className="eyebrow">YOUR NEWSROOM DESK</p>
            <h2>{user.roles.map((role) => role[0].toUpperCase() + role.slice(1)).join(" · ")}</h2>
            <p>Keep your stories moving from first draft to publication.</p>
          </div>
          {hasAnyRole(user, ["admin", "reporter", "writer", "editor"]) && (
            <Link className="button button-light" href="/dashboard/stories/new">Write a story ↗</Link>
          )}
        </div>
      )}
      <div className="dashboard-tools" style={{ marginTop: 24 }}>
        <article className="workspace-card">
          <div><p className="eyebrow">YOUR STORIES</p><h2>{count ?? 0}</h2><p>Drafts and published work</p></div>
          <Link className="button button-light" href="/dashboard/stories">Open desk ↗</Link>
        </article>
        <article className="plain-list">
          <strong>Quick links</strong>
          <Link className="sidebar-link" href="/profile">Edit your profile</Link>
          {user.roles.includes("admin") && (
            <>
              <Link className="sidebar-link" href="/dashboard/requests">Role requests</Link>
              <Link className="sidebar-link" href="/dashboard/categories">Manage categories</Link>
              <Link className="sidebar-link" href="/dashboard/pages">Custom pages</Link>
            </>
          )}
        </article>
      </div>
    </section>
  );
}
