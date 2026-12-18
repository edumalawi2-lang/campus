import { createSupabaseServerClient } from "@/lib/supabase/server";
import type { Database } from "@/lib/database.types";

export type Article = Database["public"]["Tables"]["articles"]["Row"] & {
  category_name: string;
  category_slug: string;
  author_name: string;
};

export function formatPublishedDate(publishedAt: string | null) {
  if (!publishedAt) return "Date unavailable";
  return new Intl.DateTimeFormat("en-MW", {
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  }).format(new Date(publishedAt));
}

export function formatVisitorCount(count: number) {
  const formatted = new Intl.NumberFormat("en-MW").format(count);
  return `${formatted} ${count === 1 ? "visitor" : "visitors"}`;
}

export async function getCategories() {
  const supabase = await createSupabaseServerClient();
  const { data, error } = await supabase
    .from("news_categories")
    .select("id, slug, name, description")
    .order("name");
  if (error) throw new Error(`Could not load categories: ${error.message}`);
  return data;
}

export async function getPublishedArticles(search = "", categoryId?: number) {
  const supabase = await createSupabaseServerClient();
  let query = supabase
    .from("articles")
    .select(
      "id, author_id, category_id, slug, title, excerpt, body, featured_image, is_flash, is_top, is_breaking, is_trending, status, review_note, created_at, updated_at, published_at, view_count",
    )
    .eq("status", "published")
    .order("published_at", { ascending: false });

  if (search.trim()) {
    const term = search.trim().slice(0, 100).replace(/[,%().\\]/g, " ");
    query = query.or(
      `title.ilike.%${term}%,excerpt.ilike.%${term}%,body.ilike.%${term}%`,
    );
  }
  if (categoryId !== undefined) query = query.eq("category_id", categoryId);

  const { data: articles, error } = await query;
  if (error) throw new Error(`Could not load published articles: ${error.message}`);
  if (!articles.length) return [];

  const categoryIds = [...new Set(articles.map((article) => article.category_id))];
  const authorIds = [...new Set(articles.map((article) => article.author_id))];
  const [
    { data: categories, error: categoriesError },
    { data: authors, error: authorsError },
  ] = await Promise.all([
    supabase.from("news_categories").select("id, name, slug").in("id", categoryIds),
    supabase.from("profiles").select("id, name").in("id", authorIds),
  ]);
  if (categoriesError) {
    throw new Error(`Could not load article categories: ${categoriesError.message}`);
  }
  if (authorsError) {
    throw new Error(`Could not load article authors: ${authorsError.message}`);
  }

  const categoryById = new Map(categories.map((category) => [category.id, category]));
  const authorById = new Map(authors.map((author) => [author.id, author]));

  return articles.map((article) => {
    const category = categoryById.get(article.category_id);
    const author = authorById.get(article.author_id);
    if (!category || !author) {
      throw new Error(`Article ${article.id} has missing category or author data.`);
    }
    return {
      ...article,
      category_name: category.name,
      category_slug: category.slug,
      author_name: author.name,
    };
  });
}

export async function getPublishedArticle(slug: string) {
  const supabase = await createSupabaseServerClient();
  const { data: article, error } = await supabase
    .from("articles")
    .select(
      "id, author_id, category_id, slug, title, excerpt, body, featured_image, is_flash, is_top, is_breaking, is_trending, status, review_note, created_at, updated_at, published_at, view_count",
    )
    .eq("slug", slug)
    .eq("status", "published")
    .maybeSingle();
  if (error) throw new Error(`Could not load the published story: ${error.message}`);
  if (!article) return null;

  const [
    { data: category, error: categoryError },
    { data: author, error: authorError },
  ] = await Promise.all([
    supabase
      .from("news_categories")
      .select("name, slug")
      .eq("id", article.category_id)
      .single(),
    supabase.from("profiles").select("name").eq("id", article.author_id).single(),
  ]);
  if (categoryError) {
    throw new Error(`Could not load the story category: ${categoryError.message}`);
  }
  if (authorError) {
    throw new Error(`Could not load the story author: ${authorError.message}`);
  }
  return {
    ...article,
    category_name: category.name,
    category_slug: category.slug,
    author_name: author.name,
  } satisfies Article;
}

export async function incrementArticleViews(articleId: string) {
  const supabase = await createSupabaseServerClient();
  const { data, error } = await supabase.rpc("increment_article_views", {
    article_id: articleId,
  });
  if (error) throw new Error(`Could not record the story visit: ${error.message}`);
  return data;
}

export async function getArticleImageUrl(path: string | null) {
  if (!path) return null;
  const { createSupabaseServiceClient } = await import("@/lib/supabase/server");
  const service = createSupabaseServiceClient();
  const { data, error } = await service.storage
    .from("newsroom-media")
    .createSignedUrl(path, 60 * 10);
  if (error) throw new Error(`Could not authorize the article image: ${error.message}`);
  return data.signedUrl;
}

export async function getHomepageHeroImageUrl() {
  const supabase = await createSupabaseServerClient();
  const { data: settings, error } = await supabase
    .from("site_settings")
    .select("hero_image")
    .eq("setting_key", "homepage")
    .maybeSingle();
  if (error) throw new Error(`Could not load the homepage hero image: ${error.message}`);
  return getArticleImageUrl(settings?.hero_image ?? null);
}

export async function getCustomPage(slug: string) {
  const supabase = await createSupabaseServerClient();
  const { data, error } = await supabase
    .from("custom_pages")
    .select("id, title, slug, body, status, published_at")
    .eq("slug", slug)
    .eq("status", "published")
    .maybeSingle();
  if (error) throw new Error(`Could not load this page: ${error.message}`);
  return data;
}
