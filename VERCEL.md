# Deploy Campus Buzz to Vercel

Campus Buzz is a Next.js App Router application. Authentication, PostgreSQL,
and private image storage use Supabase; Vercel runs the Next.js application.
The former PHP, MySQL and Cloudflare R2 deployment is no longer used.

## 1. Create Supabase project

Create a Supabase project, then open **SQL Editor** and run the contents of each
SQL file in `supabase/migrations/` in filename order (paste the SQL, not the file
path). The initial migration creates the newsroom tables, row-level security
policies, role-review and publishing functions, and a private `newsroom-media`
Storage bucket. Later migrations update the signup trigger to save new members'
optional biographies, add admin-managed homepage hero image settings, and allow
administrators to publish draft stories directly without publisher approval. On
an existing project, run only migrations added since its last migration. Do not
make the bucket public: image URLs are signed by the server, while drafts remain
private.

In **Authentication → URL Configuration**, set the Site URL to your production
Vercel domain. Add the production domain and any preview domains to Redirect
URLs. Set `NEXT_PUBLIC_SITE_URL` to the corresponding origin for each Vercel
environment. Enable email confirmation if you want new members to verify their
email. Update the **Confirm signup** email template to link to
`{{ .RedirectTo }}?token_hash={{ .TokenHash }}&type=signup`; the app verifies
that token and establishes the Supabase session. The first administrator is
provisioned by the one-time setup page and is confirmed automatically.

## 2. Configure local development

Copy `.env.example` to `.env.local` and set:

| Variable | Value |
| --- | --- |
| `NEXT_PUBLIC_SUPABASE_URL` | Supabase project URL |
| `NEXT_PUBLIC_SUPABASE_ANON_KEY` | Supabase publishable/anon key |
| `NEXT_PUBLIC_SITE_URL` | Local or deployed app origin, without a trailing path |
| `SUPABASE_SERVICE_ROLE_KEY` | Supabase service-role key; server-only |

Install dependencies and run the local app:

```sh
npm install
npm run dev
```

Never expose or commit `SUPABASE_SERVICE_ROLE_KEY`. It is only read in
server-side setup and private-image signing code.

## 3. Deploy to Vercel

Import the repository into Vercel using the **Next.js** preset and the project
root. Add all four Supabase and site URL variables to the Vercel project
settings for Preview and Production, then deploy. Vercel installs dependencies
and runs the Next.js build automatically.

After deployment, visit `/setup` once to create the first administrator. This
endpoint closes after the first administrator role is assigned. Sign in, then
review new accounts under **Role requests**. New members can request reporter,
writer, editor or publisher roles during registration.

## Data and image migration from the old PHP app

The old MySQL password hashes cannot be used as Supabase Auth credentials.
Users must register with Supabase Auth and request their newsroom roles again,
or be invited/reset through Supabase Auth. Export and map any existing articles,
categories, custom pages, roles and profile data into the corresponding
Supabase tables before switching production traffic; this repository does not
contain a production database export.

Copy retained profile and featured-image files into the private
`newsroom-media` bucket. Set each `profiles.profile_image` and
`articles.featured_image` value to its object path (for example
`<auth-user-uuid>/<image-name>.jpg`). Preserve draft images as private objects.
Do not delete the original upload files until the new records and images have
been verified in Supabase.

## Operational notes

- The Supabase service-role key bypasses RLS; keep it in Vercel server
  environment variables only.
- The database policies restrict public reads to published stories and pages.
  Drafts, review notes, profile images and newsroom images are not exposed
  through public Storage access.
- The old PHP app's tracked `storage/config.php` may contain credentials. It is
  removed as part of this migration; rotate any credentials that were ever
  committed or deployed.
