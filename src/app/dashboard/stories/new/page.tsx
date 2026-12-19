import Link from "next/link";
import { redirect } from "next/navigation";
import { saveArticle } from "@/app/actions/newsroom";
import { getCurrentUser, hasAnyRole } from "@/lib/auth";
import { createSupabaseServerClient } from "@/lib/supabase/server";
import { AiArticleAssistant } from "@/components/ai-article-assistant";

export const dynamic = "force-dynamic";

export default async function NewStoryPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!hasAnyRole(user, ["admin", "reporter", "writer", "editor"])) {
    redirect("/dashboard?error=access");
  }
  const isAdmin = user.roles.includes("admin");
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
          <p>
            {isAdmin
              ? "Add a featured image, save the draft, then publish it directly when it is ready."
              : "Save a private draft and add a featured image before submitting it for publisher review."}
          </p>
        </div>
        <Link className="dashboard-outline-action" href="/dashboard/stories">Back to story desk</Link>
      </div>
      <AiArticleAssistant />
      <form className="simple-form" action={saveArticle} encType="multipart/form-data">
        <label>Headline<input name="title" minLength={5} maxLength={180} required /></label>
        <label>Summary<textarea name="excerpt" minLength={10} maxLength={500} required /></label>
        <label>Story section
          <select name="category_id" required defaultValue="">
            <option value="" disabled>Select a section</option>
            {categories.map((category) => <option value={category.id} key={category.id}>{category.name}</option>)}
          </select>
        </label>
        <label>Story text<textarea id="story-body" name="body" minLength={30} maxLength={50000} required /></label>
        <fieldset className="placement-fields">
          <legend>Homepage and news placement</legend>
          <label><input type="checkbox" name="is_flash" /> Flash news</label>
          <label><input type="checkbox" name="is_top" /> Top news</label>
          <label><input type="checkbox" name="is_breaking" /> Breaking news</label>
          <label><input type="checkbox" name="is_trending" /> Trending news</label>
        </fieldset>
        <label>Featured image (JPG, PNG or WebP, max 5 MB)<input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" /></label>
        <button className="news-button" type="submit">Save draft</button>
      </form>
    </section>
  );
}
