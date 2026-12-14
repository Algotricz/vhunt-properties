/**
 * Search (SEO), answer-engine (AEO) and generative-engine (GEO) helpers.
 * Every answer is built only from data the admin has entered, so nothing is invented:
 * if a fact isn't in the listing, the question is skipped or points to a call.
 */
import type { Property } from '../data/properties';
import type { Location } from '../data/locations';
import { SITE } from '../data/site';
import { inr, sqft, categoryLabel } from './format';

export type QA = { q: string; a: string };

export const faqSchema = (faqs: QA[]) => ({
  '@context': 'https://schema.org',
  '@type': 'FAQPage',
  mainEntity: faqs.map((f) => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })),
});

const list = (xs: string[]) => (xs.length <= 1 ? xs.join('') : `${xs.slice(0, -1).join(', ')} and ${xs[xs.length - 1]}`);
const kind = (p: Property) => (p.category === 'house' ? 'house' : p.category === 'commercial' ? 'property' : 'land');

export const displayDate = (iso: string) =>
  new Date(iso + 'T00:00:00Z').toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });

export function priceSentence(p: Property) {
  const neg = p.negotiable ? ', negotiable' : '';
  if (!p.priceConfirmed && !p.priceTotal && !p.pricePerCent) return `Price on request — call ${SITE.phoneDisplay}.`;
  const parts: string[] = [];
  if (p.priceTotal) parts.push(`${inr(p.priceTotal)} in total`);
  if (p.pricePerCent) parts.push(`${inr(p.pricePerCent)} per cent`);
  let s = `The asking price is ${parts.join(' (')}${parts.length > 1 ? ')' : ''}${neg}.`;
  if (!p.priceTotal && p.pricePerCent && p.sizeCents) s += ` For ${p.sizeCents} cents that works out to about ${inr(p.pricePerCent * p.sizeCents)}.`;
  if (!p.priceConfirmed || p.priceNote) s += ` ${(p.priceNote || 'Please call to confirm the latest price').replace(/[.\s]*$/, '.')}`;
  return s;
}

const whereOf = (p: Property, loc?: Location) => [p.locality, loc?.name && !p.locality.includes(loc.name) ? loc.name : ''].filter(Boolean).join(', ');

/** One answer-first sentence that AI assistants and featured snippets can quote. */
export function propertyAnswer(p: Property, loc?: Location) {
  const where = whereOf(p, loc);
  const size = [p.sizeCents ? `${p.sizeCents} cents (${sqft(p.sizeCents)} sq. ft.)` : '', p.bedrooms ? `${p.bedrooms} bedrooms` : '', p.builtUpSqft ? `${p.builtUpSqft.toLocaleString('en-IN')} sq. ft. built-up` : '']
    .filter(Boolean).join(', ');
  const status = p.availability === 'available' ? 'for sale' : p.availability === 'reserved' ? '(reserved)' : '(sold)';
  return `${p.title} is ${p.category === 'house' ? 'an independent house' : 'residential land'} ${status} in ${where}, Kanyakumari district, Tamil Nadu${size ? ` — ${size}` : ''}. ${priceSentence(p)} Property ID: ${p.id}, listed by ${SITE.name}.`;
}

export function propertyFaqs(p: Property, loc?: Location): QA[] {
  const k = kind(p);
  const out: QA[] = [{ q: `What is the price of this ${k} in ${loc?.name || p.locality}?`, a: priceSentence(p) }];
  if (p.sizeCents || p.builtUpSqft) {
    const bits = [p.sizeCents && `${p.sizeCents} cents of land (${sqft(p.sizeCents)} sq. ft.)`, p.builtUpSqft && `${p.builtUpSqft.toLocaleString('en-IN')} sq. ft. of built-up area`, p.bedrooms && `${p.bedrooms} bedrooms`].filter(Boolean);
    out.push({ q: `How big is the ${k}?`, a: `It has ${list(bits as string[])}. 1 cent = 435.6 sq. ft.` });
  }
  out.push({
    q: 'Where exactly is it located?',
    a: `${whereOf(p, loc)}, Kanyakumari district, Tamil Nadu.${p.landmarks.length ? ` Nearby: ${list(p.landmarks)}.` : ''} The exact location is shared before your site visit.`,
  });
  out.push({
    q: 'Is it still available?',
    a: p.availability === 'available'
      ? `Yes, it is available (listing updated ${displayDate(p.updatedAt || p.listedAt)}). Call ${SITE.phoneDisplay} to confirm before visiting.`
      : p.availability === 'reserved' ? 'It is currently reserved. Ask us about similar properties.' : 'It has been sold. Ask us about similar properties.',
  });
  if (p.idealFor.length) out.push({ q: `Who is this ${k} suitable for?`, a: `It is a good fit for buyers looking for: ${p.idealFor.join(', ').toLowerCase()}.` });
  out.push({ q: 'How do I book a site visit?', a: `Use the "Book a site visit" form on this page, call ${SITE.phoneDisplay} or WhatsApp us with property ID ${p.id}. We arrange a visit at a time that suits you.` });
  out.push({ q: 'Can I see the property documents?', a: 'Yes. The documents available for this property are shared once you enquire. Please have them checked by your own advocate before paying any advance.' });
  return out;
}

export function locationFaqs(l: Location, items: Property[]): QA[] {
  const out: QA[] = [];
  const live = items.filter((p) => p.availability === 'available');
  const land = live.filter((p) => p.category === 'land').length;
  const houses = live.filter((p) => p.category === 'house').length;
  out.push({
    q: `Is there land or a house for sale in ${l.name}?`,
    a: live.length
      ? `Yes. We currently have ${[land && `${land} land / plot listing${land > 1 ? 's' : ''}`, houses && `${houses} house${houses > 1 ? 's' : ''}`].filter(Boolean).join(' and ')} in ${l.name}. New listings are added regularly.`
      : `We don't have a listing in ${l.name} right now. Share your requirement and we'll call you when one comes up.`,
  });
  const perCent = live.map((p) => p.pricePerCent).filter((x): x is number => !!x);
  if (perCent.length) {
    const lo = Math.min(...perCent), hi = Math.max(...perCent);
    out.push({
      q: `What is the price of land per cent in ${l.name}?`,
      a: `Our current listings in ${l.name} are priced ${lo === hi ? `at ${inr(lo)}` : `from ${inr(lo)} to ${inr(hi)}`} per cent (asking prices, usually negotiable). Prices vary with road access, frontage, plot shape and distance from the main road.`,
    });
  }
  out.push({
    q: `How can I sell my land or house in ${l.name}?`,
    a: `List it with ${SITE.name}: share the location, size and expected price on our "Sell property" page, by phone (${SITE.phoneDisplay}) or on WhatsApp. We review the property, publish a clear listing and promote it to buyers online.`,
  });
  out.push({ q: `How do I visit a property in ${l.name}?`, a: `Book a site visit online or call ${SITE.phoneDisplay}. We arrange the visit and walk the property with you.` });
  return out;
}

export const SELLER_FAQS: QA[] = [
  { q: 'How do I sell my land in Kanyakumari district?', a: 'Share the location, land size, expected price and a few photos with V Hunt Properties through the Sell property form, a call or WhatsApp. We review the details, create a listing page with clear information and promote it to buyers on our website, Instagram, Facebook and Google.' },
  { q: 'Which areas do you sell property in?', a: 'Nagercoil, Palugal, Kiliyoor, Marthandam and other parts of Kanyakumari district, including the Tamil Nadu–Kerala border near Parassala.' },
  { q: 'What documents do I need to sell land in Tamil Nadu?', a: 'Buyers usually ask for the sale deed, parent (earlier) documents, patta, an encumbrance certificate (EC), recent tax receipts and the owners’ ID proof. Keeping these ready speeds up a sale. Your advocate can confirm exactly what is needed for your property.' },
  { q: 'How do you find buyers for my property?', a: 'Each property gets its own page on our website, plus posts on Instagram and Facebook, targeted ads and direct calls to buyers who have registered their requirement with us. We handle enquiries and arrange site visits.' },
  { q: 'How long does it take to sell?', a: 'It depends on the price, location, road access and how ready the documents are. Realistic pricing and complete documents usually lead to faster sales.' },
  { q: 'What does it cost to list my property?', a: 'We explain our terms when we review your property. Call or WhatsApp us to discuss.' },
];

/** Image entries for sitemaps and schema. */
export const imageUrls = (p: Property, site: URL | undefined) => p.images.map((i) => new URL(i.src, site).href);

export const categoryWord = (p: Property) => categoryLabel(p.category);

/* ───────────── Cover creative vs. site photos ───────────── */

/** Landscape cover creative for cards, homepage and social shares (falls back to the first site photo). */
export function coverOf(p: Property): { src: string; alt: string } | undefined {
  if (p.cover) return { src: p.cover, alt: p.coverAlt || autoAlt(p) };
  const first = p.images[0];
  return first ? { src: first.src, alt: first.alt || autoAlt(p) } : undefined;
}

/** Real site photos for the property page gallery (falls back to the cover if none yet). */
export function galleryOf(p: Property): { src: string; alt: string }[] {
  if (p.images.length) return p.images.map((i, n) => ({ src: i.src, alt: i.alt || `${autoAlt(p)} — photo ${n + 1}` }));
  const c = coverOf(p);
  return c ? [c] : [];
}

export const autoAlt = (p: Property) => `${p.title} — ${p.category === 'house' ? 'house' : 'land'} for sale in ${p.locality}, Kanyakumari`;

/* ───────────── Keyword-led titles and descriptions ───────────── */

const cents = (n: number) => `${n} Cent${n === 1 ? '' : 's'}`;
const priceShort = (p: Property) =>
  p.priceTotal ? inr(p.priceTotal) : p.pricePerCent ? `${inr(p.pricePerCent)}/cent` : 'Price on Request';

/** e.g. "40 Cents Plot for Sale in Palugal, Kanyakumari | ₹1.5 crore" — matches how buyers search. */
export function autoTitle(p: Property) {
  const place = p.locality.split(',')[0].trim();
  const what =
    p.category === 'house'
      ? `${p.bedrooms ? `${p.bedrooms} BHK ` : ''}Independent House`
      : p.category === 'commercial' ? `${p.sizeCents ? cents(p.sizeCents) + ' ' : ''}Commercial Land` : `${p.sizeCents ? cents(p.sizeCents) + ' ' : ''}Residential Plot`;
  return `${what} for Sale in ${place}, Kanyakumari | ${priceShort(p)}`;
}

export function autoDescription(p: Property, loc?: Location) {
  const size = [p.sizeCents && `${p.sizeCents} cents (${sqft(p.sizeCents)} sq. ft.)`, p.bedrooms && `${p.bedrooms} bedrooms`].filter(Boolean).join(', ');
  const price = p.pricePerCent ? `${inr(p.pricePerCent)} per cent` : p.priceTotal ? inr(p.priceTotal) : 'price on request';
  const near = p.landmarks.slice(0, 2).join(' & ');
  // Add pieces only while they fit in ~158 characters, so Google never shows a cut-off word.
  const parts = [
    `${p.category === 'house' ? 'House' : 'Land'} for sale in ${whereOf(p, loc)}, Kanyakumari: ${size}${size ? ', ' : ''}${price}${p.negotiable ? ' (negotiable)' : ''}.`,
    near && `Near ${near}.`,
    'Book a site visit.',
    p.id + '.',
  ].filter(Boolean) as string[];
  let out = '';
  for (const part of parts) if ((out + ' ' + part).trim().length <= 158) out = (out + ' ' + part).trim();
  return out;
}
