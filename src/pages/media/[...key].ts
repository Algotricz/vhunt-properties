import type { APIRoute } from 'astro';

// Serves photos and brochures uploaded in /admin from R2. File names never change
// (each upload gets a new name), so browsers and Cloudflare can cache them for a year.
export const GET: APIRoute = async ({ params, request, locals }) => {
  const bucket = locals.runtime.env.MEDIA;
  const key = params.key || '';
  if (!bucket || !key || key.includes('..')) return new Response('Not found', { status: 404 });
  const obj = await bucket.get(key, { onlyIf: request.headers });
  if (!obj) return new Response('Not found', { status: 404 });
  const headers = new Headers();
  obj.writeHttpMetadata(headers);
  headers.set('etag', obj.httpEtag);
  headers.set('cache-control', 'public, max-age=31536000, immutable');
  headers.set('x-content-type-options', 'nosniff');
  if (!('body' in obj) || !obj.body) return new Response(null, { status: 304, headers });
  return new Response(obj.body, { headers });
};
