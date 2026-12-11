export interface Location {
  slug: string;
  name: string;
  headline: string;
  seoTitle: string;
  seoDescription: string;
  intro: string[];
  keywords: string[];
  order: number;
  image?: string;
  imageAlt?: string;
}

// Edited in /admin → stored in src/content/locations/<slug>.json
const files = import.meta.glob<Omit<Location, 'slug'>>('../content/locations/*.json', { eager: true, import: 'default' });

export const LOCATIONS: Location[] = Object.entries(files)
  .map(([path, d]) => ({
    ...d,
    slug: path.split('/').pop()!.replace(/\.json$/, ''),
    intro: Array.isArray(d.intro) ? d.intro : [],
    keywords: Array.isArray(d.keywords) ? d.keywords : [],
    order: Number(d.order) || 99,
    image: d.image || undefined,
  }))
  .sort((a, b) => a.order - b.order);

export const getLocation = (slug: string) => LOCATIONS.find((l) => l.slug === slug);
