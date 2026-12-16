import Link from "next/link";
import { signIn } from "@/app/actions/auth";
import { PasswordInput } from "@/components/password-input";
import { isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

const errors: Record<string, string> = {
  credentials: "The email or password was not recognized.",
  required: "Enter your email and password.",
  signout: "We could not end your session. Please try again.",
  confirmation: "That confirmation link is invalid or has expired. Request a new one and try again.",
};

export default async function LoginPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; setup?: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const { error, setup } = await searchParams;
  return (
    <section className="auth-page">
      <div className="auth-layout">
        <aside className="auth-aside">
          <p className="eyebrow">WELCOME BACK</p>
          <h1>Your newsroom<br /><em>starts here.</em></h1>
          <p>Sign in to work on stories, share your perspective and collaborate with the Campus Buzz team.</p>
        </aside>
        <div className="auth-card">
          <p className="eyebrow">CAMPUS BUZZ / SIGN IN</p>
          <h2>Welcome back</h2>
          <p className="form-intro">Use your newsroom account to continue.</p>
          {setup === "complete" && <p className="notice info">Your administrator account is ready. Sign in to continue.</p>}
          {error && <p className="form-alert">{errors[error] ?? "Sign in could not be completed."}</p>}
          <form action={signIn}>
            <label htmlFor="email">Email address</label>
            <input id="email" name="email" type="email" autoComplete="email" required />
            <label htmlFor="password">Password</label>
            <PasswordInput id="password" name="password" autoComplete="current-password" required />
            <button className="button form-submit" type="submit">Sign in <span>↗</span></button>
          </form>
          <p className="form-switch">New to the newsroom? <Link href="/register">Create an account</Link></p>
        </div>
      </div>
    </section>
  );
}
