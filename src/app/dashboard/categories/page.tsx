import { saveCategory } from "@/app/actions/newsroom";
import { requireRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function CategoriesPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; saved?: string }>;
}) {
  await requireRole(["admin"]);
  const { error, saved } = await searchParams;
  const supabase = await createSupabaseServerClient();
  const { data: categories, error: loadError } = await supabase
    .from("news_categories")
    .select("id, slug, name, description")
    .order("name");
  if (loadError) throw new Error(`Could not load categories: ${loadError.message}`);

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">ADMINISTRATION / CONTENT</p>
          <h1>News categories</h1>
          <p>Organize stories into clear sections for your readers.</p>
        </div>
      </div>
      {saved && <p className="notice info">Category created.</p>}
      {error && <p className="notice">Category could not be created. Check its name and try another unique value.</p>}
      <ul className="plain-list">
        {categories.map((category) => (
          <li className="dashboard-category-row" key={category.id}>
            <span className="dashboard-category-mark" aria-hidden="true">#</span>
            <span><strong>{category.name}</strong><p>{category.description}</p></span>
            <small className="muted">/{category.slug}</small>
          </li>
        ))}
      </ul>
      <h2 className="dashboard-subheading">Add a category</h2>
      <form className="simple-form" action={saveCategory}>
        <label>Name<input name="name" minLength={2} maxLength={100} required /></label>
        <label>Description<textarea name="description" maxLength={500} /></label>
        <button className="news-button" type="submit">Add category</button>
      </form>
    </section>
  );
}
