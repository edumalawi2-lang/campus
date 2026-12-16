import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "standalone",
  experimental: {
    serverActions: {
      bodySizeLimit: "6mb",
    },
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
  async redirects() {
    return [
      { source: "/pages/index", destination: "/", permanent: true },
      { source: "/pages/news", destination: "/news", permanent: true },
      { source: "/pages/login", destination: "/login", permanent: true },
      { source: "/pages/register", destination: "/register", permanent: true },
      { source: "/pages/about", destination: "/about", permanent: true },
      { source: "/pages/team", destination: "/team", permanent: true },
      { source: "/pages/contact", destination: "/contact", permanent: true },
      { source: "/pages/dashboard", destination: "/dashboard", permanent: true },
      { source: "/pages/profile", destination: "/profile", permanent: true },
      { source: "/pages/story-desk", destination: "/dashboard/stories", permanent: true },
      { source: "/admin/dashboard", destination: "/dashboard", permanent: true },
    ];
  },
};

export default nextConfig;
