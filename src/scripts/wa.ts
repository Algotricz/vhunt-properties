import { SITE } from '../data/site';
// The page carries the live WhatsApp number (it can change in /admin); the bundled one is the fallback.
const number = () => document.documentElement.dataset.wa || SITE.whatsapp;
export const SITE_WA = (text: string) => `https://wa.me/${number()}?text=${encodeURIComponent(text)}`;
