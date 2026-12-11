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
  images: { src: string; alt: string }[]; // uploaded via /admin into /public/uploads/
  videoUrl?: string; // YouTube embed URL
  brochureUrl?: string;
  mapQuery?: string; // replace with exact coordinates "lat,lng" when collected
  featured: boolean;
  urgent?: boolean;
  listedAt: string; // ISO date
}

/**
 * Properties are edited in the admin panel (/admin) and stored as one JSON file per
 * property in src/content/properties/<slug>.json. The file name is the URL slug.
 */
type PropertyFile = Omit<Property, 'slug'>;
const files = import.meta.glob<PropertyFile>('../content/properties/*.json', { eager: true, import: 'default' });

const list = <T,>(v: T[] | undefined | null) => (Array.isArray(v) ? v.filter(Boolean) : []);
const num = (v: unknown) => (v === '' || v == null || Number.isNaN(Number(v)) ? null : Number(v));

export const PROPERTIES: Property[] = Object.entries(files)
  .map(([path, d]) => ({
    ...d,
    slug: path.split('/').pop()!.replace(/\.json$/, ''),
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
    videoUrl: d.videoUrl || undefined,
    brochureUrl: d.brochureUrl || undefined,
    priceNote: d.priceNote || undefined,
    listedAt: String(d.listedAt).slice(0, 10),
  }))
  .filter((p) => !(p as Property & { draft?: boolean }).draft);

export const sortLatest = (list: Property[]) =>
  [...list].sort((a, b) => b.listedAt.localeCompare(a.listedAt));
export const byLocation = (slug: string) => PROPERTIES.filter((p) => p.location === slug);
