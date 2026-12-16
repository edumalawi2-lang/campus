import Link from "next/link";
import Image from "next/image";
import type { ReactNode } from "react";
import { redirect } from "next/navigation";
import { signOut } from "@/app/actions/auth";
import { DashboardIcon } from "@/components/dashboard-icon";
import { DashboardNav } from "@/components/dashboard-nav";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { isSupabaseConfigured } from "@/lib/supabase/server";

export async function DashboardShell({ children }: { children: ReactNode }) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const user = await getCurrentUser();
  if (!user) redirect("/login");

  const isAdmin = user.roles.includes("admin");
  const canWrite = hasAnyRole(user, ["admin", "reporter", "writer", "editor", "publisher"]);
  const canCreateStory = hasAnyRole(user, ["admin", "reporter", "writer", "editor"]);
  const initials = user.name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase() || "CB";
  const accessLabel = user.roles.length
    ? user.roles.map((role) => role[0].toUpperCase() + role.slice(1)).join(" · ")
    : "Role approval pending";

  return (
    <div className="dashboard-page">
      <header className="dashboard-header">
        <Link aria-label="Campus Buzz newsroom overview" className="brand dashboard-brand" href="/dashboard">
          <span className="dashboard-brand-logo">
            <Image
              alt=""
              height={52}
              priority
              src="/assets/images/campus-buzz%20logo.jpg"
              width={52}
            />
          </span>
          <span className="brand-copy">
            <strong>Campus Buzz</strong>
            <small>NEWSROOM WORKSPACE</small>
          </span>
        </Link>
        <div className="dashboard-header-actions">
          {canCreateStory && (
            <Link className="dashboard-create-link" href="/dashboard/stories/new">
              <DashboardIcon className="dashboard-create-icon" name="plus" />
              New story
            </Link>
          )}
          <div className="user-menu">
            <span aria-hidden="true" className="user-avatar">{initials}</span>
            <span className="user-name">
              <span>{user.name || "Campus Buzz member"}</span>
              <small>{accessLabel}</small>
            </span>
            <form action={signOut}>
              <button className="dashboard-signout" type="submit">Sign out</button>
            </form>
          </div>
        </div>
      </header>
      <div className="dashboard-shell">
        <aside aria-label="Newsroom workspace" className="dashboard-sidebar">
          <div className="sidebar-heading">
            <span className="sidebar-heading-icon">
              <DashboardIcon name="workspace" />
            </span>
            <span>
              <strong>Workspace</strong>
              <small>Manage newsroom work</small>
            </span>
          </div>
          <DashboardNav canWrite={canWrite} isAdmin={isAdmin} />
          <div className="sidebar-bottom">
            <span className="sidebar-role">ACCOUNT STATUS</span>
            <span className={`dashboard-account-status${user.roles.length ? " is-approved" : ""}`}>
              <span aria-hidden="true" />
              {user.roles.length ? "Access approved" : "Role request pending"}
            </span>
            <Link className="dashboard-public-link" href="/">
              View public site <DashboardIcon className="dashboard-external-icon" name="external" />
            </Link>
          </div>
        </aside>
        <div className="dashboard-main">{children}</div>
      </div>
    </div>
  );
}
