import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getCustomPage } from "@/lib/content";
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
  const page = await getCustomPage(slug);
  return { title: page?.title ?? "Page" };
}

export default async function CustomPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const { slug } = await params;
  const page = await getCustomPage(slug);
  if (!page) notFound();

  return (
    <article className="page-wrap content-section">
      <p className="news-kicker">CAMPUS BUZZ / COMMUNITY</p>
      <h1 className="content-title">{page.title}</h1>
      <div className="article-body">{page.body}</div>
    </article>
  );
}
