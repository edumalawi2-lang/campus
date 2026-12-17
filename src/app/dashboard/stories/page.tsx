import Link from "next/link";
import { redirect } from "next/navigation";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function StoryDeskPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; submitted?: string; reviewed?: string; published?: string }>;
}) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!hasAnyRole(user, ["admin", "reporter", "writer", "editor", "publisher"])) {
    redirect("/dashboard?error=access");
  }
  const { error, submitted, reviewed, published } = await searchParams;
  const supabase = await createSupabaseServerClient();
  let query = supabase
    .from("articles")
    .select("id, author_id, slug, title, status, updated_at, review_note")
    .order("updated_at", { ascending: false });
  if (!hasAnyRole(user, ["admin", "publisher", "editor"])) {
    query = query.eq("author_id", user.id);
  }
  const { data: articles, error: loadError } = await query;
  if (loadError) throw new Error(`Could not load stories: ${loadError.message}`);

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div><p className="eyebrow">CAMPUS BUZZ / WORKSPACE</p><h1>Story desk</h1><p>Draft, submit and review newsroom stories.</p></div>
        {hasAnyRole(user, ["admin", "reporter", "writer", "editor"]) && (
          <Link className="news-button" href="/dashboard/stories/new">New story ↗</Link>
        )}
      </div>
      {submitted && <p className="notice info">Story submitted for review.</p>}
      {published && <p className="notice info">Story published.</p>}
      {reviewed && <p className="notice info">Story review updated.</p>}
      {error && <p className="notice">{error === "image" ? "Use a JPG, PNG or WebP image up to 5 MB." : "The story action could not be completed. Check your permissions and try again."}</p>}
      {articles.length ? (
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>Story</th><th>Status</th><th>Updated</th><th /></tr></thead>
            <tbody>
              {articles.map((article) => (
                <tr key={article.id}>
                  <td><strong>{article.title}</strong>{article.review_note && <p className="muted">{article.review_note}</p>}</td>
                  <td><span className={`status-pill status-${article.status}`}>{article.status}</span></td>
                  <td>{new Date(article.updated_at).toLocaleDateString()}</td>
                  <td><Link className="news-text-link" href={`/dashboard/stories/${article.id}`}>Open ↗</Link></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : <p className="notice info">No newsroom stories yet.</p>}
    </section>
  );
}
