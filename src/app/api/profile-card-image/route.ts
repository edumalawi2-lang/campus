import { NextResponse, type NextRequest } from "next/server";
import { getCurrentUser } from "@/lib/auth";
import {
  createSupabaseServerClient,
  createSupabaseServiceClient,
} from "@/lib/supabase/server";

export async function GET(request: NextRequest) {
  const user = await getCurrentUser();
  if (!user) {
    return NextResponse.json({ error: "Sign in required." }, { status: 401 });
  }
  const requestedUserId = request.nextUrl.searchParams.get("userId");

  if (requestedUserId && !user.roles.includes("admin")) {
    return NextResponse.json({ error: "Admin access required." }, { status: 403 });
  }

  let profileImage = user.profileImage;
  if (requestedUserId) {
    const supabase = await createSupabaseServerClient();
    const { data: profile, error: profileError } = await supabase
      .from("profiles")
      .select("profile_image")
      .eq("id", requestedUserId)
      .maybeSingle();
    if (profileError) {
      return NextResponse.json(
        { error: `Could not load profile image: ${profileError.message}` },
        { status: 500 },
      );
    }
    profileImage = profile?.profile_image ?? null;
  }

  if (!profileImage) {
    return NextResponse.json({ error: "Profile image not found." }, { status: 404 });
  }

  const service = createSupabaseServiceClient();
  const { data, error } = await service.storage
    .from("newsroom-media")
    .download(profileImage);
  if (error) {
    return NextResponse.json(
      { error: `Could not load profile image: ${error.message}` },
      { status: 500 },
    );
  }

  return new NextResponse(data, {
    headers: {
      "Cache-Control": "private, max-age=60",
      "Content-Type": data.type || "image/jpeg",
    },
  });
}
