"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { DashboardIcon, type DashboardIconName } from "@/components/dashboard-icon";

type DashboardNavProps = {
  canWrite: boolean;
  isAdmin: boolean;
};

const workspaceLinks = [
  { href: "/dashboard", label: "Overview", icon: "overview" as const },
  { href: "/dashboard/stories", label: "Story desk", icon: "stories" as const, requiresWriting: true },
  { href: "/dashboard/settings", label: "Settings", icon: "profile" as const },
];

const adminLinks = [
  { href: "/dashboard/requests", label: "Role requests", icon: "requests" as const },
  { href: "/dashboard/categories", label: "Categories", icon: "categories" as const },
  { href: "/dashboard/members", label: "Members", icon: "members" as const },
  { href: "/dashboard/pages", label: "Custom pages", icon: "pages" as const },
  { href: "/dashboard/site-settings", label: "Site appearance", icon: "pages" as const },
];

function NavigationLink({
  href,
  label,
  icon,
  pathname,
  onNavigate,
}: {
  href: string;
  label: string;
  icon: DashboardIconName;
  pathname: string;
  onNavigate: () => void;
}) {
  const active =
    href === "/dashboard"
      ? pathname === href
      : pathname === href || pathname.startsWith(`${href}/`);

  return (
    <Link
      aria-current={active ? "page" : undefined}
      className={`sidebar-link${active ? " sidebar-link-active" : ""}`}
      href={href}
      onClick={onNavigate}
    >
      <DashboardIcon className="sidebar-link-icon" name={icon} />
      {label}
    </Link>
  );
}

export function DashboardNav({ canWrite, isAdmin }: DashboardNavProps) {
  const pathname = usePathname();
  const [isOpen, setIsOpen] = useState(false);
  const availableWorkspaceLinks = workspaceLinks.filter(
    (link) => !("requiresWriting" in link) || canWrite,
  );
  const availableLinks = [
    ...availableWorkspaceLinks,
    ...(isAdmin ? adminLinks : []),
  ];
  const activeLink = availableLinks.find((link) =>
    link.href === "/dashboard"
      ? pathname === link.href
      : pathname === link.href || pathname.startsWith(`${link.href}/`),
  );

  return (
    <div className="dashboard-nav">
      <button
        aria-controls="dashboard-nav-panel"
        aria-expanded={isOpen}
        className="dashboard-mobile-trigger"
        onClick={() => setIsOpen((open) => !open)}
        type="button"
      >
        <span className="dashboard-mobile-trigger-main">
          <DashboardIcon className="dashboard-mobile-trigger-icon" name={isOpen ? "close" : "menu"} />
          <span>Menu <strong>{activeLink?.label ?? "Navigation"}</strong></span>
        </span>
        <DashboardIcon
          className={`dashboard-mobile-chevron${isOpen ? " is-open" : ""}`}
          name="chevron-down"
        />
      </button>
      <div
        className={`dashboard-nav-content${isOpen ? " is-open" : ""}`}
        id="dashboard-nav-panel"
      >
        <p className="sidebar-label">WORKSPACE</p>
        <nav aria-label="Workspace" className="sidebar-nav">
          {availableWorkspaceLinks.map((link) => (
            <NavigationLink
              href={link.href}
              icon={link.icon}
              key={link.href}
              label={link.label}
              onNavigate={() => setIsOpen(false)}
              pathname={pathname}
            />
          ))}
        </nav>
        {isAdmin && (
          <>
            <p className="sidebar-label">ADMINISTRATION</p>
            <nav aria-label="Administration" className="sidebar-nav">
              {adminLinks.map((link) => (
                <NavigationLink
                  href={link.href}
                  icon={link.icon}
                  key={link.href}
                  label={link.label}
                  onNavigate={() => setIsOpen(false)}
                  pathname={pathname}
                />
              ))}
            </nav>
          </>
        )}
      </div>
    </div>
  );
}
