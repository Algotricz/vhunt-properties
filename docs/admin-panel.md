# Admin panel (/admin)

The site uses **Sveltia CMS**, a free, Git-based admin, with an email + password sign-in. There is no database: every save becomes a commit in `Algotricz/vhunt-properties`, and Vercel / Cloudflare rebuilds the site in about a minute.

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
1. Properties → **New Property**.
2. Property ID in the format `VH-L005` (land) or `VH-H002` (house).
3. Title: this also becomes the web address, so write it the way people search, e.g. *"5 Cents Residential Plot near Marthandam Junction"*.
4. Upload photos (front, road access, plot boundary, interiors). Add a short description to each one; this helps Google and accessibility.
5. Enter the price in rupees (`6500000` = ₹65 lakh). Turn off **Price confirmed** if it isn't final.
6. Tick **Show on homepage** for featured listings.
7. **Save**. The listing is live after about a minute.

When a property is sold, set **Availability → Sold**. To hide it completely, tick **Hide from website (draft)**.
