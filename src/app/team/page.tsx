import type { Metadata } from "next";
import Image from "next/image";
import {
  createSupabaseServiceClient,
  createSupabaseServerClient,
  isSupabaseConfigured,
} from "@/lib/supabase/server";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";

export const metadata: Metadata = { title: "Our newsroom team" };
export const dynamic = "force-dynamic";

const roleOrder = ["admin", "publisher", "editor", "reporter", "writer"];

export default async function TeamPage() {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;

  const supabase = await createSupabaseServerClient();
  const { data: roleRows, error: roleError } = await supabase
    .from("user_roles")
    .select("user_id, role");
  if (roleError) throw new Error(`Could not load newsroom roles: ${roleError.message}`);
  const memberIds = [...new Set(roleRows.map((row) => row.user_id))];
  if (memberIds.length === 0) {
    return (
      <section className="page-wrap content-section">
        <p className="news-kicker">THE NEWSROOM</p>
        <h1 className="content-title">Meet the team</h1>
        <p className="notice info">The newsroom team will appear here as accounts are approved.</p>
      </section>
    );
  }

  const { data: profiles, error: profileError } = await supabase
    .from("profiles")
    .select("id, name, profile_image, profile_bio")
    .in("id", memberIds)
    .order("name");
  if (profileError) throw new Error(`Could not load newsroom profiles: ${profileError.message}`);

  const service = profiles.some((profile) => profile.profile_image)
    ? createSupabaseServiceClient()
    : null;
  const members = await Promise.all(
    profiles.map(async (profile) => {
      const roles = roleRows
        .filter((row) => row.user_id === profile.id)
        .map((row) => row.role)
        .sort((a, b) => roleOrder.indexOf(a) - roleOrder.indexOf(b));
      let imageUrl: string | null = null;
      if (profile.profile_image) {
        if (!service) throw new Error("Supabase service client is required for private team images.");
        const { data, error } = await service.storage
          .from("newsroom-media")
          .createSignedUrl(profile.profile_image, 600);
        if (error) throw new Error(`Could not authorize a team image: ${error.message}`);
        imageUrl = data.signedUrl;
      }
      return { ...profile, roles, imageUrl };
    }),
  );

  return (
    <section className="page-wrap content-section">
      <p className="news-kicker">THE PEOPLE BEHIND THE STORIES</p>
      <h1 className="content-title">Meet the team</h1>
      <p className="content-intro">A newsroom shaped by curious minds and many points of view.</p>
      <div className="article-list" style={{ marginTop: 32 }}>
        {members.map((member) => (
          <article className="article-card article-card-content" key={member.id}>
            {member.imageUrl ? (
              <Image src={member.imageUrl} alt="" width={300} height={300} unoptimized style={{ width: 90, height: 90, borderRadius: "50%", objectFit: "cover" }} />
            ) : null}
            <h2>{member.name}</h2>
            <p className="article-meta">{member.roles.join(" · ")}</p>
            {member.profile_bio ? <p>{member.profile_bio}</p> : null}
          </article>
        ))}
      </div>
    </section>
  );
}
