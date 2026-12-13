/**
 * Live content from Cloudflare D1 (edited in /admin).
 * Each request checks one small row (meta.version). Only when an admin has saved
 * something since the last check does it reload all documents and swap them into
 * src/data/*. If D1 isn't set up or hasn't been seeded, the JSON files are used.
 */
import { setProperties } from '../data/properties';
import { setLocations } from '../data/locations';
import { setSettings } from '../data/site';

let loadedVersion: string | null = null;

export async function syncContent(db: D1Database | undefined) {
  if (!db) return;
  try {
    const row = await db.prepare("SELECT value FROM meta WHERE key = 'version'").first<{ value: string }>();
    if (!row || row.value === loadedVersion) return;
    const { results } = await db.prepare('SELECT collection, slug, data FROM docs').all<{ collection: string; slug: string; data: string }>();
    const by = (c: string) => results.filter((r) => r.collection === c).map((r) => [r.slug, JSON.parse(r.data)] as [string, any]);
    setProperties(by('properties'));
    setLocations(by('locations'));
    const site = by('settings').find(([slug]) => slug === 'site');
    if (site) setSettings(site[1]);
    loadedVersion = row.value;
  } catch (err) {
    console.error('content-store: could not load from D1, using bundled content', err);
  }
}
