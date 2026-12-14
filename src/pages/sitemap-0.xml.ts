import type { APIRoute } from 'astro';
import { getCollection } from 'astro:content';
import { PROPERTIES } from '../data/properties';
import { LOCATIONS } from '../data/locations';
import { coverOf } from '../lib/seo';

// Live sitemap: includes properties and locations as soon as they're saved in /admin.
const pages = Object.keys(import.meta.glob('./**/*.astro'))
  .map((f) => f.replace(/^\.\//, '/').replace(/\.astro$/, '').replace(/\/index$/, '') || '/')
  .filter((p) => !p.includes('[') && p !== '/404');

const esc = (s: string) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&apos;' })[c]!);

export const GET: APIRoute = async ({ site }) => {
  const posts = await getCollection('blog', (p) => !p.data.draft);
  const urls: { path: string; lastmod?: string; images?: { loc: string; title: string }[] }[] = [
    ...pages.map((path) => ({ path: path === '' ? '/' : path })),
    ...PROPERTIES.filter((p) => !(p as { draft?: boolean }).draft).map((p) => ({
      path: `/properties/${p.slug}`,
      lastmod: p.updatedAt || p.listedAt,
      images: [coverOf(p), ...p.images].filter((i): i is { src: string; alt: string } => !!i && !!i.src)
        .filter((i, n, a) => a.findIndex((x) => x.src === i.src) === n)
        .map((i) => ({ loc: new URL(i.src, site).href, title: i.alt || p.title })),
    })),
    ...LOCATIONS.map((l) => ({ path: `/locations/${l.slug}` })),
    ...posts.map((p) => ({ path: `/blog/${p.id}`, lastmod: (p.data.updatedDate ?? p.data.pubDate).toISOString().slice(0, 10) })),
  ];
  const body = urls
    .map((u) => `<url><loc>${new URL(u.path, site).href}</loc>${u.lastmod ? `<lastmod>${u.lastmod}</lastmod>` : ''}<changefreq>weekly</changefreq>${(u.images || []).map((i) => `<image:image><image:loc>${esc(i.loc)}</image:loc><image:title>${esc(i.title)}</image:title></image:image>`).join('')}</url>`)
    .join('');
  return new Response(`<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">${body}</urlset>`, {
    headers: { 'content-type': 'application/xml', 'cache-control': 'public, max-age=600' },
  });
};
