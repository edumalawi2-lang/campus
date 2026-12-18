import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import {
  formatPublishedDate,
  formatVisitorCount,
  getArticleImageUrl,
  getCategories,
  getPublishedArticle,
  incrementArticleViews,
} from "@/lib/content";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";
import { NewsShell } from "@/components/news-shell";

export const dynamic = "force-dynamic";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  if (!isSupabaseConfigured()) return { title: "Supabase setup required" };

  const { slug } = await params;
  const article = await getPublishedArticle(slug);
  return article
    ? { title: article.title, description: article.excerpt }
    : { title: "Story not found" };
}

export default async function ArticlePage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const { slug } = await params;
  const [article, categories] = await Promise.all([
    getPublishedArticle(slug),
    getCategories(),
  ]);
  if (!article) notFound();
  const viewCount = await incrementArticleViews(article.id);
  const imageUrl = await getArticleImageUrl(article.featured_image);

  return (
    <NewsShell categories={categories}>
      <section className="news-container content-page">
        <nav className="page-breadcrumb" aria-label="Breadcrumb">
          <Link href="/news">News</Link>
          <span>/</span>
          <Link href={`/category/${article.category_slug}`}>{article.category_name}</Link>
          <span>/</span>
          <span>Story</span>
        </nav>
        <article className="article-page">
          <header className="article-heading">
            <Link className="article-category" href={`/category/${article.category_slug}`}>
              {article.category_name}
            </Link>
            <h1>{article.title}</h1>
            <p className="article-deck">{article.excerpt}</p>
            <div className="article-byline">
              <span>BY {article.author_name.toUpperCase()}</span>
              <span>{formatPublishedDate(article.published_at)}</span>
              <span>{formatVisitorCount(viewCount)}</span>
            </div>
          </header>
          <div className={`article-art${imageUrl ? " article-art-with-image" : ""}`}>
            {imageUrl && (
              <Image
                className="article-featured-image"
                src={imageUrl}
                alt=""
                width={1200}
                height={675}
                unoptimized
              />
            )}
            <span>{article.category_name}</span>
            <b>CB</b>
          </div>
          <div className="article-body">{article.body}</div>
          <footer className="full-news-footer">
            <Link className="news-button news-button-outline" href="/news">Back to all news</Link>
            <Link className="news-text-link" href={`/category/${article.category_slug}`}>
              More in {article.category_name} ↗
            </Link>
          </footer>
        </article>
      </section>
    </NewsShell>
  );
}
