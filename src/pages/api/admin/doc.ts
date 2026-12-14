import type { APIRoute } from 'astro';
import { COOKIE, isAdmin, json, sameOrigin } from '../../../lib/admin-auth';

// PUT ?collection=&slug= { data, create? }: save one document.  DELETE ?collection=&slug=: delete it.
// Every change bumps meta.version, so the live site reloads its data on the next request.
const COLLECTIONS = new Set(['properties', 'locations', 'settings']);
const SLUG = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
const bump = (db: D1Database) =>
  db.prepare("INSERT INTO meta (key, value) VALUES ('version', ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value").bind(String(Date.now()));

async function guard(request: Request, url: URL, env: App.Locals['runtime']['env'], cookie?: string) {
  if (!sameOrigin(request, url)) return json(403, { error: 'Wrong origin' });
  if (!(await isAdmin(env, cookie))) return json(401, { error: 'Please sign in again' });
  if (!env.DB) return json(503, { error: 'Database (D1) is not connected' });
  const collection = url.searchParams.get('collection') || '';
  const slug = url.searchParams.get('slug') || '';
  if (!COLLECTIONS.has(collection)) return json(400, { error: 'Unknown section' });
  if (!SLUG.test(slug) || slug.length > 120) return json(400, { error: 'Invalid web address (slug)' });
  if (collection === 'settings' && slug !== 'site') return json(400, { error: 'Invalid settings document' });
  return { collection, slug };
}

export const PUT: APIRoute = async ({ request, url, locals, cookies }) => {
  const env = locals.runtime.env;
  const g = await guard(request, url, env, cookies.get(COOKIE)?.value);
  if (g instanceof Response) return g;
  const body = (await request.json().catch(() => null)) as { data?: Record<string, unknown>; create?: boolean } | null;
  const data = body?.data;
  if (!data || typeof data !== 'object' || Array.isArray(data)) return json(400, { error: 'Nothing to save' });
  // Freshness date for search engines (sitemap lastmod, schema dateModified, "updated" label)
  if (g.collection === 'properties') data.updatedAt = new Date().toISOString().slice(0, 10);
  const text = JSON.stringify(data);
  if (text.length > 200_000) return json(413, { error: 'Too much text in one item' });

  const db = env.DB;
  if (g.collection === 'properties') {
    const id = String(data.id || '');
    if (!/^VH-[A-Z][0-9]{3}$/.test(id)) return json(400, { error: 'Property ID must look like VH-L001' });
    const { results } = await db.prepare("SELECT slug, json_extract(data, '$.id') AS id FROM docs WHERE collection = 'properties'").all<{ slug: string; id: string }>();
    const clash = results.find((r) => r.id === id && r.slug !== g.slug);
    if (clash) return json(409, { error: `Property ID ${id} is already used by "${clash.slug}"` });
  }
  if (body?.create) {
    const exists = await db.prepare('SELECT 1 FROM docs WHERE collection = ? AND slug = ?').bind(g.collection, g.slug).first();
    if (exists) return json(409, { error: 'Something with this title already exists. Change the title a little.' });
  }
  await db.batch([
    db.prepare(
      "INSERT INTO docs (collection, slug, data, updated_at) VALUES (?, ?, ?, datetime('now')) ON CONFLICT(collection, slug) DO UPDATE SET data = excluded.data, updated_at = excluded.updated_at",
    ).bind(g.collection, g.slug, text),
    bump(db),
  ]);
  // Tell Bing, Yandex and other IndexNow engines straight away that this page changed.
  const key = env.INDEXNOW_KEY as string | undefined;
  if (key && g.collection !== 'settings') {
    const path = g.collection === 'properties' ? `/properties/${g.slug}` : `/locations/${g.slug}`;
    const ping = fetch('https://api.indexnow.org/indexnow', {
      method: 'POST',
      headers: { 'content-type': 'application/json; charset=utf-8' },
      body: JSON.stringify({ host: url.hostname, key, keyLocation: `${url.origin}/${key}.txt`, urlList: [`${url.origin}${path}`, `${url.origin}/properties`] }),
    }).catch(() => {});
    locals.runtime.ctx?.waitUntil?.(ping);
  }
  return json(200, { ok: true, slug: g.slug });
};

export const DELETE: APIRoute = async ({ request, url, locals, cookies }) => {
  const env = locals.runtime.env;
  const g = await guard(request, url, env, cookies.get(COOKIE)?.value);
  if (g instanceof Response) return g;
  if (g.collection === 'settings') return json(400, { error: 'Settings cannot be deleted' });
  if (g.collection === 'locations') {
    const used = await env.DB.prepare("SELECT slug FROM docs WHERE collection = 'properties' AND json_extract(data, '$.location') = ?").bind(g.slug).first<{ slug: string }>();
    if (used) return json(409, { error: `This location is used by the property "${used.slug}". Move that property first.` });
  }
  await env.DB.batch([env.DB.prepare('DELETE FROM docs WHERE collection = ? AND slug = ?').bind(g.collection, g.slug), bump(env.DB)]);
  return json(200, { ok: true });
};
