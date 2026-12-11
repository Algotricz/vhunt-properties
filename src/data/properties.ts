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
  images: { src: string; alt: string }[]; // put files in /public/properties/<id>/
  videoUrl?: string; // YouTube embed URL
  brochureUrl?: string;
  mapQuery?: string; // replace with exact coordinates "lat,lng" when collected
  featured: boolean;
  urgent?: boolean;
  listedAt: string; // ISO date
}

export const PROPERTIES: Property[] = [
  {
    id: 'VH-L001',
    slug: '40-cents-land-for-sale-palugal',
    title: '40 Cents Residential Land in Palugal',
    category: 'land',
    location: 'palugal',
    locality: 'Palugal, near Parassala',
    availability: 'available',
    priceTotal: 15000000,
    pricePerCent: 375000,
    priceConfirmed: true,
    negotiable: true,
    sizeCents: 40,
    summary:
      'A 40-cent parcel available as individual plots or as one property — room for up to five houses, subject to approvals.',
    description: [
      'This 40-cent parcel in Palugal is offered either as individual plots or as a single property. The land has potential for around five independent houses, subject to the necessary approvals.',
      'It sits close to everyday essentials on the Tamil Nadu–Kerala border, with Karakonam Medical College, churches, a school and Parassala Junction nearby — a practical choice for families building a home or for investors planning a small layout.',
    ],
    highlights: [
      'Buy the full 40 cents or individual plots',
      'Potential for five houses (subject to approvals)',
      'Asking price ₹3.75 lakh per cent, negotiable',
      'Close to medical college, school and junction',
    ],
    landmarks: [
      'Karakonam Medical College',
      'CSI Ebenezer Church',
      'St. Thomas Church',
      'School nearby',
      'Parassala Junction',
    ],
    idealFor: ['Own house', 'Plotted investment', 'Builders'],
    facts: [
      { label: 'Land area', value: '40 cents (17,424 sq. ft.)' },
      { label: 'Sale options', value: 'Individual plots or entire property' },
    ],
    images: [],
    mapQuery: 'Palugal, Kanyakumari, Tamil Nadu',
    featured: true,
    urgent: true,
    listedAt: '2026-12-01',
  },
  {
    id: 'VH-L002',
    slug: '13-cents-land-near-scott-christian-college-nagercoil',
    title: '13 Cents Land behind Scott Christian College, Nagercoil',
    category: 'land',
    location: 'nagercoil',
    locality: 'Scott Nagar, Nagercoil',
    availability: 'available',
    priceTotal: 1700000,
    pricePerCent: null,
    priceConfirmed: false,
    priceNote: 'Pricing unit being confirmed — call to verify',
    negotiable: true,
    sizeCents: 13,
    summary:
      '13 cents in an established residential pocket behind Scott Christian College — suited to building your own home or holding as an investment.',
    description: [
      'A 13-cent plot located behind Scott Christian College in Nagercoil, within a well-regarded residential neighbourhood close to Scott Nagar CSI Church.',
      'The surrounding area is home to many professional families, making it a comfortable setting for a family home. The plot also works as a long-term land investment in central Nagercoil.',
    ],
    highlights: [
      'Central Nagercoil residential locality',
      'Behind Scott Christian College',
      'Suitable for own house or investment',
      'Price negotiable',
    ],
    landmarks: ['Scott Christian College', 'Scott Nagar CSI Church'],
    idealFor: ['Own house', 'Investment'],
    facts: [{ label: 'Land area', value: '13 cents (5,662.8 sq. ft.)' }],
    images: [],
    mapQuery: 'Scott Christian College, Nagercoil',
    featured: true,
    listedAt: '2026-12-02',
  },
  {
    id: 'VH-L003',
    slug: '6-5-cents-land-near-derik-junction-nagercoil',
    title: '6.5 Cents Prime Land near Derik Junction, Nagercoil',
    category: 'land',
    location: 'nagercoil',
    locality: 'Derik Junction, Nagercoil',
    availability: 'available',
    priceTotal: 17550000,
    pricePerCent: 2700000,
    priceConfirmed: true,
    negotiable: true,
    sizeCents: 6.5,
    summary:
      'A compact 6.5-cent plot near Derik Junction in the heart of Nagercoil — ideal for a city home or a long-term holding.',
    description: [
      'This 6.5-cent plot is located near Derik Junction, one of the well-connected parts of Nagercoil town.',
      'With an asking price of ₹27 lakh per cent (₹1,75,50,000 in total, negotiable), it suits buyers looking for a central address for their own home or as an investment.',
    ],
    highlights: [
      'Central Nagercoil location',
      'Asking price ₹27 lakh per cent, negotiable',
      'Own house or investment',
    ],
    landmarks: ['Derik Junction'],
    idealFor: ['Own house', 'Investment'],
    facts: [{ label: 'Land area', value: '6.5 cents (2,831.4 sq. ft.)' }],
    images: [],
    mapQuery: 'Derik Junction, Nagercoil',
    featured: true,
    listedAt: '2026-12-03',
  },
  {
    id: 'VH-H001',
    slug: '4-bedroom-house-kiliyoor',
    title: '4 Bedroom Independent House in Kiliyoor',
    category: 'house',
    location: 'kiliyoor',
    locality: 'Kiliyoor',
    availability: 'available',
    priceTotal: 6500000,
    pricePerCent: null,
    priceConfirmed: true,
    negotiable: false,
    sizeCents: 8.5,
    builtUpSqft: 1000,
    bedrooms: 4,
    summary:
      'An independent 4-bedroom house on 8.5 cents with attached bathrooms and a spacious backyard, close to Kiliyoor Bus Stand.',
    description: [
      'A ready independent house in Kiliyoor on an 8.5-cent plot, with 1,000 sq. ft. of built-up area, four bedrooms — each with an attached bathroom — and a spacious backyard.',
      'Daily needs are close at hand: Kiliyoor Bus Stand, the Taluk Office and VAO Office are nearby, along with Tamil Nadu Grama Bank (Tholayavattam) and IOB (Maankarai).',
    ],
    highlights: [
      '4 bedrooms, all with attached bathrooms',
      '8.5 cents plot with spacious backyard',
      '1,000 sq. ft. built-up area',
      'Near bus stand, Taluk & VAO offices, banks',
    ],
    landmarks: [
      'Kiliyoor Bus Stand',
      'Taluk Office',
      'VAO Office',
      'Tamil Nadu Grama Bank – Tholayavattam',
      'IOB – Maankarai',
    ],
    idealFor: ['Family home', 'Ready to move'],
    facts: [
      { label: 'Plot area', value: '8.5 cents (3,702.6 sq. ft.)' },
      { label: 'Built-up area', value: '1,000 sq. ft.' },
      { label: 'Bedrooms', value: '4 (all with attached bathrooms)' },
      { label: 'Outdoor space', value: 'Spacious backyard' },
    ],
    images: [],
    mapQuery: 'Kiliyoor Bus Stand, Kanyakumari',
    featured: true,
    listedAt: '2026-12-04',
  },
];

export const sortLatest = (list: Property[]) =>
  [...list].sort((a, b) => b.listedAt.localeCompare(a.listedAt));
export const byLocation = (slug: string) => PROPERTIES.filter((p) => p.location === slug);
