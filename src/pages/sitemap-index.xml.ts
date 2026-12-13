import type { APIRoute } from 'astro';

// Same address the old build-time sitemap used, so robots.txt and Search Console keep working.
export const GET: APIRoute = ({ site }) =>
  new Response(
    `<?xml version="1.0" encoding="UTF-8"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>${new URL('/sitemap-0.xml', site)}</loc></sitemap></sitemapindex>`,
    { headers: { 'content-type': 'application/xml', 'cache-control': 'public, max-age=3600' } },
  );
