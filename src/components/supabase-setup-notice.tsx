export function SupabaseSetupNotice() {
  return (
    <section className="page-wrap content-section">
      <p className="news-kicker">SETUP REQUIRED</p>
      <h1 className="content-title">Connect Campus Buzz to Supabase</h1>
      <p className="content-intro">
        Add the Supabase project URL and anon key to your environment, then apply
        the migration in <code>supabase/migrations</code>.
      </p>
    </section>
  );
}
