<?php
/**
 * Copies the live admin data from Cloudflare D1 into storage/content, so the PHP site starts with
 * exactly what is live today. On a computer signed in to Cloudflare (npx wrangler login), run:
 *   npx wrangler d1 execute vhunt --remote --json --command "SELECT collection, slug, data FROM docs" > d1.json
 *   php tools/import-d1.php d1.json
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$in = json_decode((string)@file_get_contents($argv[1] ?? ''), true);
$rows = $in[0]['results'] ?? null;
if (!is_array($rows)) { fwrite(STDERR, "Usage: php tools/import-d1.php d1.json (output of wrangler d1 execute --json)\n"); exit(1); }
$n = 0;
foreach ($rows as $r) {
  if (!in_array($r['collection'], ['properties', 'locations', 'settings'], true) || !preg_match('/^[a-z0-9-]+$/', $r['slug'])) continue;
  $data = json_decode($r['data'], true);
  if (!is_array($data)) continue;
  $dir = dirname(__DIR__) . '/storage/content/' . $r['collection'];
  if (!is_dir($dir)) mkdir($dir, 0775, true);
  file_put_contents("$dir/{$r['slug']}.json", json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
  $n++;
}
echo "Imported $n items into storage/content.\n";
