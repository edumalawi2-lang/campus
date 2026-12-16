import type { Metadata } from "next";
import Link from "next/link";

export const metadata: Metadata = { title: "About Campus Buzz" };

export default function AboutPage() {
  return (
    <section className="page-wrap content-section">
      <p className="news-kicker">WHO WE ARE</p>
      <h1 className="content-title">A campus newsroom, told from the inside.</h1>
      <p className="content-intro">
        Independent student media sharing the people, ideas and stories shaping
        life at Mzuzu University.
      </p>
      <div className="roles-section" style={{ marginTop: 42, padding: 32 }}>
        <h2>Our point of view</h2>
        <p className="content-intro">
          Campus Buzz Media is a student-led media platform at Mzuzu University.
          We make room for fresh perspectives, thoughtful reporting and the
          stories our community deserves to hear.
        </p>
        <p className="content-intro">
          Our newsroom brings reporters, writers, editors and publishers together
          to ask questions, develop ideas and communicate clearly with readers.
          We believe a strong campus conversation begins with curiosity, care and
          attention to the people behind each story.
        </p>
      </div>
      <section className="content-section">
        <div className="news-section-heading">
          <div><span className="news-kicker">OUR DESKS</span><h2>Many roles. One newsroom.</h2></div>
          <p>Each role helps move a story from an idea to a clear, reader-ready piece.</p>
        </div>
        <ul className="plain-list">
          <li>Reporters find and investigate stories.</li>
          <li>Writers shape ideas into engaging pieces.</li>
          <li>Editors strengthen accuracy, clarity and structure.</li>
          <li>Publishers prepare approved work for readers.</li>
        </ul>
        <Link className="news-text-link" href="/register">Join the newsroom ↗</Link>
      </section>
    </section>
  );
}
