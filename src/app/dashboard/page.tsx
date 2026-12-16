import Link from "next/link";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { redirect } from "next/navigation";
import { createSupabaseServerClient } from "@/lib/supabase/server";
import { DashboardIcon } from "@/components/dashboard-icon";

export const dynamic = "force-dynamic";

export default async function DashboardPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");

  const supabase = await createSupabaseServerClient();
  const { count, error } = await supabase
    .from("articles")
    .select("id", { count: "exact", head: true })
    .eq("author_id", user.id);
  if (error) throw new Error(`Could not load your story count: ${error.message}`);
  const canWrite = hasAnyRole(user, ["admin", "reporter", "writer", "editor", "publisher"]);
  const canCreateStory = hasAnyRole(user, ["admin", "reporter", "writer", "editor"]);
  const isAdmin = user.roles.includes("admin");
  const firstName = user.name.trim().split(/\s+/)[0];

  return (
    <section className="page-wrap content-section dashboard-overview">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">CAMPUS BUZZ / NEWSROOM</p>
          <h1>Overview</h1>
          <p>Your newsroom activity and next steps, all in one place.</p>
        </div>
        <Link className="dashboard-outline-action" href="/">
          View public site <DashboardIcon className="dashboard-external-icon" name="external" />
        </Link>
      </div>
      {user.roles.length === 0 ? (
        <div className="dashboard-pending">
          <span className="dashboard-pending-icon"><DashboardIcon name="clock" /></span>
          <div>
            <strong>Your newsroom access is under review</strong>
            <p>Your account is active. You can update your profile while an administrator reviews your role request.</p>
          </div>
        </div>
      ) : null}
      <section className="workspace-card dashboard-welcome-card">
        <div className="workspace-copy">
          <p className="eyebrow">YOUR NEWSROOM DESK</p>
          <h2>{firstName ? `Welcome back, ${firstName}` : "Welcome back to Campus Buzz"}</h2>
          <p>
            {canWrite
              ? "Keep your stories moving from first draft to publication."
              : "Your profile is ready. We’ll let you know when newsroom access is approved."}
          </p>
          {canCreateStory && (
            <Link className="button button-light dashboard-welcome-action" href="/dashboard/stories/new">
              Start a story <DashboardIcon className="dashboard-external-icon" name="external" />
            </Link>
          )}
        </div>
        <div aria-hidden="true" className="workspace-badge">
          <span>CB</span><b><DashboardIcon name="sparkle" /></b>
        </div>
      </section>
      <section aria-labelledby="dashboard-stats-title" className="activity-overview">
        <div className="dashboard-section-title">
          <div>
            <p className="eyebrow">YOUR WORKSPACE</p>
            <h2 id="dashboard-stats-title">At a glance</h2>
          </div>
        </div>
        <div className="activity-grid activity-grid-dashboard">
          <article className="activity-card">
            <span className="activity-label">Your stories</span>
            <strong className="activity-value">{count ?? 0}</strong>
            <span className="activity-detail">Drafts and published work</span>
          </article>
          <article className="activity-card">
            <span className="activity-label">Newsroom access</span>
            <strong className="activity-value activity-value-text">
              {user.roles.length ? "Active" : "Pending"}
            </strong>
            <span className="activity-detail">
              {user.roles.length ? "Your role is approved" : "Waiting for administrator review"}
            </span>
          </article>
          <article className="activity-card">
            <span className="activity-label">Your role</span>
            <strong className="activity-value activity-value-text">
              {user.roles.length
                ? user.roles.map((role) => role[0].toUpperCase() + role.slice(1)).join(", ")
                : "Member"}
            </strong>
            <span className="activity-detail">Campus Buzz account</span>
          </article>
        </div>
      </section>
      <section aria-labelledby="dashboard-actions-title" className="dashboard-action-section">
        <div className="dashboard-section-title">
          <div>
            <p className="eyebrow">GET THINGS DONE</p>
            <h2 id="dashboard-actions-title">Quick actions</h2>
          </div>
        </div>
        <div className="dashboard-tools">
          {canWrite && (
            <Link className="tool-card dashboard-action-card" href="/dashboard/stories">
              <span className="tool-icon"><DashboardIcon name="stories" /></span>
              <span className="dashboard-action-title">Story desk</span>
              <span className="dashboard-action-copy">Manage drafts, submissions and reviews.</span>
              <span className="tool-link">Open story desk <DashboardIcon className="dashboard-external-icon" name="external" /></span>
            </Link>
          )}
          {canCreateStory && (
            <Link className="tool-card dashboard-action-card" href="/dashboard/stories/new">
              <span className="tool-icon"><DashboardIcon name="plus" /></span>
              <span className="dashboard-action-title">Write a story</span>
              <span className="dashboard-action-copy">Start a draft and share a new perspective.</span>
              <span className="tool-link">Create a draft <DashboardIcon className="dashboard-external-icon" name="external" /></span>
            </Link>
          )}
          <Link className="tool-card dashboard-action-card" href="/dashboard/settings">
            <span className="tool-icon"><DashboardIcon name="profile" /></span>
            <span className="dashboard-action-title">Account settings</span>
            <span className="dashboard-action-copy">Update your bio and profile image.</span>
            <span className="tool-link">Edit settings <DashboardIcon className="dashboard-external-icon" name="external" /></span>
          </Link>
          {isAdmin && (
            <Link className="tool-card dashboard-action-card" href="/dashboard/requests">
              <span className="tool-icon"><DashboardIcon name="requests" /></span>
              <span className="dashboard-action-title">Role requests</span>
              <span className="dashboard-action-copy">Review access requests from new members.</span>
              <span className="tool-link">Review requests <DashboardIcon className="dashboard-external-icon" name="external" /></span>
            </Link>
          )}
        </div>
      </section>
    </section>
  );
}
