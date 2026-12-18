import Image from "next/image";
import Link from "next/link";
import {
  getArticleImageUrl,
  getCategories,
  getHomepageHeroImageUrl,
  getPublishedArticles,
  formatPublishedDate,
} from "@/lib/content";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  if (!isSupabaseConfigured()) {
    return <SupabaseSetupNotice />;
  }

  const [articles, categories, heroImageUrl] = await Promise.all([
    getPublishedArticles(),
    getCategories(),
    getHomepageHeroImageUrl(),
  ]);
  const latest = await Promise.all(
    articles.slice(0, 3).map(async (article) => ({
      ...article,
      imageUrl: await getArticleImageUrl(article.featured_image),
    })),
  );
  const flashNews = articles.filter((article) => article.is_flash).slice(0, 8);
  const breakingNews = articles.find((article) => article.is_breaking);
  const topNews = await Promise.all(
    articles.filter((article) => article.is_top).slice(0, 3).map(async (article) => ({
      ...article,
      imageUrl: await getArticleImageUrl(article.featured_image),
    })),
  );
  const trendingNews = articles.filter((article) => article.is_trending).slice(0, 6);

  return (
    <>
      {flashNews.length > 0 && (
        <aside className="flash-news-bar" aria-label="Flash news">
          <div className="page-wrap flash-news-inner">
            <strong>FLASH NEWS</strong>
            <div className="flash-news-items">
              {flashNews.map((article) => (
                <Link href={`/news/${article.slug}`} key={article.id}>{article.title}</Link>
              ))}
            </div>
          </div>
        </aside>
      )}
      <section className="hero">
        <div className="hero-content">
          <p className="eyebrow"><span className="eyebrow-dot" /> THE CAMPUS, IN FOCUS</p>
          <h1 className="hero-title">Get Buzz, <span>Share The Vibes</span></h1>
          <p className="hero-intro">
            Independent news, fresh perspectives and the everyday stories shaping
            life at Mzuzu University.
          </p>
          <div className="hero-actions">
            <Link className="button" href="/news">Explore the latest <span>↗</span></Link>
            <Link className="text-link" href="/about">Our mission</Link>
          </div>
          <div className="hero-note"><span className="note-line" /> A STUDENT-LED NEWSROOM</div>
        </div>
        {heroImageUrl ? (
          <div className="hero-art hero-art-has-image">
            <Image
              className="hero-uploaded-image"
              src={heroImageUrl}
              alt="Campus Buzz homepage feature"
              width={960}
              height={720}
              unoptimized
              preload
            />
          </div>
        ) : (
          <div className="hero-art" aria-hidden="true">
            <div className="art-orbit" />
            <div className="art-orbit orbit-two" />
            <div className="art-sun" />
            <div className="art-panel">
              <span className="panel-tag">CAMPUS FREQUENCY / 01</span>
              <div className="soundwave">{Array.from({ length: 19 }, (_, i) => <i key={i} />)}</div>
              <span className="panel-caption">STORIES IN MOTION</span>
            </div>
            <span className="art-index">MZUNI · MALAWI</span>
            <span className="art-spark">✳</span>
          </div>
        )}
        <div className="hero-bottom">
          <span>INFORMED BY OUR COMMUNITY</span>
          <span>INDEPENDENT <b>✳</b> CURIOUS <b>✳</b> LOCAL</span>
        </div>
      </section>

      <aside className="page-wrap home-banner" aria-label="Advertise with Campus Buzz">
        <div className="home-banner-copy">
          <span>ADVERTISEMENT</span>
          <strong>Put your message in front of the Mzuzu University community.</strong>
        </div>
        <Link className="home-banner-link" href="/contact">Advertise with us <span aria-hidden="true">↗</span></Link>
        <span className="home-banner-mark" aria-hidden="true">CB</span>
      </aside>

      {breakingNews && (
        <aside className="breaking-news-bar" aria-label="Breaking news">
          <span>BREAKING</span>
          <Link href={`/news/${breakingNews.slug}`}>{breakingNews.title}</Link>
          <Link href={`/news/${breakingNews.slug}`} aria-label={`Read ${breakingNews.title}`}>READ ↗</Link>
        </aside>
      )}

      {(topNews.length > 0 || trendingNews.length > 0) && (
        <section className="page-wrap news-highlights">
          {topNews.length > 0 && (
            <div className="top-news-column">
              <div className="highlight-heading"><p>TOP NEWS</p><span>EDITOR&apos;S PICKS</span></div>
              <div className="top-news-list">
                {topNews.map((article) => (
                  <article className="top-news-card" key={article.id}>
                    {article.imageUrl ? (
                      <Image src={article.imageUrl} alt="" width={600} height={360} unoptimized />
                    ) : <div className="top-news-placeholder" />}
                    <div>
                      <span>{article.category_name}</span>
                      <h3><Link href={`/news/${article.slug}`}>{article.title}</Link></h3>
                    </div>
                  </article>
                ))}
              </div>
            </div>
          )}
          {trendingNews.length > 0 && (
            <aside className="trending-news-column">
              <div className="highlight-heading"><p>TRENDING</p><span>WHAT&apos;S BUZZING</span></div>
              <ol>
                {trendingNews.map((article, index) => (
                  <li key={article.id}>
                    <span>{String(index + 1).padStart(2, "0")}</span>
                    <Link href={`/news/${article.slug}`}>{article.title}</Link>
                  </li>
                ))}
              </ol>
            </aside>
          )}
        </section>
      )}

      <section className="intro-section">
        <p className="section-label"><span>01</span> WHO WE ARE</p>
        <div className="intro-copy">
          <h2>A campus is more than a place. It&apos;s a <em>conversation.</em></h2>
          <p>
            Campus Buzz brings the Mzuzu University community closer to the stories
            that matter — with student voices, thoughtful reporting and room for
            new ideas.
          </p>
          <Link className="text-link purple-link" href="/about">More about Campus Buzz ↗</Link>
        </div>
        <div className="intro-stamp"><b>CB</b>EST.<br />MZUZU<br />UNIVERSITY</div>
      </section>

      <section className="roles-section">
        <div className="section-heading">
          <div><p className="eyebrow">THE NEWSROOM</p><h2>Find your voice.</h2></div>
          <p>Join a community of curious reporters, writers and editors sharing what matters.</p>
        </div>
        <div className="role-grid">
          {[
            ["01", "Reporters", "Find the stories and people shaping campus life."],
            ["02", "Writers", "Turn ideas and experiences into compelling stories."],
            ["03", "Editors", "Help every story find its clearest voice."],
            ["04", "Publishers", "Bring the newsroom’s best work to the community."],
          ].map(([number, role, description]) => (
            <Link className="role-card" href="/register" key={role}>
              <span className="role-number">{number} / NEWSROOM</span>
              <span className="role-symbol">✳</span>
              <h3>{role}</h3>
              <p>{description}</p>
              <span className="role-arrow">↗</span>
            </Link>
          ))}
        </div>
      </section>

      <section className="page-wrap content-section">
        <div className="news-section-heading">
          <div><span className="news-kicker">LATEST STORIES</span><h2>From around campus</h2></div>
          <Link className="news-text-link" href="/news">All news ↗</Link>
        </div>
        {latest.length ? (
          <div className="article-list">
            {latest.map((article) => (
              <article className="article-card" key={article.id}>
                {article.imageUrl ? (
                  <Link href={`/news/${article.slug}`} aria-label={`Read ${article.title}`}>
                    <Image src={article.imageUrl} alt="" width={800} height={450} unoptimized />
                  </Link>
                ) : null}
                <div className="article-card-content">
                  <span className="article-meta">{article.category_name}</span>
                  <div className="article-card-byline">
                    <span>By {article.author_name}</span>
                    <time dateTime={article.published_at ?? undefined}>{formatPublishedDate(article.published_at)}</time>
                  </div>
                  <h2><Link href={`/news/${article.slug}`}>{article.title}</Link></h2>
                  <p>{article.excerpt}</p>
                  <Link className="news-text-link" href={`/news/${article.slug}`}>Read full story ↗</Link>
                </div>
              </article>
            ))}
          </div>
        ) : (
          <p className="muted">No stories have been published yet. Check back soon.</p>
        )}
        {categories.length > 0 && (
          <p className="inline-actions" style={{ marginTop: 24 }}>
            {categories.map((category) => (
              <Link className="news-text-link" href={`/category/${category.slug}`} key={category.id}>
                {category.name} ↗
              </Link>
            ))}
          </p>
        )}
      </section>
      <section className="join-banner">
        <div><p className="eyebrow">YOUR CAMPUS. YOUR STORIES.</p><h2>Make room for<br />your perspective.</h2></div>
        <Link className="button button-light" href="/register">Join the newsroom <span>↗</span></Link>
        <span className="banner-star" aria-hidden="true">✳</span>
      </section>
    </>
  );
}
