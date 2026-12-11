import type { Property } from '../data/properties';

export const SQFT_PER_CENT = 435.6;

/** Indian-style short price: ₹65 lakh, ₹1.5 crore, ₹3.75 lakh */
export function inr(n: number | null | undefined): string {
  if (n == null) return 'Price on request';
  if (n >= 1e7) return `₹${trim(n / 1e7)} crore`;
  if (n >= 1e5) return `₹${trim(n / 1e5)} lakh`;
  return `₹${n.toLocaleString('en-IN')}`;
}

/** Full Indian grouping: ₹1,75,50,000 */
export const inrFull = (n: number) => `₹${Math.round(n).toLocaleString('en-IN')}`;

const trim = (x: number) => (Math.round(x * 1000) / 1000).toString();

export const sqft = (cents: number) =>
  (Math.round(cents * SQFT_PER_CENT * 10) / 10).toLocaleString('en-IN');

export function priceLabel(p: Property) {
  return inr(p.priceTotal) + (p.priceConfirmed ? '' : '*');
}

export const categoryLabel = (c: Property['category']) =>
  ({ land: 'Land / Plot', house: 'Independent House', commercial: 'Commercial' })[c];
