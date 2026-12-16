import { saveCustomPage } from "@/app/actions/newsroom";
import { requireRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function CustomPagesAdmin({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; saved?: string }>;
}) {
  await requireRole(["admin"]);
  const { error, saved } = await searchParams;
  const supabase = await createSupabaseServerClient();
  const { data: pages, error: loadError } = await supabase
    .from("custom_pages")
    .select("id, title, slug, body, status")
    .order("updated_at", { ascending: false });
  if (loadError) throw new Error(`Could not load custom pages: ${loadError.message}`);

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">ADMINISTRATION / CONTENT</p>
          <h1>Custom pages</h1>
          <p>Create and manage the supporting pages on your public site.</p>
        </div>
      </div>
      {saved && <p className="notice info">Page saved.</p>}
      {error && <p className="notice">Page could not be saved. Check the fields and ensure the slug is unique.</p>}
      {pages.length ? (
        <div className="dashboard-page-list">
          {pages.map((page) => (
            <details className="dashboard-page-record" key={page.id}>
              <summary>
                <span><strong>{page.title}</strong><small>/p/{page.slug}</small></span>
                <span className={`status-pill status-${page.status}`}>{page.status}</span>
              </summary>
              <form className="simple-form" action={saveCustomPage}>
                <input type="hidden" name="page_id" value={page.id} />
                <label>Title<input name="title" defaultValue={page.title} minLength={2} maxLength={160} required /></label>
                <label>URL slug<input name="slug" defaultValue={page.slug} maxLength={100} required /></label>
                <label>Content<textarea name="body" defaultValue={page.body} maxLength={50000} required /></label>
                <label>Status
                  <select name="status" defaultValue={page.status}>
                    <option value="draft">Draft</option><option value="published">Published</option>
                  </select>
                </label>
                <button className="news-button" type="submit">Save page</button>
              </form>
            </details>
          ))}
        </div>
      ) : (
        <p className="dashboard-empty-state">No custom pages yet. Create your first page below.</p>
      )}
      <h2 className="dashboard-subheading">Create a page</h2>
      <form className="simple-form" action={saveCustomPage}>
        <label>Title<input name="title" minLength={2} maxLength={160} required /></label>
        <label>URL slug<input name="slug" maxLength={100} required /></label>
        <label>Content<textarea name="body" maxLength={50000} required /></label>
        <label>Status<select name="status" defaultValue="draft"><option value="draft">Draft</option><option value="published">Published</option></select></label>
        <button className="news-button" type="submit">Create page</button>
      </form>
    </section>
  );
}
