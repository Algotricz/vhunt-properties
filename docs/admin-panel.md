# Admin panel (/admin)

The site uses **Sveltia CMS**, a free, Git-based admin, with an email + password sign-in. There is no database: every save becomes a commit in `Algotricz/vhunt-properties`, and Vercel / Cloudflare rebuilds the site in about a minute.

Open it at **https://<your-domain>/admin**.

## What the admin can edit

| Section | What it controls |
| --- | --- |
| Properties | Add / edit / delete, **upload photos** (drag or arrows to reorder, first = cover), prices, sizes, landmarks, video, brochure, map, homepage, draft |
| Locations | Location pages, area photo, Google title and description |
| Site settings | Phone, WhatsApp, email, address, socials, **homepage hero photo**, about photo |

Photos are converted to **WebP and resized to a maximum of 2000 px in the browser** before upload. A 6 MB phone photo becomes about 300 KB, so the site stays fast. Every photo needs a short description (it helps Google and screen readers).

**Blog articles** (Buyer guide) are still Markdown files in `src/content/blog/`. A developer edits them and they go live on the next deploy.

## One-time setup (Cloudflare, free)

### Easiest: let GitHub Actions do it

`.github/workflows/cloudflare.yml` creates the D1 database, the R2 bucket and the Pages project, copies the content in, sets the admin secrets, and deploys. It runs on every push to `main`, and you can start it by hand from the Actions tab. You only add four repository secrets (GitHub → Settings → Secrets and variables → Actions):

| Secret | Value |
| --- | --- |
| `CLOUDFLARE_API_TOKEN` | Cloudflare → My Profile → API Tokens → Create Token → Custom token with Account permissions **D1: Edit**, **Workers R2 Storage: Edit**, **Cloudflare Pages: Edit** |
| `CLOUDFLARE_ACCOUNT_ID` | Shown on the Cloudflare account home page (or in the dashboard URL) |
| `ADMIN_PASSWORD` | The password staff use at `/admin` |
| `SESSION_SECRET` | Any random text, at least 16 characters |

If the R2 step fails, open **R2 Object Storage** in the Cloudflare dashboard once and turn it on. It may ask for a card, but the free tier costs nothing. Then re-run the workflow. The site appears at `https://vhunt-properties.pages.dev`. Add your domain under the Pages project → Custom domains. Lead and tracking variables (`RESEND_API_KEY` and others from `.env.example`) go in the Pages project → Settings → Variables and secrets.

### Manual setup

You need a Cloudflare account and Node 18.20+. Run these from the repo folder.

## Signing in (email + password)

Admins sign in at `/admin` → **Sign in with email & password**. A small popup asks for the email and password; GitHub accounts are not needed.

How it works: `/api/cms-auth` (`server/cms-auth-core.js`) checks the email and password, then hands the admin panel a GitHub token that is stored only in the hosting environment. The password is **never stored**. Only a salted PBKDF2 hash is kept, in an environment variable.

### One-time setup (developer)
1. **Create the GitHub token.** Go to GitHub → Settings → Developer settings → Fine-grained tokens → *Generate new token*. Use these settings:
   - Resource owner: **Algotricz**. Repository access: **Only select repositories** → `vhunt-properties`.
   - Permissions: **Contents → Read and write** (Metadata read-only is added automatically).
   - Expiry: up to 1 year. Set a reminder to rotate it.
2. **Add environment variables** in Vercel (Project → Settings → Environment Variables) or Cloudflare Pages:

   | Variable | Value |
   | --- | --- |
   | `ADMIN_EMAIL` | `team@vhunt.com` |
   | `ADMIN_PASSWORD_HASH` | output of `node scripts/hash-password.mjs 'the-password'` |
   | `CMS_GITHUB_TOKEN` | the token from step 1 |
   | `SITE_URL` | the live address, e.g. `https://vhuntproperties.com` |

3. **Redeploy.** `SITE_URL` is built into `/admin/config.yml` as the sign-in address, so the popup must open on a domain that is already live. On Vercel, if `SITE_URL` is empty, the project's production `*.vercel.app` address is used.

**To change the password:** run `node scripts/hash-password.mjs 'new-password'`, replace `ADMIN_PASSWORD_HASH` and redeploy. Never commit the password or the hash to the repo.

Developers can still sign in with a personal GitHub token at `/admin?dev`.

Security notes:
- The login page throttles repeated wrong attempts per IP (8 per 15 minutes) and adds a delay to every failure.
- It only accepts form posts from its own domain, and it hands the token only to the site's own origin (plus `ALLOWED_ORIGINS`).
- Anyone with the password can edit the site, so share it only with trusted staff and change it when someone leaves.

## Adding a property: checklist for the admin

1. Properties → **New property**.
2. Property ID in the format `VH-L005` (land) or `VH-H002` (house).
3. Title: this also becomes the web address, so write it the way people search, e.g. *"5 Cents Residential Plot near Marthandam Junction"*. The address is fixed after the first save.
4. Add photos (front, road access, plot boundary, interiors) and a short description for each.
5. Enter the price in rupees (`6500000` = ₹65 lakh; the panel shows the lakh/crore value under the box). Turn off **Price confirmed** if it isn't final.
6. Turn on **Show on homepage** for featured listings.
7. **Publish**. The listing is live straight away.

When a property is sold, set **Availability → Sold**. To hide it completely, turn on **Hide from website (draft)**.

## How it works (developers)

- `migrations/0001_admin_content.sql`: one `docs` table (collection, slug, JSON) and a `meta.version` row that changes on every save.
- `src/middleware.ts` → `src/lib/content-store.ts`: on each page request, reads `meta.version`. If it changed, it reloads all documents into `src/data/*`. If D1 isn't connected or seeded, the site uses the JSON files in `src/content/`.
- `src/pages/api/admin/*`: sign-in (`session`), read (`content`), save/delete (`doc`), upload to R2 (`upload`). Every write checks the session cookie and that the request came from the site itself.
- `src/pages/media/[...key].ts` serves R2 files with one-year caching (each upload gets a new file name).
- `public/admin/`: the panel itself (plain HTML/CSS/JS, no build step). Fields are defined at the top of `admin.js`.
- The sitemap (`/sitemap-index.xml` → `/sitemap-0.xml`) is generated live, so new listings appear in it straight away.
