/**
 * Property inventory.
 * Money is stored in rupees as plain numbers (spec §15). Keep total price,
 * price per cent and negotiability separate. Only confirmed facts go in `facts`.
 * Before publishing: confirm availability, pricing and approvals with the owner (spec §5).
 */
export type Category = 'land' | 'house' | 'commercial';
export type Availability = 'available' | 'reserved' | 'sold';

export interface Property {
  id: string;
  slug: string;
  title: string;
  category: Category;
  location: string; // slug in locations.ts
  locality: string;
  availability: Availability;
  priceTotal: number | null; // rupees
  pricePerCent: number | null; // rupees
  priceConfirmed: boolean; // unconfirmed prices are excluded from budget filters
  priceNote?: string;
  negotiable: boolean;
  sizeCents: number | null;
  builtUpSqft?: number;
  bedrooms?: number;
  summary: string;
  description: string[];
  highlights: string[];
  landmarks: string[];
  idealFor: string[];
  facts: { label: string; value: string }[]; // confirmed facts only
  cover?: string; // landscape cover creative (16:9) for cards, homepage and social shares
  coverAlt?: string;
  images: { src: string; alt: string }[]; // real site photos, shown on the property page
  seoTitle?: string; // optional Google title override
  seoDescription?: string; // optional Google description override
  keywords?: string[]; // search phrases this listing should rank for
  videoUrl?: string; // YouTube embed URL
  brochureUrl?: string;
  mapQuery?: string; // replace with exact coordinates "lat,lng" when collected
  featured: boolean;
  urgent?: boolean;
  listedAt: string; // ISO date
  updatedAt?: string; // ISO date, set automatically when saved in /admin
}

/**
 * Properties are edited in the admin panel (/admin) and stored in Cloudflare D1
 * (see src/lib/content-store.ts). The JSON files in src/content/properties/<slug>.json
 * are the starting data and the fallback when D1 isn't set up. The slug is the URL.
 */
type PropertyFile = Omit<Property, 'slug'>;
const files = import.meta.glob<PropertyFile>('../content/properties/*.json', { eager: true, import: 'default' });

const list = <T,>(v: T[] | undefined | null) => (Array.isArray(v) ? v.filter(Boolean) : []);
const num = (v: unknown) => (v === '' || v == null || Number.isNaN(Number(v)) ? null : Number(v));

const build = (entries: [slug: string, d: PropertyFile][]): Property[] => entries
  .map(([slug, d]) => ({
    ...d,
    slug,
    priceTotal: num(d.priceTotal),
    pricePerCent: num(d.pricePerCent),
    sizeCents: num(d.sizeCents),
    builtUpSqft: num(d.builtUpSqft) ?? undefined,
    bedrooms: num(d.bedrooms) ?? undefined,
    description: list(d.description),
    highlights: list(d.highlights),
    landmarks: list(d.landmarks),
    idealFor: list(d.idealFor),
    facts: list(d.facts),
    images: list(d.images).filter((i) => i && i.src),
    cover: d.cover || undefined,
    coverAlt: d.coverAlt || undefined,
    seoTitle: d.seoTitle || undefined,
    seoDescription: d.seoDescription || undefined,
    keywords: list(d.keywords),
    videoUrl: d.videoUrl || undefined,
    brochureUrl: d.brochureUrl || undefined,
    priceNote: d.priceNote || undefined,
    listedAt: String(d.listedAt).slice(0, 10),
    updatedAt: d.updatedAt ? String(d.updatedAt).slice(0, 10) : undefined,
  }))
  .filter((p) => !(p as Property & { draft?: boolean }).draft);

const fromFiles = Object.entries(files).map(([path, d]): [string, PropertyFile] => [path.split('/').pop()!.replace(/\.json$/, ''), d]);

// `let` so imports stay live: setProperties() swaps in the latest data from D1.
export let PROPERTIES: Property[] = build(fromFiles);
export const setProperties = (entries: [string, PropertyFile][]) => { PROPERTIES = build(entries); };

export const sortLatest = (list: Property[]) =>
  [...list].sort((a, b) => b.listedAt.localeCompare(a.listedAt));
export const byLocation = (slug: string) => PROPERTIES.filter((p) => p.location === slug);
