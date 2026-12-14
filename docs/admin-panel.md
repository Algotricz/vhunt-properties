# Admin panel (/admin)

The admin panel is built into the site and runs on Cloudflare's free tier:

- **Cloudflare D1** (database) stores properties, locations and site settings.
- **Cloudflare R2** (file storage) stores uploaded photos and brochures, served at `/media/...`.
- Pages are rendered by Cloudflare when someone visits, so **a save is live within a few seconds**. There's no GitHub commit and no rebuild.
- Staff sign in with **one password**, so nobody needs a GitHub account.

Open it at **https://<your-domain>/admin**.

## What the admin can edit

| Section | What it controls |
| --- | --- |
| Properties | Add / edit / delete, a **landscape cover creative** (1600 × 900, shown on cards, the homepage and social shares) and **site photos** (shown in the property page gallery) (drag or arrows to reorder, first = cover), prices, sizes, landmarks, video, brochure, map, homepage, draft |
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
| `ADMIN_PASSWORD` | The password staff use at `/admin`. The sign-in email is `team@vhunt.com` (change it with a repository **variable** `ADMIN_EMAIL`). |
| `SESSION_SECRET` | Any random text, at least 16 characters |

If the R2 step fails, open **R2 Object Storage** in the Cloudflare dashboard once and turn it on. It may ask for a card, but the free tier costs nothing. Then re-run the workflow. The site appears at `https://vhunt-properties.pages.dev`. Add your domain under the Pages project → Custom domains. Lead and tracking variables (`RESEND_API_KEY` and others from `.env.example`) go in the Pages project → Settings → Variables and secrets.

### Manual setup

You need a Cloudflare account and Node 18.20+. Run these from the repo folder.

1. **Log in:** `npx wrangler login`
2. **Create the database:** `npx wrangler d1 create vhunt`. Copy the `database_id` it prints into `wrangler.toml` (replace `REPLACE_WITH_D1_DATABASE_ID`) and commit.
3. **Create the photo bucket:** `npx wrangler r2 bucket create vhunt-media`. Cloudflare may ask you to enable R2 and add a card first. The free tier (10 GB storage, no download fees) costs nothing.
4. **Create the tables:** `npm run db:migrate`
5. **Copy the current content into the database:** `npm run db:seed`. This copies `src/content/{properties,locations,settings}` into D1. It's safe to run again: it never overwrites anything saved in the admin.
6. **Create the Pages project:** Cloudflare dashboard → Workers & Pages → Create → Pages → connect `Algotricz/vhunt-properties`. Framework preset: Astro, build command `npm run build`, output folder `dist`. The D1 and R2 bindings come from `wrangler.toml`.
7. **Add the variables** in the Pages project → Settings → Variables and secrets (Production):
   - `ADMIN_EMAIL`: the sign-in email, e.g. `team@vhunt.com`.
   - `ADMIN_PASSWORD`: the password staff will use. Make it long.
   - `SESSION_SECRET`: a random string of at least 16 characters, e.g. the output of `openssl rand -hex 32`.
   - `SITE_URL` and the lead / tracking variables from `.env.example`.
8. Deploy, then open `/admin` and sign in.

To change the password later, update `ADMIN_PASSWORD`. To sign everyone out, change `SESSION_SECRET`.

### Free-tier limits (plenty for this site)

| Service | Free allowance |
| --- | --- |
| Pages / Workers | 100,000 requests a day (page views and photo views; static files like CSS are free and unlimited) |
| D1 | 5 GB storage, 5 million rows read a day. Each page view reads one row unless something changed. |
| R2 | 10 GB storage, 10 million reads a month, free downloads |

If photo traffic ever gets close to the daily request limit, connect a custom domain to the R2 bucket (e.g. `media.vhuntproperties.com`) so photos skip the Worker.

## Running it on your computer

```bash
npm install
cp .env.example .dev.vars      # then set ADMIN_PASSWORD and SESSION_SECRET in .dev.vars
npm run db:migrate:local
npm run db:seed:local
npm run preview                # builds and serves on http://localhost:8788 with a local D1 + R2
```

`npm run dev` also works (http://localhost:4321) and uses the same local database.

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
