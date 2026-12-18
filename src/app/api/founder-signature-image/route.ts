import { NextResponse } from "next/server";
import { getCurrentUser } from "@/lib/auth";
import { createSupabaseServerClient, createSupabaseServiceClient } from "@/lib/supabase/server";

export async function GET() {
  const user = await getCurrentUser();
  if (!user) {
    return NextResponse.json({ error: "Sign in required." }, { status: 401 });
  }

  const supabase = await createSupabaseServerClient();
  const { data: settings, error: settingsError } = await supabase
    .from("site_settings")
    .select("founder_signature")
    .eq("setting_key", "homepage")
    .maybeSingle();
  if (settingsError) {
    return NextResponse.json(
      { error: `Could not load founder signature: ${settingsError.message}` },
      { status: 500 },
    );
  }
  if (!settings?.founder_signature) {
    return NextResponse.json({ error: "Founder signature not found." }, { status: 404 });
  }

  const service = createSupabaseServiceClient();
  const { data, error } = await service.storage
    .from("newsroom-media")
    .download(settings.founder_signature);
  if (error) {
    return NextResponse.json(
      { error: `Could not load founder signature: ${error.message}` },
      { status: 500 },
    );
  }

  return new NextResponse(data, {
    headers: {
      "Cache-Control": "private, max-age=60",
      "Content-Type": data.type || "image/png",
    },
  });
}
