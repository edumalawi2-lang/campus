"use client";

import Image from "next/image";
import { useState } from "react";

type ProfileCardDownloadProps = {
  name: string;
  roles: string[];
  bio: string;
  imageUrl: string | null;
  hasProfileImage: boolean;
  signatureUrl: string | null;
  hasFounderSignature: boolean;
};

function loadImage(src: string) {
  return new Promise<HTMLImageElement>((resolve, reject) => {
    const image = new window.Image();
    image.onload = () => resolve(image);
    image.onerror = () => reject(new Error(`Could not load image: ${src}`));
    image.src = src;
  });
}

function roundedRect(
  context: CanvasRenderingContext2D,
  x: number,
  y: number,
  width: number,
  height: number,
  radius: number,
) {
  context.beginPath();
  context.roundRect(x, y, width, height, radius);
  context.closePath();
}

function wrapText(
  context: CanvasRenderingContext2D,
  text: string,
  x: number,
  y: number,
  maxWidth: number,
  lineHeight: number,
  maxLines: number,
) {
  const words = text.split(/\s+/);
  const lines: string[] = [];
  let line = "";

  for (const word of words) {
    const testLine = line ? `${line} ${word}` : word;
    if (context.measureText(testLine).width > maxWidth && line) {
      lines.push(line);
      line = word;
      if (lines.length === maxLines) break;
    } else {
      line = testLine;
    }
  }
  if (line && lines.length < maxLines) lines.push(line);

  lines.forEach((entry, index) => {
    context.fillText(entry, x, y + index * lineHeight);
  });
}

function drawClippedImage(
  context: CanvasRenderingContext2D,
  image: HTMLImageElement,
  x: number,
  y: number,
  size: number,
) {
  context.save();
  context.beginPath();
  context.arc(x + size / 2, y + size / 2, size / 2, 0, Math.PI * 2);
  context.clip();

  const scale = Math.max(size / image.width, size / image.height);
  const width = image.width * scale;
  const height = image.height * scale;
  context.drawImage(
    image,
    x + (size - width) / 2,
    y + (size - height) / 2,
    width,
    height,
  );
  context.restore();
}

function drawContainedImage(
  context: CanvasRenderingContext2D,
  image: HTMLImageElement,
  x: number,
  y: number,
  width: number,
  height: number,
  padding = 0,
) {
  const availableWidth = width - padding * 2;
  const availableHeight = height - padding * 2;
  const scale = Math.min(availableWidth / image.width, availableHeight / image.height);
  const imageWidth = image.width * scale;
  const imageHeight = image.height * scale;
  context.drawImage(
    image,
    x + (width - imageWidth) / 2,
    y + (height - imageHeight) / 2,
    imageWidth,
    imageHeight,
  );
}

function slugify(value: string) {
  return value
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "");
}

type ProfileCardImageProps = {
  name: string;
  roles: string[];
  bio: string;
  profileImageUrl: string | null;
  signatureImageUrl: string | null;
};

export async function createProfileCardJpg({
  name,
  roles,
  bio,
  profileImageUrl,
  signatureImageUrl,
}: ProfileCardImageProps) {
  const [campusLogo, universityLogo] = await Promise.all([
    loadImage("/assets/images/campus-buzz%20logo.jpg"),
    loadImage("/assets/images/mzuni-logo.png"),
  ]);

  let profileImage: HTMLImageElement | null = null;
  if (profileImageUrl) {
    const response = await fetch(profileImageUrl, { cache: "no-store" });
    if (!response.ok) throw new Error("Could not load the profile image.");
    const blob = await response.blob();
    const objectUrl = URL.createObjectURL(blob);
    try {
      profileImage = await loadImage(objectUrl);
    } finally {
      URL.revokeObjectURL(objectUrl);
    }
  }

  let founderSignature: HTMLImageElement | null = null;
  if (signatureImageUrl) {
    const response = await fetch(signatureImageUrl, { cache: "no-store" });
    if (!response.ok) throw new Error("Could not load the founder signature.");
    const blob = await response.blob();
    const objectUrl = URL.createObjectURL(blob);
    try {
      founderSignature = await loadImage(objectUrl);
    } finally {
      URL.revokeObjectURL(objectUrl);
    }
  }

  const canvas = document.createElement("canvas");
  canvas.width = 2400;
  canvas.height = 3000;
  const context = canvas.getContext("2d");
  if (!context) throw new Error("Your browser cannot create the JPG.");

  context.scale(2, 2);
  const gradient = context.createLinearGradient(0, 0, 1200, 1500);
  gradient.addColorStop(0, "#101a28");
  gradient.addColorStop(0.68, "#263c55");
  gradient.addColorStop(1, "#922332");
  context.fillStyle = gradient;
  context.fillRect(0, 0, 1200, 1500);

  context.strokeStyle = "rgba(255,255,255,.16)";
  context.lineWidth = 2;
  context.beginPath();
  context.arc(1020, 205, 250, 0, Math.PI * 2);
  context.stroke();
  context.beginPath();
  context.arc(1020, 205, 185, 0, Math.PI * 2);
  context.stroke();

  context.fillStyle = "#e6b447";
  context.font = "800 22px Arial";
  context.fillText("MZUNI CAMPUS BUZZ MEDIA", 70, 82);
  context.fillStyle = "#ffffff";
  context.font = "700 18px Arial";
  context.fillText("MZUZU UNIVERSITY", 70, 116);

  context.fillStyle = "#ffffff";
  roundedRect(context, 905, 48, 202, 96, 16);
  context.fill();
  context.fillStyle = "#d7dde3";
  context.fillRect(1006, 65, 2, 62);
  drawContainedImage(context, campusLogo, 918, 60, 78, 72, 4);
  drawContainedImage(context, universityLogo, 1022, 60, 72, 72, 5);

  context.save();
  context.beginPath();
  context.arc(600, 440, 178, 0, Math.PI * 2);
  context.fillStyle = "#ffffff";
  context.fill();
  context.clip();
  if (profileImage) {
    drawClippedImage(context, profileImage, 432, 272, 336);
  } else {
    context.fillStyle = "#142031";
    context.fillRect(422, 262, 356, 356);
    context.fillStyle = "#e6b447";
    context.font = "800 112px Arial";
    context.textAlign = "center";
    context.fillText(
      name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join("").toUpperCase(),
      600,
      484,
    );
    context.textAlign = "left";
  }
  context.restore();

  context.fillStyle = "#ffffff";
  context.font = "800 58px Arial";
  context.textAlign = "center";
  context.fillText(name, 600, 730, 1020);
  context.textAlign = "left";

  context.fillStyle = "#e6b447";
  context.font = "700 24px Arial";
  context.textAlign = "center";
  context.fillText(roles.join(" · ").toUpperCase() || "CAMPUS BUZZ MEMBER", 600, 790, 980);
  context.textAlign = "left";

  context.fillStyle = "#ffffff";
  context.font = "400 30px Arial";
  wrapText(context, bio || "Campus Buzz newsroom member.", 130, 900, 940, 46, 6);

  context.fillStyle = "#ffffff";
  roundedRect(context, 475, 1045, 250, 58, 29);
  context.fill();
  context.fillStyle = "#142031";
  context.font = "800 22px Arial";
  context.textAlign = "center";
  context.fillText("✓  VERIFIED", 600, 1085);
  context.textAlign = "left";

  if (founderSignature) {
    context.fillStyle = "#e6b447";
    context.font = "700 18px Arial";
    context.fillText("FOUNDER", 820, 1245);
    drawContainedImage(context, founderSignature, 820, 1260, 300, 92, 5);
  }

  context.fillStyle = "rgba(255,255,255,.12)";
  context.fillRect(70, 1320, 1060, 2);
  context.fillStyle = "#ffffff";
  context.font = "700 20px Arial";
  context.fillText("THE CAMPUS, IN FOCUS", 70, 1375);
  context.fillStyle = "#e6b447";
  context.font = "800 24px Arial";
  context.fillText("CAMPUS BUZZ", 70, 1430);

  return new Promise<Blob>((resolve, reject) => {
    canvas.toBlob(
      (result) => result ? resolve(result) : reject(new Error("JPG export failed.")),
      "image/jpeg",
      0.95,
    );
  });
}

export function ProfileCardDownload({
  name,
  roles,
  bio,
  imageUrl,
  hasProfileImage,
  signatureUrl,
  hasFounderSignature,
}: ProfileCardDownloadProps) {
  const [status, setStatus] = useState("");
  const initials = name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase();

  async function downloadCard() {
    setStatus("Preparing your high-quality JPG...");
    try {
      const blob = await createProfileCardJpg({
        name,
        roles,
        bio,
        profileImageUrl: hasProfileImage ? "/api/profile-card-image" : null,
        signatureImageUrl: hasFounderSignature ? "/api/founder-signature-image" : null,
      });
      const downloadUrl = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = downloadUrl;
      link.download = `${slugify(name) || "campus-buzz"}-profile-card.jpg`;
      link.click();
      URL.revokeObjectURL(downloadUrl);
      setStatus("Your high-quality JPG has been downloaded.");
    } catch (error) {
      setStatus(error instanceof Error ? error.message : "Could not create your JPG.");
    }
  }

  return (
    <section className="profile-card-download">
      <div className="profile-card-preview">
        <div className="profile-card-preview-cover">
          <span>MZUNI CAMPUS BUZZ MEDIA</span>
          <span className="profile-card-preview-logos" aria-hidden="true">
            <Image
              src="/assets/images/campus-buzz%20logo.jpg"
              alt=""
              width={42}
              height={42}
            />
            <Image
              src="/assets/images/mzuni-logo.png"
              alt=""
              width={42}
              height={42}
            />
          </span>
        </div>
        <div className="profile-card-preview-body">
          {imageUrl ? (
            <Image
              className="profile-card-preview-photo"
              src={imageUrl}
              alt=""
              width={92}
              height={92}
              unoptimized
            />
          ) : (
            <span className="profile-card-preview-initials" aria-hidden="true">{initials}</span>
          )}
          <strong>{name}</strong>
          <span className="profile-card-verified">
            <b aria-hidden="true">✓</b> VERIFIED · {roles.join(" · ") || "Campus Buzz member"}
          </span>
          <p>{bio || "Campus Buzz newsroom member."}</p>
          {signatureUrl && (
            <div className="profile-card-preview-signature">
              <span>FOUNDER</span>
              <Image
                src={signatureUrl}
                alt="Founder signature"
                width={160}
                height={64}
                unoptimized
              />
            </div>
          )}
        </div>
      </div>
      <button className="news-button" type="button" onClick={downloadCard}>
        Download high-quality JPG <span aria-hidden="true">↓</span>
      </button>
      {status && <p className="profile-card-status" role="status">{status}</p>}
    </section>
  );
}
