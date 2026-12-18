"use client";

import JSZip from "jszip";
import { useState } from "react";
import { createProfileCardJpg } from "@/components/profile-card-download";

type MemberCard = {
  id: string;
  name: string;
  profile_bio: string;
  profile_image: string | null;
  roles: string[];
};

function slugify(value: string) {
  return value
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "");
}

function triggerDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  link.click();
  URL.revokeObjectURL(url);
}

export function AdminProfileCardDownload({
  members,
  hasFounderSignature,
}: {
  members: MemberCard[];
  hasFounderSignature: boolean;
}) {
  const [status, setStatus] = useState("");

  async function downloadAll() {
    setStatus(`Preparing ${members.length} verified profile cards...`);
    try {
      const zip = new JSZip();
      for (const member of members) {
        const blob = await createProfileCardJpg({
          name: member.name,
          roles: member.roles,
          bio: member.profile_bio,
          profileImageUrl: member.profile_image
            ? `/api/profile-card-image?userId=${encodeURIComponent(member.id)}`
            : null,
          signatureImageUrl: hasFounderSignature
            ? "/api/founder-signature-image"
            : null,
        });
        zip.file(`${slugify(member.name) || "member"}-${member.id.slice(0, 8)}.jpg`, blob);
      }

      const archive = await zip.generateAsync({
        type: "blob",
        compression: "DEFLATE",
        compressionOptions: { level: 6 },
      });
      triggerDownload(archive, "campus-buzz-verified-profile-cards.zip");
      setStatus(`Downloaded ${members.length} verified profile cards.`);
    } catch (error) {
      setStatus(error instanceof Error ? error.message : "Could not create the card archive.");
    }
  }

  return (
    <div className="admin-card-download">
      <button
        className="news-button"
        disabled={members.length === 0}
        onClick={downloadAll}
        type="button"
      >
        Download all verified cards <span aria-hidden="true">↓</span>
      </button>
      {status && <p role="status">{status}</p>}
    </div>
  );
}
