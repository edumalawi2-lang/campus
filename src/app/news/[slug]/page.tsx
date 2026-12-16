import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { getArticleImageUrl, getPublishedArticle } from "@/lib/content";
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
  const imageUrl = await getArticleImageUrl(article.featured_image);

  return (
    <article className="page-wrap content-section">
      <p className="news-kicker"><Link href={`/category/${article.category_slug}`}>{article.category_name}</Link></p>
      <h1 className="content-title">{article.title}</h1>
      <p className="content-intro">{article.excerpt}</p>
      <p className="article-meta">
        By {article.author_name} · {article.published_at ? new Date(article.published_at).toLocaleDateString() : ""}
      </p>
      {imageUrl ? (
        <Image className="article-hero-image" src={imageUrl} alt="" width={1200} height={675} unoptimized />
      ) : null}
      <div className="article-body">{article.body}</div>
    </article>
  );
}
