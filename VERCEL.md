# Deploying Campus Buzz on Vercel

Campus Buzz is a PHP/Apache application. Vercel does not provide an official PHP runtime, so this setup uses Vercel's [Beta Container Runtime](https://vercel.com/docs/functions/runtimes/container) to run the root `Dockerfile`.

## Required external services

- MySQL or MariaDB reachable from Vercel
- Cloudflare R2 bucket for private image storage (the app uses the S3-compatible API)

The app must not rely on the container filesystem for sessions or uploaded images. Database-backed sessions and direct browser-to-R2 uploads are enabled with the environment variables below. Direct uploads keep image bytes out of Vercel's 4.5 MB request limit.

## 1. Prepare the database

Create a production database and import `buzz.sql`. If this database already contains Campus Buzz tables, import the updated schema again; its `CREATE TABLE IF NOT EXISTS` statements add the session and pending-upload tables without replacing existing content.

Create a database user restricted to this database. Vercel must be able to connect to the database host over TLS or a trusted network connection.

## 2. Create and configure Cloudflare R2

Create a private R2 bucket and an access key restricted to that bucket with object read, write, and delete permissions. Do not enable public bucket access; image reads are proxied through the app so unpublished story images remain protected.

Configure bucket CORS to allow `PUT` from the production site origin and any Vercel preview origins you use. Allow the `Content-Type` request header. Limit origins to your actual site URLs rather than `*`. See Cloudflare's [R2 CORS guide](https://developers.cloudflare.com/r2/buckets/cors/).

## 3. Deploy

Import the repository into Vercel. The root `Dockerfile` selects the Container Runtime. Set these environment variables in the Vercel project settings for each environment:

| Variable | Value |
| --- | --- |
| `DB_HOST` | Managed database host |
| `DB_PORT` | Database port, usually `3306` |
| `DB_NAME` | Database name |
| `DB_USERNAME` | Database user |
| `DB_PASSWORD` | Database password |
| `SESSION_STORAGE` | `database` |
| `MEDIA_STORAGE` | `r2` |
| `R2_ENDPOINT` | `https://<account-id>.r2.cloudflarestorage.com` |
| `R2_BUCKET` | Private bucket name |
| `R2_ACCESS_KEY_ID` | R2 access key ID |
| `R2_SECRET_ACCESS_KEY` | R2 secret access key |

Set `R2_REGION` to `auto` if your provider requires an explicit region. Never put production credentials in `storage/config.php` or commit them to Git.

Deploy a preview first, configure its exact origin in R2 CORS, and verify login, profile images, draft uploads, publishing, and that unpublished images are inaccessible while signed out. Then configure the production domain/origin and deploy to production.

After the first deployment, visit `/pages/setup` and create the initial administrator account.

## Existing uploads and secrets

Images previously stored in `storage/profile-images` or `storage/featured-images` are not copied automatically. Upload those files to R2 using the corresponding `profile-images/<user-id>/...` or `featured-images/<user-id>/...` key structure and update the database values before switching an existing site.

`storage/config.php` is tracked in this repository. The Docker build excludes it, but check whether it contains real credentials. If it does, remove it from Git history as appropriate and rotate those credentials before deploying.

The Docker build also excludes `temporary-hosting-diagnostic.php`; remove that diagnostic endpoint and rotate its embedded access token if the repository is public.

## Operational notes

- Vercel Container Runtime is currently Beta; check Vercel's current availability and pricing before relying on it for production.
- R2 object access stays private; the PHP endpoints authorize and stream profile and story images.
- The database schema includes `app_sessions` and `pending_media_uploads`; do not remove these tables.
- Set an R2 lifecycle rule to remove abandoned objects under the `pending/` prefix after one day.
- Keep database and R2 credentials in Vercel environment variables. Do not expose R2 credentials in browser code.
