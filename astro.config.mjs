// @ts-check
import { defineConfig } from 'astro/config';
import cloudflare from '@astrojs/cloudflare';

// Set SITE_URL in your hosting env to the live address (e.g. https://vhuntproperties.com).
// It is used for canonical URLs, the sitemap and the admin sign-in popup.
// Without it, the Vercel production URL is used, then a placeholder.
const site =
  process.env.SITE_URL ||
  (process.env.VERCEL_PROJECT_PRODUCTION_URL && `https://${process.env.VERCEL_PROJECT_PRODUCTION_URL}`) ||
  'https://vhuntproperties.com';

// Pages render on Cloudflare at request time, so admin changes (D1 + R2) show up within seconds,
// with no rebuild. The sitemap is generated live by src/pages/sitemap-*.xml.ts.
export default defineConfig({
  site,
  output: 'server',
  adapter: cloudflare({ platformProxy: { enabled: true }, imageService: 'passthrough' }),
  trailingSlash: 'never',
  build: { format: 'directory', inlineStylesheets: 'auto' },
  compressHTML: true,
  prefetch: { prefetchAll: false, defaultStrategy: 'hover' },
  image: { responsiveStyles: true },
});
