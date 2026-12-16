import Link from "next/link";
import { redirect } from "next/navigation";
import { saveArticle } from "@/app/actions/newsroom";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function NewStoryPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!hasAnyRole(user, ["admin", "reporter", "writer", "editor"])) {
    redirect("/dashboard?error=access");
  }
  const supabase = await createSupabaseServerClient();
  const { data: categories, error } = await supabase
    .from("news_categories")
    .select("id, name")
    .order("name");
  if (error) throw new Error(`Could not load story categories: ${error.message}`);

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">STORY DESK / NEW DRAFT</p>
          <h1>Start a story</h1>
          <p>Save a private draft, then submit it for publisher review when it is ready.</p>
        </div>
        <Link className="dashboard-outline-action" href="/dashboard/stories">Back to story desk</Link>
      </div>
      <form className="simple-form" action={saveArticle} encType="multipart/form-data">
        <label>Headline<input name="title" minLength={5} maxLength={180} required /></label>
        <label>Summary<textarea name="excerpt" minLength={10} maxLength={500} required /></label>
        <label>Story section
          <select name="category_id" required defaultValue="">
            <option value="" disabled>Select a section</option>
            {categories.map((category) => <option value={category.id} key={category.id}>{category.name}</option>)}
          </select>
        </label>
        <label>Story text<textarea name="body" minLength={30} maxLength={50000} required /></label>
        <label>Featured image (JPG, PNG or WebP, max 5 MB)<input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" /></label>
        <button className="news-button" type="submit">Save draft</button>
      </form>
    </section>
  );
}
