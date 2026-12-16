import type { Metadata } from "next";
import Image from "next/image";
import { updateProfile } from "@/app/actions/newsroom";
import { requireUser } from "@/lib/auth";
import { createSupabaseServiceClient, isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

export const metadata: Metadata = { title: "Account settings" };
export const dynamic = "force-dynamic";

export default async function SettingsPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; saved?: string }>;
}) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const user = await requireUser();
  const { error, saved } = await searchParams;
  let imageUrl: string | null = null;
  if (user.profileImage) {
    const service = createSupabaseServiceClient();
    const { data, error: imageError } = await service.storage
      .from("newsroom-media")
      .createSignedUrl(user.profileImage, 600);
    if (imageError) throw new Error(`Could not authorize the profile image: ${imageError.message}`);
    imageUrl = data.signedUrl;
  }

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">ACCOUNT / SETTINGS</p>
          <h1>Account settings</h1>
          <p>Manage your name, biography, and profile image.</p>
        </div>
      </div>
      {saved && <p className="notice info">Settings saved.</p>}
      {error && <p className="notice">Settings could not be saved. Check the details and image format.</p>}
      {imageUrl && <Image src={imageUrl} alt="Your profile" width={120} height={120} unoptimized style={{ width: 100, height: 100, borderRadius: "50%", objectFit: "cover" }} />}
      <p className="muted">{user.email} · {user.roles.join(", ") || "Access pending"}</p>
      <form className="simple-form" action={updateProfile} encType="multipart/form-data">
        <label>Full name<input name="name" defaultValue={user.name} minLength={2} maxLength={80} required /></label>
        <label>Short biography (up to 300 characters)<textarea name="profile_bio" defaultValue={user.profileBio} maxLength={300} /></label>
        <label>Profile image (JPG, PNG or WebP, max 5 MB)<input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" /></label>
        <button className="news-button" type="submit">Save settings</button>
      </form>
    </section>
  );
}
