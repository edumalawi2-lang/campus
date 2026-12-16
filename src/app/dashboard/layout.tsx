import type { ReactNode } from "react";
import { SupabaseSetupNotice } from "@/components/supabase-setup-notice";
import { isSupabaseConfigured } from "@/lib/supabase/server";

export default function DashboardLayout({ children }: { children: ReactNode }) {
  if (!isSupabaseConfigured()) return <SupabaseSetupNotice />;
  return children;
}
