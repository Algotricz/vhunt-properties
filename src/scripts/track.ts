/**
 * Analytics events (spec §18). Pushes to dataLayer (GTM/GA4) and Meta Pixel when present.
 * A WhatsApp click is tracked as `whatsapp_click`, never as a lead.
 */
type Params = Record<string, unknown>;
declare global {
  interface Window { dataLayer: unknown[]; fbq?: (...a: unknown[]) => void; vhTrack: (e: string, p?: Params) => void }
}

const META_MAP: Record<string, string> = {
  generate_lead: 'Lead',
  book_site_visit: 'Schedule',
  seller_enquiry: 'Lead',
  view_property: 'ViewContent',
  search_properties: 'Search',
  whatsapp_click: 'Contact',
  phone_click: 'Contact',
};

export function track(event: string, params: Params = {}) {
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ event, ...params });
  const meta = META_MAP[event];
  if (meta && window.fbq) window.fbq(meta === 'Contact' ? 'trackCustom' : 'track', meta === 'Contact' ? event : meta, params);
}
window.vhTrack = track;

/* ---- UTM / source attribution ---- */
const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];
try {
  const q = new URLSearchParams(location.search);
  const found: Params = {};
  KEYS.forEach((k) => { const v = q.get(k); if (v) found[k] = v; });
  if (Object.keys(found).length) {
    found.landing_page = location.pathname;
    sessionStorage.setItem('vh_attr', JSON.stringify(found));
    if (!localStorage.getItem('vh_first_touch')) localStorage.setItem('vh_first_touch', JSON.stringify(found));
  } else if (!sessionStorage.getItem('vh_attr')) {
    const ref = document.referrer && new URL(document.referrer).hostname;
    if (ref && ref !== location.hostname) sessionStorage.setItem('vh_attr', JSON.stringify({ referrer: ref, landing_page: location.pathname }));
  }
} catch {}

export function attribution(): Params {
  try {
    const session = JSON.parse(sessionStorage.getItem('vh_attr') || '{}');
    const first = localStorage.getItem('vh_first_touch');
    return { ...session, ...(first ? { first_touch: first } : {}) };
  } catch { return {}; }
}

/* ---- Click tracking via data-track ---- */
document.addEventListener('click', (e) => {
  const el = (e.target as HTMLElement).closest<HTMLElement>('[data-track]');
  if (!el) return;
  track(el.dataset.track!, { property_id: el.dataset.propertyId, link_url: (el as HTMLAnchorElement).href, page: location.pathname });
});
