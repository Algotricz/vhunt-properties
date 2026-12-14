import type { APIRoute } from 'astro';
import { getCollection } from 'astro:content';
import { PROPERTIES } from '../data/properties';
import { LOCATIONS } from '../data/locations';

// Live sitemap: includes properties and locations as soon as they're saved in /admin.
const pages = Object.keys(import.meta.glob('./**/*.astro'))
  .map((f) => f.replace(/^\.\//, '/').replace(/\.astro$/, '').replace(/\/index$/, '') || '/')
  .filter((p) => !p.includes('[') && p !== '/404');

export const GET: APIRoute = async ({ site }) => {
  const posts = await getCollection('blog', (p) => !p.data.draft);
  const urls: { path: string; lastmod?: string }[] = [
    ...pages.map((path) => ({ path: path === '' ? '/' : path })),
    ...PROPERTIES.map((p) => ({ path: `/properties/${p.slug}`, lastmod: p.listedAt })),
    ...LOCATIONS.map((l) => ({ path: `/locations/${l.slug}` })),
    ...posts.map((p) => ({ path: `/blog/${p.id}`, lastmod: (p.data.updatedDate ?? p.data.pubDate).toISOString().slice(0, 10) })),
  ];
  const body = urls
    .map((u) => `<url><loc>${new URL(u.path, site).href}</loc>${u.lastmod ? `<lastmod>${u.lastmod}</lastmod>` : ''}<changefreq>weekly</changefreq></url>`)
    .join('');
  return new Response(`<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${body}</urlset>`, {
    headers: { 'content-type': 'application/xml', 'cache-control': 'public, max-age=600' },
  });
};
