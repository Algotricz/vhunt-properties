-- Content edited in /admin. Each row is one JSON document, in the same shape the
-- old src/content/*.json files used. collection: properties | locations | settings
CREATE TABLE IF NOT EXISTS docs (
  collection TEXT NOT NULL,
  slug TEXT NOT NULL,
  data TEXT NOT NULL,
  updated_at TEXT NOT NULL DEFAULT (datetime('now')),
  PRIMARY KEY (collection, slug)
);

-- meta.version changes on every save; the site reloads its data when it changes.
CREATE TABLE IF NOT EXISTS meta (
  key TEXT PRIMARY KEY,
  value TEXT NOT NULL
);
