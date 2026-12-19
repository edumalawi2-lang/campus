import Link from "next/link";
import { notFound, redirect } from "next/navigation";
import { reviewArticle, saveArticle, submitArticle, updateArticlePlacement } from "@/app/actions/newsroom";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";
import { AiArticleAssistant } from "@/components/ai-article-assistant";

export const dynamic = "force-dynamic";

export default async function EditStoryPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ error?: string; saved?: string }>;
}) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  const { id } = await params;
  const { error, saved } = await searchParams;
  const supabase = await createSupabaseServerClient();
  const [{ data: article, error: articleError }, { data: categories, error: categoriesError }] =
    await Promise.all([
      supabase.from("articles").select("*").eq("id", id).maybeSingle(),
      supabase.from("news_categories").select("id, name").order("name"),
    ]);
  if (articleError) throw new Error(`Could not load the story: ${articleError.message}`);
  if (categoriesError) throw new Error(`Could not load story categories: ${categoriesError.message}`);
  if (!article) notFound();

  const isPublisher = hasAnyRole(user, ["admin", "publisher"]);
  const canEdit =
    (article.author_id === user.id && article.status === "draft") ||
    (user.roles.includes("admin") && article.status !== "published");
  if (!canEdit && !isPublisher) redirect("/dashboard/stories");
  const isAdmin = user.roles.includes("admin");
  const canSubmit =
    article.author_id === user.id && article.status === "draft" && !isAdmin;
  const canPublishDraftDirectly = isAdmin && article.status === "draft";
  const canReview = isPublisher && ["review", "approved"].includes(article.status);

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">STORY DESK / {canEdit ? "EDIT DRAFT" : "REVIEW"}</p>
          <h1>{canEdit ? "Edit story" : "Review story"}</h1>
          <p><span className={`status-pill status-${article.status}`}>{article.status}</span></p>
        </div>
        <Link className="dashboard-outline-action" href="/dashboard/stories">Back to story desk</Link>
      </div>
      {saved && <p className="notice info">Draft saved.</p>}
      {error && <p className="notice">This action could not be completed. Check the story status, image and your role.</p>}
      {canEdit ? (
        <>
          <AiArticleAssistant />
          <form className="simple-form" action={saveArticle} encType="multipart/form-data">
          <input type="hidden" name="article_id" value={article.id} />
          <label>Headline<input name="title" defaultValue={article.title} minLength={5} maxLength={180} required /></label>
          <label>Summary<textarea name="excerpt" defaultValue={article.excerpt} minLength={10} maxLength={500} required /></label>
          <label>Story section
            <select name="category_id" defaultValue={String(article.category_id)} required>
              {categories.map((category) => <option value={category.id} key={category.id}>{category.name}</option>)}
            </select>
          </label>
          <label>Story text<textarea id="story-body" name="body" defaultValue={article.body} minLength={30} maxLength={50000} required /></label>
          <fieldset className="placement-fields">
            <legend>Homepage and news placement</legend>
            <label><input type="checkbox" name="is_flash" defaultChecked={article.is_flash} /> Flash news</label>
            <label><input type="checkbox" name="is_top" defaultChecked={article.is_top} /> Top news</label>
            <label><input type="checkbox" name="is_breaking" defaultChecked={article.is_breaking} /> Breaking news</label>
            <label><input type="checkbox" name="is_trending" defaultChecked={article.is_trending} /> Trending news</label>
          </fieldset>
          {article.featured_image && <p className="muted">A featured image is already attached. Choose another file only to replace it.</p>}
          <label>Replace featured image (JPG, PNG or WebP, max 5 MB)<input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" /></label>
          <button className="news-button" type="submit">Save draft</button>
          </form>
        </>
      ) : (
        <article className="plain-list">
          <h2>{article.title}</h2>
          <p>{article.excerpt}</p>
          <div className="article-body">{article.body}</div>
          {article.review_note && <p className="notice info"><strong>Feedback:</strong> {article.review_note}</p>}
        </article>
      )}
      {canSubmit && (
        <form action={submitArticle} style={{ marginTop: 18 }}>
          <input type="hidden" name="article_id" value={article.id} />
          <button className="news-button" type="submit">Submit for review</button>
        </form>
      )}
      {canPublishDraftDirectly && (
        article.featured_image ? (
          <form action={reviewArticle} className="simple-form" style={{ marginTop: 18 }}>
            <input type="hidden" name="article_id" value={article.id} />
            <p className="muted">Admins can publish this draft directly without publisher approval.</p>
            <button className="news-button" type="submit" name="review_action" value="publish">
              Publish directly
            </button>
          </form>
        ) : (
          <p className="notice info" style={{ marginTop: 18 }}>
            Add a featured image before publishing this draft.
          </p>
        )
      )}
      {canReview && (
        <div className="content-section">
          <form action={reviewArticle} className="simple-form">
            <input type="hidden" name="article_id" value={article.id} />
            <label>Review feedback (required when requesting changes)<textarea name="feedback" maxLength={1000} /></label>
            <div className="inline-actions">
              <button className="news-button" type="submit" name="review_action" value="publish">Publish story</button>
              <button className="news-button news-button-outline" type="submit" name="review_action" value="request_changes">Request changes</button>
            </div>
          </form>
        </div>
      )}
      {article.status === "published" && isPublisher && (
        <form action={updateArticlePlacement} className="simple-form placement-panel">
          <input type="hidden" name="article_id" value={article.id} />
          <h2 className="dashboard-subheading">News placements</h2>
          <fieldset className="placement-fields">
            <legend>Choose where this published story appears</legend>
            <label><input type="checkbox" name="is_flash" defaultChecked={article.is_flash} /> Flash news</label>
            <label><input type="checkbox" name="is_top" defaultChecked={article.is_top} /> Top news</label>
            <label><input type="checkbox" name="is_breaking" defaultChecked={article.is_breaking} /> Breaking news</label>
            <label><input type="checkbox" name="is_trending" defaultChecked={article.is_trending} /> Trending news</label>
          </fieldset>
          <button className="news-button" type="submit">Update placements</button>
        </form>
      )}
    </section>
  );
}
