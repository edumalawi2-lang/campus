import Image from "next/image";
import { updateProfile } from "@/app/actions/newsroom";
import { requireUser } from "@/lib/auth";
import { createSupabaseServiceClient, isSupabaseConfigured } from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

export const dynamic = "force-dynamic";

export default async function ProfilePage({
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
          <p className="eyebrow">ACCOUNT / PROFILE</p>
          <h1>Your profile</h1>
          <p>Keep your newsroom profile and contact details up to date.</p>
        </div>
      </div>
      {saved && <p className="notice info">Profile updated.</p>}
      {error && <p className="notice">Profile could not be updated. Check the details and image format.</p>}
      {imageUrl && <Image src={imageUrl} alt="Your profile" width={120} height={120} unoptimized style={{ width: 100, height: 100, borderRadius: "50%", objectFit: "cover" }} />}
      <p className="muted">{user.email} · {user.roles.join(", ") || "Access pending"}</p>
      <form className="simple-form" action={updateProfile} encType="multipart/form-data">
        <label>Full name<input name="name" defaultValue={user.name} minLength={2} maxLength={80} required /></label>
        <label>Short biography<textarea name="profile_bio" defaultValue={user.profileBio} maxLength={300} /></label>
        <label>Profile image (JPG, PNG or WebP, max 5 MB)<input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" /></label>
        <button className="news-button" type="submit">Save profile</button>
      </form>
    </section>
  );
}
