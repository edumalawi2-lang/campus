import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import {
  formatPublishedDate,
  formatVisitorCount,
  getArticleImageUrl,
  getPublishedArticle,
  incrementArticleViews,
} from "@/lib/content";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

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
  const article = await getPublishedArticle(slug);
  if (!article) notFound();
  const viewCount = await incrementArticleViews(article.id);
  const imageUrl = await getArticleImageUrl(article.featured_image);

  return (
    <article className="page-wrap content-section full-news-article">
      <Link className="news-text-link" href="/news">← All news</Link>
      <header className="full-news-header">
        <p className="news-kicker"><Link href={`/category/${article.category_slug}`}>{article.category_name}</Link></p>
        <h1 className="content-title">{article.title}</h1>
        <p className="content-intro">{article.excerpt}</p>
        <div className="full-news-byline">
          <span className="byline-avatar" aria-hidden="true">{article.author_name.slice(0, 1).toUpperCase()}</span>
          <span><strong>{article.author_name}</strong><small>Author</small></span>
          <span className="byline-divider" aria-hidden="true" />
          <span><strong>{formatPublishedDate(article.published_at)}</strong><small>Published</small></span>
          <span className="byline-divider" aria-hidden="true" />
          <span><strong>{formatVisitorCount(viewCount)}</strong><small>Story visitors</small></span>
        </div>
      </header>
      {imageUrl ? (
        <Image className="article-hero-image" src={imageUrl} alt="" width={1200} height={675} unoptimized />
      ) : null}
      <div className="article-body full-news-body">{article.body}</div>
      <footer className="full-news-footer">
        <Link className="news-button news-button-outline" href="/news">Back to all news</Link>
        <Link className="news-text-link" href={`/category/${article.category_slug}`}>More in {article.category_name} ↗</Link>
      </footer>
    </article>
  );
}
