import type { APIRoute } from 'astro';
import { COOKIE, isAdmin, json } from '../../../lib/admin-auth';

// Everything the admin panel edits, including drafts.
export const GET: APIRoute = async ({ locals, cookies }) => {
  const env = locals.runtime.env;
  if (!(await isAdmin(env, cookies.get(COOKIE)?.value))) return json(401, { error: 'Please sign in' });
  if (!env.DB) return json(503, { error: 'Database (D1) is not connected' });
  const { results } = await env.DB.prepare('SELECT collection, slug, data, updated_at FROM docs ORDER BY collection, slug').all<{ collection: string; slug: string; data: string; updated_at: string }>();
  const out: Record<string, { slug: string; data: unknown; updatedAt: string }[]> = { properties: [], locations: [], settings: [] };
  for (const r of results) out[r.collection]?.push({ slug: r.slug, data: JSON.parse(r.data), updatedAt: r.updated_at });
  return json(200, out);
};
