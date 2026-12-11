# Admin panel (/admin)

The site uses **Sveltia CMS**, a free, Git-based admin. There is no database: every save becomes a commit in `Algotricz/vhunt-properties`, and Vercel / Cloudflare rebuilds the site in about a minute.

Open it at **https://<your-domain>/admin**.

## What the admin can edit

| Section | What it controls | Stored in |
| --- | --- | --- |
| Properties | Add / edit / mark sold, **upload photos** (drag to reorder, first = cover), prices, sizes, landmarks, video, map | `src/content/properties/<slug>.json` |
| Locations | Location pages, area photo, SEO text | `src/content/locations/<slug>.json` |
| Buyer guide | Blog articles | `src/content/blog/*.md` |
| Site settings | Phone, WhatsApp, email, address, socials, **homepage hero photo**, about photo | `src/content/settings/site.json` |

Photos are converted to **WebP and resized to a maximum of 2000 px in the browser** before upload. A 6 MB phone photo becomes about 300 KB, so the site stays fast. Files go to `public/uploads/`.

Until a property has photos, its card shows a "Site photos coming soon" placeholder. Until a hero photo is set, the homepage shows an illustration. Upload **real photos of the actual property only**.

## Signing in

### Option A: Access token (works now, best for 1–2 admins)
1. The admin needs a GitHub account with write access to `Algotricz/vhunt-properties`.
2. On `/admin`, click **Sign In Using Access Token**. The prompt links to GitHub with the right permissions pre-selected (fine-grained token → this repo → *Contents: Read and write*).
3. Paste the token. The browser remembers it.

### Option B: "Sign In with GitHub" button (recommended for non-technical staff)
The GitHub button needs a small free auth service:
1. Deploy **Sveltia CMS Authenticator** (`github.com/sveltia/sveltia-cms-auth`) to Cloudflare Workers, following its README. Create a GitHub OAuth app (or GitHub App) and set `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET` and `ALLOWED_DOMAINS`.
2. In `public/admin/config.yml`, uncomment `base_url:` and set it to the worker URL.
3. Commit. Staff can then click **Sign In with GitHub**.

Until then, the GitHub button won't work. Use the token sign-in.

## Adding a property: checklist for the admin
1. Properties → **New Property**.
2. Property ID in the format `VH-L005` (land) or `VH-H002` (house).
3. Title: this also becomes the web address, so write it the way people search, e.g. *"5 Cents Residential Plot near Marthandam Junction"*.
4. Upload photos (front, road access, plot boundary, interiors). Add a short description to each one; this helps Google and accessibility.
5. Enter the price in rupees (`6500000` = ₹65 lakh). Turn off **Price confirmed** if it isn't final.
6. Tick **Show on homepage** for featured listings.
7. **Save**. The listing is live after about a minute.

When a property is sold, set **Availability → Sold**. To hide it completely, tick **Hide from website (draft)**.
