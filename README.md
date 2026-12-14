# V Hunt Properties — website

**Find • Buy • Grow.** A fast, SEO-first real estate site for V Hunt Properties (Kanyakumari district). It covers Phase 1 of the requirements doc, plus the land calculator, location pages and blog from Phase 3.

- **Stack:** [Astro 5](https://astro.build) static site (zero-JS by default), vanilla CSS design tokens, self-hosted Fraunces + Manrope + Inter, and one serverless lead function.
- **Admin panel:** built in, at `/admin`. Properties, photos, locations and contact details are stored in **Cloudflare D1 + R2** (free tier) and go live within seconds of saving, with no rebuild. Staff sign in with a password (see `docs/admin-panel.md`).
- **Hosting:** Vercel **or** Cloudflare Pages. The same repo deploys to either.
- **Pages:** 24 pre-rendered pages, `sitemap-index.xml`, `robots.txt`, JSON-LD (RealEstateAgent, RealEstateListing, BreadcrumbList, FAQPage, Article, ItemList).

## Run locally

```bash
npm install
cp .env.example .dev.vars   # set ADMIN_PASSWORD and SESSION_SECRET
npm run db:migrate:local && npm run db:seed:local
npm run dev        # http://localhost:4321 (uses a local D1 + R2)
npm run preview    # production build on http://localhost:8788
```

## Deploy (Cloudflare Pages)

Follow the one-time setup in `docs/admin-panel.md`: create the D1 database and R2 bucket, run `npm run db:migrate` and `npm run db:seed`, connect the repo as a Pages project (build `npm run build`, output `dist`), and add the variables from `.env.example`. The lead endpoint `/api/lead` is part of the site (`src/pages/api/lead.ts`). Security headers come from `public/_headers`.

## Where to edit content

Use the **admin panel at `/admin`** for properties, photos, locations, contact details and site photos. These live in Cloudflare D1 and R2. The JSON files in `src/content/{properties,locations,settings}` are only the starting data (copied in by `npm run db:seed`) and the fallback when D1 isn't connected.

| What | Where |
| --- | --- |
| Properties, photos, locations, contact details | `/admin` |
| Blog articles | `src/content/blog/*.md` (developers) |
| Colours, fonts, spacing | `src/styles/global.css` (developers) |
| Admin fields | top of `public/admin/admin.js` (developers) |

Unconfirmed prices (`priceConfirmed: false`) are shown with `*` and left out of budget filters.

## Leads

Forms (buyer enquiry, site visit, seller) POST to `/api/lead`, which:
- validates the data, checks a honeypot, applies a rate limit and runs optional Cloudflare Turnstile
- emails the lead through **Resend** and/or POSTs it to **`LEAD_WEBHOOK_URL`** (see `docs/google-sheet-crm.md` for a free Google Sheet CRM)
- sends an optional **Meta Conversions API** `Lead`/`Schedule` event

If the function fails or isn't configured, the visitor sees a one-tap "send on WhatsApp" fallback with their details pre-filled. A lead is never lost.

## Analytics & tracking

Set `PUBLIC_GTM_ID` (or `PUBLIC_GA4_ID`) and `PUBLIC_META_PIXEL_ID`. Tags load only after cookie consent (Consent Mode v2). These events are pushed to `dataLayer`:

`view_property`, `search_properties`, `whatsapp_click`, `phone_click`, `generate_lead`, `book_site_visit`, `seller_enquiry`, `use_calculator`, `share_property`, `cta_book_visit`, `cta_sell`

`qualified_lead` and `property_sold` belong in the CRM (Phase 2). A WhatsApp click is **not** counted as a lead. UTM / gclid / fbclid values are captured on landing and attached to every lead.

## Before launch — client checklist
- [ ] Verify phone/WhatsApp, official email and business address in `site.ts`
- [x] Official logo added (`public/brand/`). An SVG master would still help for print and signage
- [ ] Real photos for every property, a homepage hero photo and location photos, uploaded via `/admin`. Add exact coordinates (`lat,lng`) in each property's map field
- [ ] Confirm VH-L002 (Scott College) ₹17 lakh pricing unit
- [ ] Confirm availability, prices and approvals for all four listings
- [ ] Legal review of `/privacy-policy`, `/terms` and blog articles (set `legalReview: true`); add RERA details if applicable
- [ ] Final domain → set `SITE_URL` and update `public/robots.txt`
- [ ] Google Search Console: submit `/sitemap-index.xml`

## Roadmap (not in this build)
- **Phase 2:** leads CRM (site visits, seller requests, status pipeline, roles). Property management is already in `/admin`.
- **Phase 3:** Tamil & Malayalam content (`/ta/`, `/ml/` with hreflang), campaign analytics.
- **Phase 4:** saved properties, comparison, map browsing.
