import type { APIRoute } from 'astro';
import { COOKIE, isAdmin, json, sameOrigin } from '../../../lib/admin-auth';

// POST multipart "file": stores a photo or PDF in R2 and returns its public path (/media/...).
// Photos are already resized to WebP in the browser before they get here.
const TYPES: Record<string, string> = { 'image/webp': 'webp', 'image/jpeg': 'jpg', 'image/png': 'png', 'image/avif': 'avif', 'application/pdf': 'pdf' };
const MAX = 15 * 1024 * 1024;

export const POST: APIRoute = async ({ request, url, locals, cookies }) => {
  const env = locals.runtime.env;
  if (!sameOrigin(request, url)) return json(403, { error: 'Wrong origin' });
  if (!(await isAdmin(env, cookies.get(COOKIE)?.value))) return json(401, { error: 'Please sign in again' });
  if (!env.MEDIA) return json(503, { error: 'Photo storage (R2) is not connected' });

  const form = await request.formData().catch(() => null);
  const file = form?.get('file');
  if (!(file instanceof File)) return json(400, { error: 'No file received' });
  const ext = TYPES[file.type];
  if (!ext) return json(415, { error: 'Only photos (JPG, PNG, WebP) and PDF brochures can be uploaded' });
  if (file.size > MAX) return json(413, { error: 'File is larger than 15 MB' });

  const base = String(form?.get('name') || file.name).replace(/\.[^.]+$/, '').toLowerCase()
    .normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60) || 'file';
  const d = new Date();
  const key = `${d.getUTCFullYear()}/${String(d.getUTCMonth() + 1).padStart(2, '0')}/${base}-${crypto.randomUUID().slice(0, 8)}.${ext}`;
  await env.MEDIA.put(key, file.stream(), { httpMetadata: { contentType: file.type, cacheControl: 'public, max-age=31536000, immutable' } });
  return json(200, { url: `/media/${key}` });
};
