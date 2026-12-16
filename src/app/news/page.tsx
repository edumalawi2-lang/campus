import type { Metadata } from "next";
import Link from "next/link";
import Image from "next/image";
import { getArticleImageUrl, getCategories, getPublishedArticles } from "@/lib/content";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

export const metadata: Metadata = { title: "Latest news" };
export const dynamic = "force-dynamic";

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

  return (
    <section className="page-wrap content-section">
      <p className="news-kicker">CAMPUS BUZZ / THE NEWSROOM</p>
      <h1 className="content-title">Latest news</h1>
      <p className="content-intro">Reporting, ideas and perspectives from Mzuzu University.</p>
      <form className="simple-form" action="/news" method="get" style={{ margin: "24px 0" }}>
        <label>
          Search stories
          <input type="search" name="q" defaultValue={q} placeholder="Search headlines and stories" />
        </label>
        <button className="news-button" type="submit">Search stories</button>
      </form>
      <nav className="inline-actions" aria-label="News categories" style={{ marginBottom: 28 }}>
        {categories.map((category) => (
          <Link className="news-text-link" href={`/category/${category.slug}`} key={category.id}>
            {category.name}
          </Link>
        ))}
      </nav>
      {news.length ? (
        <div className="article-list">
          {news.map((article) => (
            <article className="article-card" key={article.id}>
              {article.imageUrl ? (
                <Image src={article.imageUrl} alt="" width={900} height={506} unoptimized />
              ) : null}
              <div className="article-card-content">
                <span className="article-meta">{article.category_name} · {article.author_name}</span>
                <h2><Link href={`/news/${article.slug}`}>{article.title}</Link></h2>
                <p>{article.excerpt}</p>
                <Link className="news-text-link" href={`/news/${article.slug}`}>Read story ↗</Link>
              </div>
            </article>
          ))}
        </div>
      ) : (
        <p className="notice info">{q ? "No stories matched your search." : "No stories have been published yet."}</p>
      )}
    </section>
  );
}
