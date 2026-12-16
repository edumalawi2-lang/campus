import type { Metadata } from "next";
import Link from "next/link";
import Image from "next/image";
import { notFound } from "next/navigation";
import { getArticleImageUrl, getCategories, getPublishedArticles } from "@/lib/content";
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
  const categories = await getCategories();
  const category = categories.find((item) => item.slug === slug);
  return { title: category?.name ?? "Category" };
}

export default async function CategoryPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const { slug } = await params;
  const categories = await getCategories();
  const category = categories.find((item) => item.slug === slug);
  if (!category) notFound();
  const articles = await getPublishedArticles("", category.id);
  const news = await Promise.all(
    articles.map(async (article) => ({
      ...article,
      imageUrl: await getArticleImageUrl(article.featured_image),
    })),
  );

  return (
    <section className="page-wrap content-section">
      <p className="news-kicker">NEWS / CATEGORY</p>
      <h1 className="content-title">{category.name}</h1>
      <p className="content-intro">{category.description}</p>
      {news.length ? (
        <div className="article-list" style={{ marginTop: 32 }}>
          {news.map((article) => (
            <article className="article-card" key={article.id}>
              {article.imageUrl ? <Image src={article.imageUrl} alt="" width={900} height={506} unoptimized /> : null}
              <div className="article-card-content">
                <span className="article-meta">{article.author_name}</span>
                <h2><Link href={`/news/${article.slug}`}>{article.title}</Link></h2>
                <p>{article.excerpt}</p>
              </div>
            </article>
          ))}
        </div>
      ) : <p className="notice info">No published stories in this section yet.</p>}
    </section>
  );
}
