import type { ReactNode } from "react";
import Image from "next/image";
import Link from "next/link";

type NewsCategory = {
  id: number;
  name: string;
  slug: string;
};

type NewsShellProps = {
  children: ReactNode;
  categories?: NewsCategory[];
  flashNews?: Array<{ slug: string; title: string }>;
  q?: string;
};

export function NewsShell({
  children,
  categories = [],
  flashNews = [],
  q = "",
}: NewsShellProps) {
  const date = new Intl.DateTimeFormat("en-MW", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(new Date());

  return (
    <div className="home-page news-page">
      <header>
        <div className="news-topbar">
          <div className="news-container news-topbar-inner">
            <span className="news-topbar-brand">
              <strong>CAMPUS BUZZ</strong>
              <small>MZUZU UNIVERSITY NEWSROOM</small>
            </span>
            <span className="news-topbar-meta">
              <time dateTime={new Date().toISOString()}>{date}</time>
              <Link href="/contact">Advertise</Link>
              <Link href="/login">Sign in</Link>
            </span>
          </div>
        </div>
        <div className="news-container news-masthead">
          <Link className="news-wordmark" href="/news" aria-label="Campus Buzz news">
            <Image
              className="news-brand-image"
              src="/assets/images/campus-buzz%20logo.jpg"
              alt=""
              width={61}
              height={61}
            />
            <span className="news-wordmark-copy">
              <span className="news-wordmark-title">Campus <span>Buzz</span></span>
              <span className="news-wordmark-subtitle">THE CAMPUS, IN FOCUS</span>
            </span>
          </Link>
          <Link className="masthead-ad" href="/contact" aria-label="Advertise with Campus Buzz">
            <span>ADVERTISEMENT</span>
            <strong>Put your brand in front of the campus community.</strong>
            <small>Advertise with Campus Buzz ↗</small>
          </Link>
          <div className="masthead-actions">
            <Link className="news-login-link" href="/login">Sign in</Link>
            <Link className="news-button" href="/register">Join the newsroom <span aria-hidden="true">↗</span></Link>
          </div>
        </div>
      </header>

      <nav className="news-nav" aria-label="News navigation">
        <div className="news-container news-nav-container">
          <input
            className="news-nav-toggle-input"
            id="news-nav-toggle"
            type="checkbox"
          />
          <label className="news-nav-toggle" htmlFor="news-nav-toggle">
            <span className="news-nav-toggle-icon" aria-hidden="true"><i /><i /><i /></span>
            Explore news
          </label>
          <div className="news-nav-inner">
            <Link className="news-nav-active" href="/news">Latest</Link>
            {categories.slice(0, 5).map((category) => (
              <Link href={`/category/${category.slug}`} key={category.id}>
                {category.name}
              </Link>
            ))}
            <Link href="/about">About</Link>
            <Link className="news-mobile-signin" href="/login">Sign in</Link>
          </div>
          <form className="news-nav-search" action="/news" method="get">
            <label className="visually-hidden" htmlFor="news-search">Search Campus Buzz news</label>
            <input
              id="news-search"
              name="q"
              defaultValue={q}
              placeholder="Search stories"
              type="search"
            />
            <button type="submit">Search</button>
          </form>
        </div>
      </nav>

      {flashNews.length > 0 && (
        <aside className="news-flashbar" aria-label="Flash news">
          <div className="news-container news-flashbar-inner">
            <span className="news-flash-label">FLASH <span>NEWS</span></span>
            <div className="news-flash-viewport">
              <div className="news-flash-track">
                {[0, 1].map((copy) => (
                  <div className="news-flash-items" key={copy}>
                    {flashNews.map((article) => (
                      <Link href={`/news/${article.slug}`} key={`${copy}-${article.slug}`}>
                        {article.title}
                      </Link>
                    ))}
                  </div>
                ))}
              </div>
            </div>
          </div>
        </aside>
      )}

      {children}

      <footer className="news-footer">
        <div className="news-container news-footer-main">
          <div>
            <Link className="news-wordmark news-wordmark-footer" href="/news">
              <Image
                className="news-brand-image"
                src="/assets/images/campus-buzz%20logo.jpg"
                alt=""
                width={45}
                height={45}
              />
              <span className="news-wordmark-copy">
                <span className="news-wordmark-title">Campus <span>Buzz</span></span>
                <span className="news-wordmark-subtitle">THE CAMPUS, IN FOCUS</span>
              </span>
            </Link>
            <p>Independent reporting, student voices and the stories shaping Mzuzu University.</p>
          </div>
          <nav className="news-footer-links" aria-label="News links">
            <h2>Explore</h2>
            <Link href="/news">Latest news</Link>
            <Link href="/about">About us</Link>
            <Link href="/team">Our team</Link>
          </nav>
          <nav className="news-footer-links" aria-label="Get involved">
            <h2>Get involved</h2>
            <Link href="/register">Join the newsroom</Link>
            <Link href="/contact">Contact</Link>
            <Link href="/login">Sign in</Link>
          </nav>
        </div>
        <div className="news-container news-footer-bottom">
          <span>© {new Date().getFullYear()} CAMPUS BUZZ · MZUZU UNIVERSITY</span>
          <span>INDEPENDENT · CURIOUS · LOCAL</span>
        </div>
      </footer>
    </div>
  );
}
