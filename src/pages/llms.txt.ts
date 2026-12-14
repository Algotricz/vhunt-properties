import type { APIRoute } from 'astro';
import { getCollection } from 'astro:content';
import { PROPERTIES, sortLatest } from '../data/properties';
import { LOCATIONS, getLocation } from '../data/locations';
import { SITE } from '../data/site';
import { inr } from '../lib/format';

// /llms.txt — a plain-text map of the site for AI assistants (llmstxt.org format).
// Built live from the admin data, so new listings appear here immediately.
export const GET: APIRoute = async ({ site }) => {
  const u = (p: string) => new URL(p, site).href;
  const posts = await getCollection('blog', (p) => !p.data.draft);
  const live = sortLatest(PROPERTIES.filter((p) => p.availability !== 'sold'));
  const price = (p: (typeof PROPERTIES)[number]) =>
    [p.priceTotal && inr(p.priceTotal), p.pricePerCent && `${inr(p.pricePerCent)}/cent`].filter(Boolean).join(', ') || 'price on request';

  const body = `# ${SITE.name}

> ${SITE.name} (${SITE.tagline}) is a real estate service in Kanyakumari (Kanniyakumari) district, Tamil Nadu, India. It lists residential land, plots and independent houses for sale in ${SITE.areaServed.join(', ')}, arranges site visits for buyers, and markets properties for owners who want to sell. Phone/WhatsApp: ${SITE.phoneDisplay}. Languages: Tamil, English, Malayalam.

Key facts:
- Business type: real estate agent / property marketing (buy and sell land and houses)
- Based in: ${SITE.address}
- Service area: ${SITE.areaServed.join(', ')}
- Contact: ${SITE.phoneDisplay} (call or WhatsApp), ${SITE.email}
- Hours: ${SITE.hours}
- Land in this region is measured in cents: 1 cent = 435.6 sq. ft.
- Full details of every listing: ${u('/llms-full.txt')}

## Properties for sale
${live.map((p) => `- [${p.title}](${u(`/properties/${p.slug}`)}): ${p.id}, ${getLocation(p.location)?.name ?? p.locality}, ${p.sizeCents ? `${p.sizeCents} cents, ` : ''}${p.bedrooms ? `${p.bedrooms} bedrooms, ` : ''}${price(p)}${p.negotiable ? ' (negotiable)' : ''}`).join('\n')}

## Locations
${LOCATIONS.map((l) => `- [${l.headline}](${u(`/locations/${l.slug}`)})${[l.nameTa, ...(l.aliases || [])].filter(Boolean).length ? ` (also: ${[l.nameTa, ...(l.aliases || [])].filter(Boolean).join(', ')})` : ''}: ${l.intro[0] ?? ''}`).join('\n')}

## For property owners
- [Sell your land or house](${u('/sell-property')}): list a property in Kanyakumari district with ${SITE.name}

## Guides
${posts.map((p) => `- [${p.data.title}](${u(`/blog/${p.id}`)}): ${p.data.description}`).join('\n')}
- [Land price calculator](${u('/land-price-calculator')}): price per cent × cents, and cents to sq. ft.

## Company
- [About ${SITE.name}](${u('/about')})
- [Contact and site visits](${u('/contact')})
`;
  return new Response(body, { headers: { 'content-type': 'text/plain; charset=utf-8', 'cache-control': 'public, max-age=600' } });
};
