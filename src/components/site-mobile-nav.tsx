"use client";

import Link from "next/link";
import { useState } from "react";

const links = [
  { href: "/news", label: "News" },
  { href: "/about", label: "About" },
  { href: "/team", label: "Our team" },
  { href: "/contact", label: "Contact" },
];

export function SiteMobileNav() {
  const [isOpen, setIsOpen] = useState(false);

  return (
    <div className="mobile-site-nav">
      <button
        aria-controls="mobile-site-nav-panel"
        aria-expanded={isOpen}
        aria-label={isOpen ? "Close navigation menu" : "Open navigation menu"}
        className="mobile-nav-toggle"
        onClick={() => setIsOpen((open) => !open)}
        type="button"
      >
        <span className={`mobile-nav-icon${isOpen ? " is-open" : ""}`} aria-hidden="true">
          <span />
          <span />
          <span />
        </span>
      </button>
      <nav
        aria-label="Mobile main navigation"
        className={`mobile-nav-panel${isOpen ? " is-open" : ""}`}
        id="mobile-site-nav-panel"
      >
        {links.map((link) => (
          <Link
            className="nav-link"
            href={link.href}
            key={link.href}
            onClick={() => setIsOpen(false)}
          >
            {link.label}
          </Link>
        ))}
        <Link
          className="mobile-nav-signin"
          href="/login"
          onClick={() => setIsOpen(false)}
        >
          Sign in <span aria-hidden="true">↗</span>
        </Link>
      </nav>
    </div>
  );
}
