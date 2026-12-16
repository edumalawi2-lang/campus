import type { Metadata } from "next";
import Link from "next/link";

export const metadata: Metadata = { title: "Contact the newsroom" };

export default function ContactPage() {
  return (
    <section className="page-wrap content-section">
      <p className="news-kicker">GET IN TOUCH</p>
      <h1 className="content-title">Contact the newsroom</h1>
      <p className="content-intro">
        Have a question, story idea or request for newsroom access? Here’s how to get started.
      </p>
      <div className="article-list" style={{ marginTop: 30 }}>
        <article className="article-card article-card-content">
          <span className="article-meta">01 / STORY IDEAS</span>
          <h2>Share a lead</h2>
          <p>Bring your story idea to a Campus Buzz newsroom administrator, who can connect you with the editorial team.</p>
          <p className="muted">Please don’t send confidential or sensitive information through this website.</p>
        </article>
        <article className="article-card article-card-content">
          <span className="article-meta">02 / NEWSROOM ACCESS</span>
          <h2>Request an account</h2>
          <p>Create an account and request one or more newsroom roles. An administrator will review your request.</p>
          <div className="inline-actions">
            <Link className="news-button" href="/register">Request access ↗</Link>
            <Link className="news-text-link" href="/login">Member sign in</Link>
          </div>
        </article>
      </div>
      <p className="notice info" style={{ marginTop: 24 }}>
        No public newsroom email or message form has been configured yet.
      </p>
    </section>
  );
}
