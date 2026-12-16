import Link from "next/link";
import { signUp } from "@/app/actions/auth";
import { PasswordInput } from "@/components/password-input";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

export default async function RegisterPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; registered?: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const { error, registered } = await searchParams;
  return (
    <section className="auth-page">
      <div className="auth-layout register-layout">
        <aside className="auth-aside">
          <p className="eyebrow">MAKE YOURSELF HEARD</p>
          <h1>Bring your<br /><em>point of view.</em></h1>
          <p>Request a newsroom role and help tell the stories of Mzuzu University.</p>
        </aside>
        <div className="auth-card">
          <p className="eyebrow">CAMPUS BUZZ / JOIN</p>
          <h2>Create your account</h2>
          <p className="form-intro">Role requests are reviewed by the newsroom administrator.</p>
          {registered && (
            <p className="notice info">
              Your account was created. Check your email to confirm it; newsroom role requests remain pending until approved.
            </p>
          )}
          {error && (
            <p className="form-alert">
              {error === "roles"
                ? "Choose at least one valid newsroom role."
                : error === "setup"
                  ? "Email confirmation requires NEXT_PUBLIC_SITE_URL to be configured."
                  : "Check the form details and try again."}
            </p>
          )}
          <form action={signUp}>
            <label htmlFor="name">Full name</label>
            <input id="name" name="name" autoComplete="name" minLength={2} maxLength={80} required />
            <label htmlFor="profile_bio">
              Short biography <span className="label-hint">Optional · up to 300 characters</span>
            </label>
            <textarea
              id="profile_bio"
              name="profile_bio"
              rows={3}
              maxLength={300}
              placeholder="Share a little about yourself."
            />
            <label htmlFor="email">Email address</label>
            <input id="email" name="email" type="email" autoComplete="email" required />
            <label htmlFor="password">Password <span className="label-hint">At least 12 characters</span></label>
            <PasswordInput id="password" name="password" minLength={12} autoComplete="new-password" required />
            <fieldset className="role-choice-group">
              <legend>Request one or more roles</legend>
              {[
                ["reporter", "Reporter"],
                ["writer", "Writer"],
                ["editor", "Editor"],
                ["publisher", "Publisher"],
              ].map(([value, label]) => (
                <label className="role-choice" key={value}>
                  <input type="checkbox" name="roles" value={value} />
                  <span>{label}</span>
                </label>
              ))}
            </fieldset>
            <button className="button form-submit" type="submit">Create account <span>↗</span></button>
          </form>
          <p className="form-switch">Already registered? <Link href="/login">Sign in</Link></p>
        </div>
      </div>
    </section>
  );
}
