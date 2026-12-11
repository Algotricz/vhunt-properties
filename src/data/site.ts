// Company details. Values marked VERIFY must be confirmed by the client before launch.
export const SITE = {
  name: 'V Hunt Properties',
  tagline: 'Find • Buy • Grow',
  phone: '+919486600014', // VERIFY
  phoneDisplay: '+91 94866 00014', // VERIFY
  whatsapp: '919486600014', // VERIFY — digits only, used for wa.me links
  email: 'hello@vhuntproperties.com', // VERIFY — official email pending
  address: 'Nagercoil, Kanyakumari District, Tamil Nadu', // VERIFY — full business address pending
  hours: 'Mon – Sat, 9:00 AM – 7:00 PM', // VERIFY
  areaServed: ['Nagercoil', 'Palugal', 'Kiliyoor', 'Marthandam', 'Kanyakumari District', 'Tamil Nadu–Kerala border'],
  social: {
    instagram: 'https://www.instagram.com/vhuntproperties',
    threads: 'https://www.threads.net/@vhuntproperties',
    facebook: 'https://www.facebook.com/share/1CczwoDuus/',
  },
  defaultTitle: 'Land & Houses in Kanyakumari | V Hunt Properties',
  defaultDescription:
    'Discover lands, residential plots and houses for sale in Nagercoil, Marthandam and Kanyakumari. Explore properties and book your site visit.',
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
