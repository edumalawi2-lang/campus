import Link from "next/link";
import { createFirstAdmin } from "@/app/actions/auth";
import { PasswordInput } from "@/components/password-input";
import { isSupabaseConfigured, createSupabaseServiceClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function SetupPage({
  searchParams,
}: {
  searchParams: Promise<{ closed?: string; error?: string }>;
}) {
  const { closed, error } = await searchParams;
  if (!isSupabaseConfigured() || !process.env.SUPABASE_SERVICE_ROLE_KEY) {
    return (
      <section className="page-wrap content-section">
        <h1 className="content-title">Administrator setup</h1>
        <p className="notice">Configure the Supabase URL, anon key and server-only service role key before creating the first administrator.</p>
      </section>
    );
  }

  const service = createSupabaseServiceClient();
  const { data: admins, error: lookupError } = await service
    .from("user_roles")
    .select("user_id")
    .eq("role", "admin")
    .limit(1);
  if (lookupError) throw new Error(`Could not check administrator setup: ${lookupError.message}`);
  const isClosed = closed === "1" || admins.length > 0;

  return (
    <section className="auth-page">
      <div className="auth-layout">
        <aside className="auth-aside">
          <p className="eyebrow">ONE-TIME SETUP</p>
          <h1>Open the<br /><em>newsroom.</em></h1>
          <p>Create the first administrator account. This setup closes as soon as an administrator is assigned.</p>
        </aside>
        <div className="auth-card">
          <p className="eyebrow">CAMPUS BUZZ / ADMIN</p>
          <h2>Initial administrator</h2>
          {isClosed ? (
            <>
              <p className="notice info">Administrator setup is already complete.</p>
              <Link className="button form-submit" href="/login">Go to sign in</Link>
            </>
          ) : (
            <>
              <p className="form-intro">Use a unique email and a strong password. You can add newsroom members after signing in.</p>
              {error && <p className="form-alert">Setup could not be completed. Check the details and try again.</p>}
              <form action={createFirstAdmin}>
                <label htmlFor="name">Full name</label>
                <input id="name" name="name" minLength={2} maxLength={80} required />
                <label htmlFor="email">Email address</label>
                <input id="email" name="email" type="email" required />
                <label htmlFor="password">Password <span className="label-hint">At least 12 characters</span></label>
                <PasswordInput id="password" name="password" minLength={12} required />
                <button className="button form-submit" type="submit">Create administrator <span>↗</span></button>
              </form>
            </>
          )}
        </div>
      </div>
    </section>
  );
}
