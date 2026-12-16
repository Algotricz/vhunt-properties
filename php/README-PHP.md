# V Hunt Properties: PHP version

The same website as the Astro version (same pages, design, SEO tags, admin panel and enquiry forms), rebuilt in plain PHP so it runs on ordinary shared hosting such as Hostinger. No database, no build step, no Node.js on the server.

## Hosting needs

- PHP 8.1 or newer, Apache or LiteSpeed with `.htaccess` (all Hostinger web hosting plans)
- About 10 MB of space, plus room for uploaded photos
- SSL on the domain (free on Hostinger)

## Deploy on Hostinger

1. In hPanel, point the domain to the hosting plan and turn on the free SSL certificate.
2. Upload everything inside this `php/` folder to `public_html` (File Manager → upload the zip → extract, or Git deploy with the folder as the root).
3. Copy `app/config.sample.php` to `app/config.php` and fill it in:
   - `SITE_URL`: the live address, for example `https://vhuntproperties.com`
   - `ADMIN_PASSWORD_HASH`: run `php tools/hash-password.php 'the password'` (in hPanel → Advanced → SSH, or on any computer with PHP) and paste the result
   - `SESSION_SECRET`: 32 or more random characters
   - `LEAD_EMAIL_TO` and `LEAD_EMAIL_FROM`: create the mailbox in hPanel → Emails first, so the host's mail server is allowed to send from it
4. Make sure `storage/content` and `media` are writable by PHP (755 folders are fine on Hostinger).
5. Open the site, then `/admin`, sign in and save one property to check that saving works.
6. In Google Search Console, submit `https://<domain>/sitemap-index.xml`.

## Moving the live data from Cloudflare

The listings in `storage/content` are the starting data from the repository. If anything was edited in the Cloudflare admin since, copy the live data first (on a computer signed in to Cloudflare):

```bash
npx wrangler d1 execute vhunt --remote --json --command "SELECT collection, slug, data FROM docs" > d1.json
php tools/import-d1.php d1.json
```

Photos uploaded in the old admin live under `/uploads` (already included). If R2 was ever turned on, download its files into `media/` with the same paths.

## Where things live

| What | Where |
| --- | --- |
| Properties, locations, contact details | `/admin` (saved as JSON in `storage/content/`) |
| Photos and brochures uploaded in `/admin` | `media/<year>/<month>/` |
| Enquiries | emailed to `LEAD_EMAIL_TO`, and always saved in `storage/leads/<year-month>.csv` |
| Blog articles | `storage/blog/*.md` (developers) |
| Page templates | `app/views/pages/`, shared parts in `app/components.php` and `app/layout.php` |
| Styles | `_astro/site.css` |
| Settings and keys | `app/config.php` (never commit it) |

Deleted items are kept for 30 days in `storage/trash/`. `.htaccess` blocks web access to `app/`, `storage/` and `tools/`, and blocks scripts in `media/`.

## Run locally

```bash
cp app/config.sample.php app/config.php   # set SITE_URL to http://localhost:8000
php -S localhost:8000 index.php
```

## Backups

Back up `storage/` and `media/` (hPanel → Files → Backups, or download them). That is all the site's data.
