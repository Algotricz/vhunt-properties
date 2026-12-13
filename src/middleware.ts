import { defineMiddleware } from 'astro:middleware';
import { syncContent } from './lib/content-store';

// Load the latest admin content (D1) before a page renders. API and media routes skip it.
export const onRequest = defineMiddleware(async (ctx, next) => {
  const path = ctx.url.pathname;
  if (!path.startsWith('/api/') && !path.startsWith('/media/')) {
    await syncContent(ctx.locals.runtime?.env?.DB);
  }
  return next();
});
