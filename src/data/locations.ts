export interface Location {
  slug: string;
  name: string;
  headline: string;
  seoTitle: string;
  seoDescription: string;
  intro: string[];
  keywords: string[];
}

export const LOCATIONS: Location[] = [
  {
    slug: 'nagercoil',
    name: 'Nagercoil',
    headline: 'Land & plots for sale in Nagercoil',
    seoTitle: 'Land for Sale in Nagercoil | Residential Plots | V Hunt Properties',
    seoDescription:
      'Residential land and plots for sale in Nagercoil — near Scott Christian College, Derik Junction and more. View details and book a site visit.',
    intro: [
      'Nagercoil is the administrative and commercial centre of Kanyakumari district, with established residential neighbourhoods, colleges, hospitals and good road connectivity.',
      'We currently list plots near Scott Christian College and Derik Junction — both suited to building a family home or holding as a long-term investment.',
    ],
    keywords: ['land for sale in Nagercoil', 'residential plots in Nagercoil'],
  },
  {
    slug: 'palugal',
    name: 'Palugal',
    headline: 'Land for sale in Palugal',
    seoTitle: 'Land for Sale in Palugal | Plots near Parassala | V Hunt Properties',
    seoDescription:
      'Residential land in Palugal on the Tamil Nadu–Kerala border, near Karakonam Medical College and Parassala Junction. Individual plots available.',
    intro: [
      'Palugal sits on the Tamil Nadu–Kerala border, close to Parassala, giving residents access to both states for work, education and healthcare.',
      'Our current Palugal listing is a 40-cent parcel that can be bought whole or as individual plots.',
    ],
    keywords: ['land for sale in Palugal'],
  },
  {
    slug: 'kiliyoor',
    name: 'Kiliyoor',
    headline: 'Houses for sale in Kiliyoor',
    seoTitle: 'House for Sale in Kiliyoor | Independent Houses | V Hunt Properties',
    seoDescription:
      'Independent houses for sale in Kiliyoor, Kanyakumari — close to the bus stand, Taluk office and banks. View photos and book a visit.',
    intro: [
      'Kiliyoor is a taluk headquarters in Kanyakumari district, with the Taluk Office, VAO Office, banks and a bus stand serving the surrounding villages.',
      'We currently list a 4-bedroom independent house on 8.5 cents here.',
    ],
    keywords: ['house for sale in Kiliyoor', 'house for sale in Kanyakumari'],
  },
  {
    slug: 'marthandam',
    name: 'Marthandam',
    headline: 'Land for sale in Marthandam',
    seoTitle: 'Land for Sale in Marthandam | V Hunt Properties',
    seoDescription:
      'Looking for land or a house in Marthandam? Share your requirement and budget — we will shortlist matching properties and arrange site visits.',
    intro: [
      'Marthandam is one of the busiest commercial towns in western Kanyakumari district, on the main route towards Kerala.',
      'New Marthandam listings are being added. Share your requirement and we will contact you when a matching property is available.',
    ],
    keywords: ['land for sale in Marthandam'],
  },
];

export const getLocation = (slug: string) => LOCATIONS.find((l) => l.slug === slug);
