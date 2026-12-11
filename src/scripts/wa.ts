import { SITE } from '../data/site';
export const SITE_WA = (text: string) => `https://wa.me/${SITE.whatsapp}?text=${encodeURIComponent(text)}`;
