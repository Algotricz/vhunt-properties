// Company details. Values marked VERIFY must be confirmed by the client before launch.
// Contact details and site images are edited in /admin → stored in Cloudflare D1.
// src/content/settings/site.json is the starting data and the fallback.
// Values still to be verified by the client: phone/WhatsApp, email, full address, hours.
import settings from '../content/settings/site.json';

const fixed = {
  areaServed: ['Nagercoil', 'Palugal', 'Kiliyoor', 'Marthandam', 'Kanyakumari District', 'Tamil Nadu–Kerala border'],
  defaultTitle: 'Land & Houses in Kanyakumari | V Hunt Properties',
  defaultDescription:
    'Discover lands, residential plots and houses for sale in Nagercoil, Marthandam and Kanyakumari. Explore properties and book your site visit.',
};

type Settings = typeof settings;
// `let` so imports stay live: setSettings() swaps in the latest data from D1.
export let SITE = { ...settings, ...fixed };
export const setSettings = (s: Partial<Settings>) => {
  SITE = { ...settings, ...s, social: { ...settings.social, ...(s.social || {}) }, ...fixed };
};

export const waLink = (text: string) =>
  `https://wa.me/${SITE.whatsapp}?text=${encodeURIComponent(text)}`;

export const NAV = [
  { href: '/properties', label: 'Properties' },
  { href: '/locations', label: 'Locations' },
  { href: '/sell-property', label: 'Sell Property' },
  { href: '/land-price-calculator', label: 'Calculator' },
  { href: '/blog', label: 'Buyer Guide' },
  { href: '/about', label: 'About' },
  { href: '/contact', label: 'Contact' },
];
