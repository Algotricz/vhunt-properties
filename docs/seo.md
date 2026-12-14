# SEO, AEO and GEO: what's built in and what to do next

## Built into the site

| Area | What it does | Where |
| --- | --- | --- |
| Crawling | `robots.txt` lets Google, Bing and AI answer engines (ChatGPT, Perplexity, Claude, Gemini, Apple) crawl everything except `/admin` and `/api` | `src/pages/robots.txt.ts` |
| Sitemap | Live sitemap with every listing, its photos and its last-updated date | `src/pages/sitemap-0.xml.ts` |
| Instant indexing | Each time a property or location is saved in `/admin`, IndexNow tells Bing (and the engines that share its data, including ChatGPT search) straight away | `src/pages/api/admin/doc.ts`, key in `wrangler.toml` + `public/<key>.txt` |
| AI summaries | `/llms.txt` (site map for AI assistants) and `/llms-full.txt` (every listing in full, with Q&A), built live from the admin data | `src/pages/llms*.txt.ts` |
| Structured data | RealEstateAgent (with contact point and service area), RealEstateListing + Offer + dateModified, FAQPage on property, location, seller and home pages, Service on the seller page, CollectionPage + ItemList on location pages, BreadcrumbList, Article | layouts and pages |
| Answer-first content | An "In short" answer at the top of every property page, plus 6–7 Q&As per property generated **only from the data entered in the admin** | `src/lib/seo.ts` |
| Seller pages | Each location page has a "Selling land in {location}?" section and seller FAQ; `/sell-property` has a seller FAQ; there are two seller guides in the blog | |
| Entity facts | "Key facts" block on the About page (name, service, area, languages, contact) so AI answers describe the business consistently | `src/pages/about.astro` |
| Meta | Unique titles with location, price and "for Sale"; large image previews; property photo as the share image; geo meta tags | `src/layouts/Base.astro` |

## Off-site steps (these matter most for local ranking)

1. **Google Business Profile** (business.google.com): create *V Hunt Properties*, category **Real estate agency**, with the same name, phone and address as the website. Add the website link, photos, opening hours and service areas (Nagercoil, Marthandam, Kanyakumari district). Ask happy buyers and sellers for reviews. This drives the map results for "land for sale near me".
2. **Google Search Console**: add the site, verify (put the code in `PUBLIC_GSC_VERIFICATION`, or verify by DNS once you have a domain) and submit `/sitemap-index.xml`.
3. **Bing Webmaster Tools**: import from Search Console. Bing powers ChatGPT search and Copilot.
4. **Custom domain**: move from `vhunt-properties.pages.dev` to your own domain as early as possible, so search rankings build on the address you'll keep. Then change `SITE_URL` in `wrangler.toml`.
5. **Consistent business details everywhere**: use the same name, phone and address on Instagram, Facebook, JustDial, Sulekha, 99acres, MagicBricks and Housing.com. Link each profile to the website.
6. **Keep listings fresh**: real photos, exact map pins (`lat,lng`), and a correct status (mark sold properties as *Sold*). Updated listings are re-indexed automatically.
7. **Content**: publish one useful guide a month (area guides, price explainers, seller tips). Have an advocate review legal topics before publishing.

## Keywords used (and where)

Buyers in this region search in the language of local listings: **"N cent(s) plot for sale in {place}"**, **"land for sale in {place} per cent"**, **"house for sale in {place}, Kanyakumari"**. They also use the spelling **Kanniyakumari** and other local spellings (Killiyoor, Palukal).

| Page | Main phrases |
| --- | --- |
| Home | plots / land for sale in Nagercoil, Kanyakumari; houses; per cent; Marthandam; Kanniyakumari |
| /properties/land | plots & land for sale in Nagercoil, Kanyakumari, price per cent |
| /properties/houses | independent house for sale in Nagercoil & Kanyakumari |
| Each property | automatic title: "{size} Cents Residential Plot for Sale in {place}, Kanyakumari \| {price}" or "{n} BHK Independent House for Sale in {place}, Kanyakumari \| {price}". The admin can override it under *Google & AI search* |
| Each location | "Land & Plots for Sale in {place} \| Price per Cent", plus the Tamil name and other spellings shown on the page and in the structured data |
| Sell page | sell land or house in Nagercoil & Kanyakumari, list your property |

When adding a listing, put 2–4 real search phrases in **Search phrases** (e.g. "plot for sale near Scott Christian College"), and use those words naturally in the title and description. Don't repeat phrases; write for people.
