export interface Location {
  slug: string;
  name: string;
  headline: string;
  seoTitle: string;
  seoDescription: string;
  intro: string[];
  keywords: string[];
  order: number;
  nameTa?: string; // Tamil name, e.g. நாகர்கோவில்
  aliases?: string[]; // other spellings people search, e.g. Killiyoor
  image?: string;
  imageAlt?: string;
}

// Edited in /admin → stored in Cloudflare D1. src/content/locations/<slug>.json is the
// starting data and the fallback when D1 isn't set up.
type LocationFile = Omit<Location, 'slug'>;
const files = import.meta.glob<LocationFile>('../content/locations/*.json', { eager: true, import: 'default' });

const build = (entries: [slug: string, d: LocationFile][]): Location[] => entries
  .map(([slug, d]) => ({
    ...d,
    slug,
    intro: Array.isArray(d.intro) ? d.intro : [],
    keywords: Array.isArray(d.keywords) ? d.keywords : [],
    aliases: Array.isArray(d.aliases) ? d.aliases.filter(Boolean) : [],
    nameTa: d.nameTa || undefined,
    order: Number(d.order) || 99,
    image: d.image || undefined,
  }))
  .sort((a, b) => a.order - b.order);

// `let` so imports stay live: setLocations() swaps in the latest data from D1.
export let LOCATIONS: Location[] = build(
  Object.entries(files).map(([path, d]): [string, LocationFile] => [path.split('/').pop()!.replace(/\.json$/, ''), d]),
);
export const setLocations = (entries: [string, LocationFile][]) => { LOCATIONS = build(entries); };

export const getLocation = (slug: string) => LOCATIONS.find((l) => l.slug === slug);
