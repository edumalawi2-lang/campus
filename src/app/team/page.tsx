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
      <div className={members.length === 1 ? "team-grid team-grid-single" : "team-grid"}>
        {members.map((member) => {
          const initials = member.name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0])
            .join("")
            .toUpperCase();

          return (
            <article className="team-card" key={member.id}>
              <div className="team-card-cover">
                <span>MZUNI CAMPUS BUZZ MEDIA</span>
                <span className="team-card-logo-row" aria-hidden="true">
                  <Image
                    src="/assets/images/campus-buzz%20logo.jpg"
                    alt=""
                    width={44}
                    height={44}
                  />
                  <Image
                    src="/assets/images/mzuni-logo.png"
                    alt=""
                    width={44}
                    height={44}
                  />
                </span>
              </div>
              <div className="team-card-body">
                {member.imageUrl ? (
                  <Image
                    className="team-member-avatar team-member-photo"
                    src={member.imageUrl}
                    alt={`${member.name} profile photo`}
                    width={116}
                    height={116}
                    unoptimized
                  />
                ) : (
                  <div className="team-member-avatar" aria-hidden="true">{initials}</div>
                )}
                <span className="team-position">{member.roles.join(" · ")}</span>
                <span className="team-verified"><b aria-hidden="true">✓</b> VERIFIED</span>
                <h2>{member.name}</h2>
                {member.profile_bio ? <p className="team-card-bio">{member.profile_bio}</p> : null}
              </div>
            </article>
          );
        })}
      </div>
    </section>
  );
}
