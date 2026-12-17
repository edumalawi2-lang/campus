# Campus Buzz

Campus Buzz is a Next.js newsroom for Mzuzu University, backed by Supabase
Auth, Postgres and private Storage.

## Local setup

1. Create a Supabase project and run the contents of the SQL migrations in
   `supabase/migrations/` in filename order. On an existing project, run only
   migrations added since its last migration. This includes the admin-managed
   homepage hero image setting and direct publishing for administrators.
2. Copy `.env.example` to `.env.local` and add the project URL, anon key and
   server-only service-role key.
3. Run `npm install` and `npm run dev`.
4. Visit `/setup` once to create the first administrator.

See [VERCEL.md](./VERCEL.md) for deployment and migration guidance from the
previous legacy application.

## Commands

- `npm run dev` — local development server
- `npm run build` — production build
- `npm run lint` — ESLint
- `npm run typecheck` — TypeScript check
