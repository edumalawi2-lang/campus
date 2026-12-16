export type DashboardIconName =
  | "overview"
  | "stories"
  | "profile"
  | "requests"
  | "categories"
  | "members"
  | "pages"
  | "workspace"
  | "plus"
  | "external"
  | "menu"
  | "close"
  | "chevron-down"
  | "sparkle"
  | "clock";

export function DashboardIcon({
  name,
  className,
}: {
  name: DashboardIconName;
  className?: string;
}) {
  return (
    <svg
      aria-hidden="true"
      className={className}
      fill="none"
      focusable="false"
      stroke="currentColor"
      strokeLinecap="round"
      strokeLinejoin="round"
      strokeWidth="1.75"
      viewBox="0 0 24 24"
      xmlns="http://www.w3.org/2000/svg"
    >
      {name === "overview" && (
        <>
          <rect height="7" rx="1.5" width="7" x="3.5" y="3.5" />
          <rect height="7" rx="1.5" width="7" x="13.5" y="3.5" />
          <rect height="7" rx="1.5" width="7" x="3.5" y="13.5" />
          <rect height="7" rx="1.5" width="7" x="13.5" y="13.5" />
        </>
      )}
      {name === "stories" && (
        <>
          <path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" />
          <path d="M14 3.75V8h4M9 12h6M9 16h6" />
        </>
      )}
      {name === "profile" && (
        <>
          <circle cx="12" cy="8" r="3.25" />
          <path d="M5.5 20a6.5 6.5 0 0 1 13 0" />
        </>
      )}
      {name === "requests" && (
        <>
          <path d="M4 5h16v14H4z" />
          <path d="m4 7 8 5 8-5M8 16l2 2 4-4" />
        </>
      )}
      {name === "categories" && (
        <>
          <path d="m12 3 9 5-9 5-9-5 9-5Z" />
          <path d="m3 12 9 5 9-5M3 16l9 5 9-5" />
        </>
      )}
      {name === "members" && (
        <>
          <circle cx="9" cy="8" r="3" />
          <path d="M3.5 20a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8" />
        </>
      )}
      {name === "pages" && (
        <>
          <path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" />
          <path d="M14 3.75V8h4M9 12h6M9 16h6" />
        </>
      )}
      {name === "workspace" && (
        <>
          <rect height="7" rx="1.5" width="7" x="3.5" y="3.5" />
          <rect height="7" rx="1.5" width="7" x="13.5" y="3.5" />
          <rect height="7" rx="1.5" width="7" x="3.5" y="13.5" />
          <rect height="7" rx="1.5" width="7" x="13.5" y="13.5" />
        </>
      )}
      {name === "plus" && <path d="M12 5v14M5 12h14" />}
      {name === "external" && <path d="M13 5h6v6M19 5l-9 9M18 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5" />}
      {name === "menu" && <path d="M4 7h16M4 12h16M4 17h16" />}
      {name === "close" && <path d="m6 6 12 12M18 6 6 18" />}
      {name === "chevron-down" && <path d="m6 9 6 6 6-6" />}
      {name === "sparkle" && (
        <>
          <path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z" />
          <path d="m19 15 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15Z" />
        </>
      )}
      {name === "clock" && (
        <>
          <circle cx="12" cy="12" r="8.5" />
          <path d="M12 7v5l3.5 2" />
        </>
      )}
    </svg>
  );
}
