import Image from "next/image";
import { updateFounderSignature, updateHomepageHeroImage } from "@/app/actions/site";
import { requireRole } from "@/lib/auth";
import { getArticleImageUrl } from "@/lib/content";
import { createSupabaseServerClient } from "@/lib/supabase/server";

export const dynamic = "force-dynamic";

export default async function SiteSettingsPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; saved?: string; signature_saved?: string }>;
}) {
  await requireRole(["admin"]);
  const { error, saved, signature_saved } = await searchParams;
  const supabase = await createSupabaseServerClient();
  const { data: settings, error: loadError } = await supabase
    .from("site_settings")
    .select("hero_image, founder_signature")
    .eq("setting_key", "homepage")
    .single();
  if (loadError) throw new Error(`Could not load homepage appearance settings: ${loadError.message}`);

  const imageUrl = await getArticleImageUrl(settings.hero_image);
  const signatureUrl = await getArticleImageUrl(settings.founder_signature);
  const errorMessage =
    error === "image"
      ? "Choose a valid JPEG, PNG, or WebP image smaller than 5 MB."
      : error === "upload"
        ? "The image could not be uploaded. Please try again."
        : error === "save"
          ? "The image uploaded, but the homepage setting could not be saved."
          : error === "signature-image"
            ? "Choose a valid JPEG, PNG, or WebP signature smaller than 5 MB."
            : error === "signature-upload"
              ? "The founder signature could not be uploaded. Please try again."
              : error === "signature-save"
                ? "The signature uploaded, but the site setting could not be saved."
                : null;

  return (
    <section className="page-wrap content-section">
      <div className="dashboard-heading">
        <div>
          <p className="eyebrow">ADMINISTRATION / SITE</p>
          <h1>Site appearance</h1>
          <p>Manage the image shown in the homepage hero.</p>
        </div>
      </div>
      {saved && <p className="notice info">Homepage image updated.</p>}
      {signature_saved && <p className="notice info">Founder signature updated.</p>}
      {errorMessage && <p className="notice">{errorMessage}</p>}

      <div className="profile-image-card">
        <h2 className="dashboard-subheading">Homepage hero image</h2>
        {imageUrl ? (
          <div className="homepage-hero-preview">
            <Image
              src={imageUrl}
              alt="Current homepage hero"
              width={960}
              height={720}
              unoptimized
            />
          </div>
        ) : (
          <p className="muted">No image uploaded. The original Campus Buzz artwork is currently shown.</p>
        )}
        <form className="simple-form" action={updateHomepageHeroImage}>
          <label>
            Upload or replace image
            <input
              type="file"
              name="hero_image"
              accept="image/jpeg,image/png,image/webp"
              required
            />
          </label>
          <p className="profile-image-help">JPEG, PNG, or WebP; maximum file size 5 MB.</p>
          <button className="news-button" type="submit">Save homepage image</button>
        </form>
      </div>

      <div className="profile-image-card founder-signature-card">
        <h2 className="dashboard-subheading">Founder signature</h2>
        <p className="profile-image-help">
          Upload a transparent PNG of the founder&apos;s signature. It will appear on every downloaded profile card.
        </p>
        {signatureUrl ? (
          <div className="founder-signature-preview">
            <Image
              src={signatureUrl}
              alt="Current founder signature"
              width={420}
              height={180}
              unoptimized
            />
          </div>
        ) : (
          <p className="muted">No founder signature uploaded.</p>
        )}
        <form className="simple-form" action={updateFounderSignature}>
          <label>
            Upload or replace signature
            <input
              type="file"
              name="founder_signature"
              accept="image/png,image/jpeg,image/webp"
              required
            />
          </label>
          <p className="profile-image-help">PNG is recommended for transparency; maximum file size 5 MB.</p>
          <button className="news-button" type="submit">Save founder signature</button>
        </form>
      </div>
    </section>
  );
}
