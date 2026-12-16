import type { Metadata } from "next";
import type { ReactNode } from "react";
import Image from "next/image";
import Link from "next/link";
import "./globals.css";

export const metadata: Metadata = {
  title: {
    default: "Campus Buzz | Mzuzu University",
    template: "%s | Campus Buzz",
  },
  description: "Campus news, student life and voices from the Mzuzu University community.",
};

function BrandLogos() {
  return (
    <span className="brand-logos" aria-hidden="true">
      <Image
        className="brand-logo-campus"
        src="/assets/images/campus-buzz%20logo.jpg"
        alt=""
        width={48}
        height={48}
      />
      <span className="brand-logo-divider" />
      <span className="brand-logo-university">
        <Image
          className="brand-logo-university-image"
          src="/assets/images/mzuni-logo.png"
          alt=""
          width={44}
          height={48}
        />
      </span>
    </span>
  );
}

function SiteHeader() {
  return (
    <header className="site-header">
      <Link className="brand" href="/" aria-label="Campus Buzz home">
        <BrandLogos />
        <span className="brand-copy">
          <strong>Campus Buzz</strong>
          <small>MZUZU UNIVERSITY NEWSROOM</small>
        </span>
      </Link>
      <nav className="main-nav" aria-label="Main navigation">
        <Link className="nav-link" href="/news">News</Link>
        <Link className="nav-link" href="/about">About</Link>
        <Link className="nav-link" href="/team">Our team</Link>
        <Link className="nav-link" href="/contact">Contact</Link>
      </nav>
      <span className="mobile-university-mark" aria-hidden="true">
        <Image src="/assets/images/mzuni-logo.png" alt="" width={36} height={40} />
      </span>
    </header>
  );
}

function SiteFooter() {
  return (
    <footer className="site-footer">
      <div className="footer-main">
        <div className="footer-about">
          <Link className="brand footer-brand" href="/">
            <BrandLogos />
            <span className="brand-copy">
              <strong>Campus Buzz</strong>
              <small>MZUZU UNIVERSITY NEWSROOM</small>
            </span>
          </Link>
          <p>Stories, ideas and conversations from the Mzuzu University community.</p>
        </div>
        <nav className="footer-links" aria-label="Explore">
          <h2>Explore</h2>
          <Link href="/news">Latest news</Link>
          <Link href="/about">About us</Link>
          <Link href="/team">Our team</Link>
        </nav>
        <nav className="footer-links" aria-label="Get involved">
          <h2>Get involved</h2>
          <Link href="/register">Join the newsroom</Link>
          <Link href="/contact">Contact</Link>
          <Link href="/login">Sign in</Link>
        </nav>
      </div>
      <div className="footer-bottom">
        <span>© {new Date().getFullYear()} CAMPUS BUZZ · MZUZU UNIVERSITY</span>
        <Link href="/dashboard">Newsroom access <span>↗</span></Link>
      </div>
    </footer>
  );
}

export default function RootLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <html lang="en">
      <body>
        <SiteHeader />
        <main>{children}</main>
        <SiteFooter />
      </body>
    </html>
  );
}
