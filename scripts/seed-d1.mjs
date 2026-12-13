// Copies the JSON content in src/content/{properties,locations,settings} into a SQL file
// for D1. Existing rows are kept (INSERT OR IGNORE), so running it again never overwrites
// changes made in /admin.
//   node scripts/seed-d1.mjs && npx wrangler d1 execute vhunt --remote --file=seed.sql
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('../src/content/', import.meta.url).pathname;
const q = (s) => `'${String(s).replace(/'/g, "''")}'`;
const rows = [];

for (const collection of ['properties', 'locations', 'settings']) {
  for (const file of readdirSync(join(root, collection)).filter((f) => f.endsWith('.json'))) {
    const data = JSON.parse(readFileSync(join(root, collection, file), 'utf8'));
    rows.push(`INSERT OR IGNORE INTO docs (collection, slug, data) VALUES (${q(collection)}, ${q(file.replace(/\.json$/, ''))}, ${q(JSON.stringify(data))});`);
  }
}
rows.push(`INSERT INTO meta (key, value) VALUES ('version', ${q(Date.now())}) ON CONFLICT(key) DO UPDATE SET value = excluded.value;`);
writeFileSync('seed.sql', rows.join('\n') + '\n');
console.log(`seed.sql written (${rows.length - 1} documents)`);
