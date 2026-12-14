import type { APIRoute } from 'astro';
import { PROPERTIES, sortLatest } from '../data/properties';
import { getLocation } from '../data/locations';
import { SITE } from '../data/site';
import { categoryLabel } from '../lib/format';
import { propertyAnswer, propertyFaqs } from '../lib/seo';

// /llms-full.txt — every current listing in full, as plain text for AI assistants.
export const GET: APIRoute = ({ site }) => {
  const live = sortLatest(PROPERTIES.filter((p) => p.availability !== 'sold'));
  const blocks = live.map((p) => {
    const loc = getLocation(p.location);
    return `## ${p.title}
URL: ${new URL(`/properties/${p.slug}`, site).href}
Property ID: ${p.id} | Type: ${categoryLabel(p.category)} | Status: ${p.availability} | Listed: ${p.listedAt}${p.updatedAt ? ` | Updated: ${p.updatedAt}` : ''}

${propertyAnswer(p, loc)}

${p.description.join('\n\n')}

Details:
${p.facts.map((f) => `- ${f.label}: ${f.value}`).join('\n')}
${p.highlights.length ? `\nHighlights:\n${p.highlights.map((h) => `- ${h}`).join('\n')}` : ''}
${p.landmarks.length ? `\nNearby: ${p.landmarks.join('; ')}` : ''}

Q&A:
${propertyFaqs(p, loc).map((f) => `Q: ${f.q}\nA: ${f.a}`).join('\n')}
`;
  });
  const body = `# ${SITE.name} — all current listings
Real estate in Kanyakumari district, Tamil Nadu, India. Call or WhatsApp ${SITE.phoneDisplay} to enquire or book a site visit.
Prices are asking prices in Indian rupees (1 lakh = 100,000; 1 crore = 10,000,000). 1 cent = 435.6 sq. ft.

${blocks.join('\n---\n\n')}`;
  return new Response(body, { headers: { 'content-type': 'text/plain; charset=utf-8', 'cache-control': 'public, max-age=600' } });
};
