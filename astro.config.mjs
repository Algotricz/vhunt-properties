// @ts-check
import { defineConfig } from 'astro/config';
import cloudflare from '@astrojs/cloudflare';

// Set SITE_URL in your hosting env once the domain is final (e.g. https://vhuntproperties.com)
const site = process.env.SITE_URL || 'https://vhuntproperties.com';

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
