import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import {
  type Article,
  formatPublishedDate,
  formatVisitorCount,
  getArticleImageUrl,
  getCategories,
  getPublishedArticles,
} from "@/lib/content";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";
import { NewsShell } from "@/components/news-shell";

export const metadata: Metadata = { title: "Latest news" };
export const dynamic = "force-dynamic";

type NewsArticle = Article & { imageUrl: string | null };

function StoryArt({ article, className = "" }: { article: NewsArticle; className?: string }) {
  return (
    <div className={`story-card-art${article.imageUrl ? " story-card-art-with-image" : ""}${className ? ` ${className}` : ""}`}>
      {article.imageUrl && (
        <Image
          className="story-featured-image"
          src={article.imageUrl}
          alt=""
          width={900}
          height={506}
          unoptimized
        />
      )}
      <span>{article.category_name}</span>
      <b>CB</b>
    </div>
  );
}

function StoryCard({ article }: { article: NewsArticle }) {
  return (
    <article className="story-card">
      <StoryArt article={article} />
      <div className="story-card-copy">
        <div className="story-meta">
          <span>{article.category_name}</span>
          <span>{formatVisitorCount(article.view_count)}</span>
        </div>
        <h3><Link href={`/news/${article.slug}`}>{article.title}</Link></h3>
        <p>{article.excerpt}</p>
        <Link className="story-read-link" href={`/news/${article.slug}`}>
          Read story <span aria-hidden="true">↗</span>
        </Link>
      </div>
    </article>
  );
}

function LeadStory({ article }: { article: NewsArticle }) {
  return (
    <article className="lead-story">
      <div className="lead-copy">
        <p className="news-kicker">{article.category_name} / LEAD STORY</p>
        <h1>{article.title}</h1>
        <p>{article.excerpt}</p>
        <div className="lead-actions">
          <Link className="news-button" href={`/news/${article.slug}`}>
            Read full story <span aria-hidden="true">↗</span>
          </Link>
          <Link className="news-text-link" href={`/category/${article.category_slug}`}>
            More in {article.category_name}
          </Link>
        </div>
        <div className="lead-byline">
          <span>BY {article.author_name.toUpperCase()}</span>
          <span>{formatPublishedDate(article.published_at)}</span>
          <span>{formatVisitorCount(article.view_count)}</span>
        </div>
      </div>
      <div className="lead-art">
        {article.imageUrl && (
          <Image
            className="lead-featured-image"
            src={article.imageUrl}
            alt=""
            width={900}
            height={700}
            unoptimized
          />
        )}
        <span className="lead-art-orbit lead-art-orbit-one" />
        <span className="lead-art-orbit lead-art-orbit-two" />
        <span className="lead-art-sun" />
        <div className="lead-art-panel">
          <b>CB</b>
          <small>CAMPUS BUZZ / MZUZU UNIVERSITY</small>
        </div>
        <span className="lead-art-caption">THE CAMPUS, IN FOCUS</span>
      </div>
    </article>
  );
}

function NewsArchive({
  articles,
  categories,
  heading,
  countLabel,
}: {
  articles: NewsArticle[];
  categories: Array<{ id: number; name: string; slug: string }>;
  heading: string;
  countLabel: string;
}) {
  return (
    <section className="archive-layout">
      <div>
        <div className="archive-heading">
          <h2>{heading}</h2>
          <span>{countLabel}</span>
        </div>
        {articles.length ? (
          <div className="story-grid">
            {articles.map((article) => <StoryCard article={article} key={article.id} />)}
          </div>
        ) : (
          <p className="empty-state-message">No stories match this view yet.</p>
        )}
      </div>
      <aside className="archive-sidebar">
        <section className="archive-widget">
          <p className="news-kicker">EXPLORE</p>
          <h2>News categories</h2>
          {categories.map((category) => (
            <Link
              className="archive-category-link"
              href={`/category/${category.slug}`}
              key={category.id}
            >
              {category.name} <span>↗</span>
            </Link>
          ))}
        </section>
        <section className="archive-widget">
          <p className="news-kicker">NEWSROOM</p>
          <h2>Campus voices</h2>
          <p>Read reporting and perspectives from across Mzuzu University.</p>
          <Link className="story-read-link" href="/about">About Campus Buzz ↗</Link>
        </section>
      </aside>
    </section>
  );
}

export default async function NewsPage({
  searchParams,
}: {
  searchParams: Promise<{ q?: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const { q = "" } = await searchParams;
  const [articles, categories] = await Promise.all([
    getPublishedArticles(q),
    getCategories(),
  ]);
  const news = await Promise.all(
    articles.map(async (article) => ({
      ...article,
      imageUrl: await getArticleImageUrl(article.featured_image),
    })),
  );
  const flashNews = news.filter((article) => article.is_flash).slice(0, 8);
  const lead = news[0] ?? null;
  const trending = news.filter((article) => article.is_trending).slice(0, 3);
  const top = news.filter((article) => article.is_top).slice(0, 3);
  const featured = top.length ? top : news.slice(1, 4);
  const usedIds = new Set([
    lead?.id,
    ...trending.map((article) => article.id),
    ...featured.map((article) => article.id),
  ]);
  const archive = news.filter((article) => !usedIds.has(article.id));

  return (
    <NewsShell
      categories={categories}
      flashNews={flashNews}
      q={q}
    >
      {q ? (
        <section className="news-container content-page">
          <div className="page-intro">
            <p className="news-kicker">CAMPUS BUZZ / SEARCH</p>
            <h1>Search results</h1>
            <p>{news.length} {news.length === 1 ? "story" : "stories"} found for “{q}”.</p>
          </div>
          <NewsArchive
            articles={news}
            categories={categories}
            heading="Stories matching your search"
            countLabel={`${news.length} ${news.length === 1 ? "story" : "stories"}`}
          />
        </section>
      ) : lead ? (
        <div className="news-main">
          <section className="news-container">
            <div className="edition-line">
              <span><i className="edition-dot" />TODAY&apos;S CAMPUS EDITION</span>
              <span>INDEPENDENT NEWS · STUDENT VOICES · LOCAL STORIES</span>
            </div>
            <div className="lead-layout">
              <LeadStory article={lead} />
              <aside className="front-sidebar">
                <section className="editor-note">
                  <p className="news-kicker">FROM THE EDITOR&apos;S DESK</p>
                  <h2>Stories that keep the campus connected.</h2>
                  <p>Campus Buzz brings together reporting, ideas and perspectives from across Mzuzu University.</p>
                  <Link className="news-text-link" href="/about">Our newsroom ↗</Link>
                </section>
                <section className="desk-preview">
                  <h2>Browse the newsroom</h2>
                  {categories.slice(0, 4).map((category) => (
                    <Link
                      className="desk-preview-link"
                      href={`/category/${category.slug}`}
                      key={category.id}
                    >
                      <span>0{category.id}</span>
                      <b>{category.name}</b>
                      <i>↗</i>
                    </Link>
                  ))}
                </section>
              </aside>
            </div>

            <nav className="topic-strip" aria-label="News categories">
              <span className="topic-strip-label">EXPLORE</span>
              {categories.map((category) => (
                <Link href={`/category/${category.slug}`} key={category.id}>
                  {category.name}
                </Link>
              ))}
            </nav>

            {trending.length > 0 && (
              <section className="trending-section">
                <div className="news-section-heading">
                  <div>
                    <p className="news-kicker">WHAT&apos;S BUZZING</p>
                    <h2>Trending now</h2>
                  </div>
                  <p>The stories drawing attention across campus right now.</p>
                </div>
                <div className="trending-grid">
                  {trending.map((article, index) => (
                    <Link className="trending-card" href={`/news/${article.slug}`} key={article.id}>
                      <span className="trending-number">{String(index + 1).padStart(2, "0")}</span>
                      <span>
                        <small>{article.category_name}</small>
                        <strong>{article.title}</strong>
                      </span>
                      <b className="trending-arrow">↗</b>
                    </Link>
                  ))}
                </div>
              </section>
            )}

            {featured.length > 0 && (
              <section className="featured-section">
                <div className="news-section-heading">
                  <div>
                    <p className="news-kicker">EDITOR&apos;S PICKS</p>
                    <h2>Featured stories</h2>
                  </div>
                  <p>Selected reporting and perspectives from the Campus Buzz newsroom.</p>
                </div>
                <div className="featured-layout">
                  <article className="featured-card featured-card-primary">
                    <StoryArt article={featured[0]} />
                    <div className="featured-card-copy">
                      <p className="news-kicker">{featured[0].category_name}</p>
                      <h3><Link href={`/news/${featured[0].slug}`}>{featured[0].title}</Link></h3>
                      <p>{featured[0].excerpt}</p>
                      <Link className="story-read-link" href={`/news/${featured[0].slug}`}>
                        Read story <span aria-hidden="true">↗</span>
                      </Link>
                    </div>
                  </article>
                  {featured.length > 1 && (
                    <div className="featured-side">
                      {featured.slice(1).map((article) => (
                        <article className="featured-card featured-card-compact" key={article.id}>
                          <StoryArt article={article} />
                          <div className="featured-card-copy">
                            <p className="news-kicker">{article.category_name}</p>
                            <h3><Link href={`/news/${article.slug}`}>{article.title}</Link></h3>
                            <Link className="story-read-link" href={`/news/${article.slug}`}>
                              Read story <span aria-hidden="true">↗</span>
                            </Link>
                          </div>
                        </article>
                      ))}
                    </div>
                  )}
                </div>
              </section>
            )}

            {categories.length > 0 && (
              <section className="category-section">
                <div className="news-section-heading">
                  <div>
                    <p className="news-kicker">NEWS DESKS</p>
                    <h2>Find your interest</h2>
                  </div>
                  <p>Explore stories by category across the campus newsroom.</p>
                </div>
                <div className="category-grid">
                  {categories.slice(0, 6).map((category, index) => (
                    <Link className="category-card" href={`/category/${category.slug}`} key={category.id}>
                      <span className="category-card-label">DESK {String(index + 1).padStart(2, "0")}</span>
                      <h3>{category.name}</h3>
                      <p>Read the latest stories and perspectives from this newsroom desk.</p>
                      <span className="category-card-link">Browse stories <b>↗</b></span>
                    </Link>
                  ))}
                </div>
              </section>
            )}

            {archive.length > 0 && (
              <section className="desks-section">
                <NewsArchive
                  articles={archive}
                  categories={categories}
                  heading="Latest from the newsroom"
                  countLabel={`${archive.length} ${archive.length === 1 ? "story" : "stories"}`}
                />
              </section>
            )}
          </section>
        </div>
      ) : (
        <section className="news-container empty-state">
          <p className="news-kicker">CAMPUS BUZZ / NEWSROOM</p>
          <h1>No stories published yet</h1>
          <p>Published newsroom stories will appear here.</p>
          <Link className="news-button" href="/">Return home</Link>
        </section>
      )}
    </NewsShell>
  );
}
