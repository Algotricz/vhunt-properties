<?php
/**
 * V Hunt Properties: shared helpers for the PHP site.
 * Content lives in storage/content/<collection>/<slug>.json (edited in /admin),
 * blog posts in storage/blog/*.md (edited by developers).
 */
declare(strict_types=1);

const SQFT_PER_CENT = 435.6;
define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('CONTENT_DIR', ROOT_DIR . '/storage/content');

/* ───────────── Config ───────────── */

function config(string $key, $default = null) {
  static $cfg = null;
  if ($cfg === null) {
    $file = APP_DIR . '/config.php';
    $cfg = is_file($file) ? (require $file) : [];
  }
  $v = $cfg[$key] ?? getenv($key);
  return ($v === false || $v === null || $v === '') ? $default : $v;
}

function site_url(): string {
  $u = config('SITE_URL');
  if (!$u) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $u = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
  }
  return rtrim($u, '/');
}
/** Absolute URL, like new URL(path, site).href */
function abs_url(?string $path): string {
  if ($path === null || $path === '') return site_url() . '/';
  if (preg_match('#^https?://#i', $path)) return $path;
  return site_url() . '/' . ltrim($path, '/');
}

/* ───────────── Escaping & numbers ───────────── */

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** JSON for <script type="application/ld+json">, safe inside HTML. */
function ld($data): string {
  return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
}

/** Number as JavaScript prints it (73, 1.5, 0.375). */
function jsnum($n): string {
  if ($n == floor((float)$n) && abs((float)$n) < 1e15) return (string)(int)$n;
  $s = json_encode((float)$n);
  return $s;
}

/** Number grouped the Indian way (1,75,50,000), up to $maxFrac decimals like toLocaleString('en-IN'). */
function en_in($n, int $maxFrac = 3): string {
  $n = (float)$n;
  $neg = $n < 0; $n = abs($n);
  $s = number_format($n, $maxFrac, '.', '');
  [$int, $frac] = array_pad(explode('.', $s), 2, '');
  $frac = rtrim($frac, '0');
  if (strlen($int) > 3) {
    $last3 = substr($int, -3);
    $rest = substr($int, 0, -3);
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    $int = $rest . ',' . $last3;
  }
  return ($neg ? '-' : '') . $int . ($frac !== '' ? '.' . $frac : '');
}

function trim3(float $x): string { return jsnum(round($x * 1000) / 1000); }

/** Indian-style short price: ₹65 lakh, ₹1.5 crore, ₹3.75 lakh */
function inr($n): string {
  if ($n === null) return 'Price on request';
  $n = (float)$n;
  if ($n >= 1e7) return '₹' . trim3($n / 1e7) . ' crore';
  if ($n >= 1e5) return '₹' . trim3($n / 1e5) . ' lakh';
  return '₹' . en_in($n);
}
function inr_full($n): string { return '₹' . en_in(round((float)$n), 0); }
function sqft($cents): string { return en_in(round((float)$cents * SQFT_PER_CENT * 10) / 10); }
function category_label(string $c): string {
  return ['land' => 'Land / Plot', 'house' => 'Independent House', 'commercial' => 'Commercial'][$c] ?? $c;
}
function price_label(array $p): string { return inr($p['priceTotal']) . ($p['priceConfirmed'] ? '' : '*'); }

/* ───────────── Content store ───────────── */

function read_collection(string $collection): array {
  $out = [];
  foreach (glob(CONTENT_DIR . '/' . $collection . '/*.json') ?: [] as $file) {
    $data = json_decode((string)file_get_contents($file), true);
    if (is_array($data)) $out[basename($file, '.json')] = $data;
  }
  ksort($out);
  return $out;
}

function list_of($v): array { return is_array($v) ? array_values(array_filter($v, fn($x) => $x !== null && $x !== '' && $x !== false)) : []; }
function num($v) { return ($v === '' || $v === null || !is_numeric($v)) ? null : $v + 0; }
function str_or_null($v) { return ($v === null || $v === '' || $v === false) ? null : (string)$v; }

function properties(): array {
  static $list = null;
  if ($list !== null) return $list;
  $list = [];
  foreach (read_collection('properties') as $slug => $d) {
    if (!empty($d['draft'])) continue;
    $p = $d;
    $p['slug'] = $slug;
    $p['priceTotal'] = num($d['priceTotal'] ?? null);
    $p['pricePerCent'] = num($d['pricePerCent'] ?? null);
    $p['sizeCents'] = num($d['sizeCents'] ?? null);
    $p['builtUpSqft'] = num($d['builtUpSqft'] ?? null);
    $p['bedrooms'] = num($d['bedrooms'] ?? null);
    $p['priceConfirmed'] = !empty($d['priceConfirmed']);
    $p['negotiable'] = !empty($d['negotiable']);
    $p['featured'] = !empty($d['featured']);
    $p['urgent'] = !empty($d['urgent']);
    foreach (['description', 'highlights', 'landmarks', 'idealFor', 'facts', 'keywords'] as $k) $p[$k] = list_of($d[$k] ?? []);
    $p['images'] = array_values(array_filter(list_of($d['images'] ?? []), fn($i) => is_array($i) && !empty($i['src'])));
    foreach (['cover', 'coverAlt', 'seoTitle', 'seoDescription', 'videoUrl', 'brochureUrl', 'priceNote', 'mapQuery'] as $k) $p[$k] = str_or_null($d[$k] ?? null);
    $p['availability'] = $d['availability'] ?? 'available';
    $p['category'] = $d['category'] ?? 'land';
    $p['locality'] = (string)($d['locality'] ?? '');
    $p['listedAt'] = substr((string)($d['listedAt'] ?? ''), 0, 10);
    $p['updatedAt'] = !empty($d['updatedAt']) ? substr((string)$d['updatedAt'], 0, 10) : null;
    $list[] = $p;
  }
  return $list;
}

function sort_latest(array $list): array {
  usort($list, fn($a, $b) => strcmp($b['listedAt'], $a['listedAt']));
  return $list;
}
function by_location(string $slug): array { return array_values(array_filter(properties(), fn($p) => ($p['location'] ?? '') === $slug)); }
function find_property(string $slug): ?array { foreach (properties() as $p) if ($p['slug'] === $slug) return $p; return null; }

function locations(): array {
  static $list = null;
  if ($list !== null) return $list;
  $list = [];
  foreach (read_collection('locations') as $slug => $d) {
    $l = $d;
    $l['slug'] = $slug;
    $l['intro'] = is_array($d['intro'] ?? null) ? $d['intro'] : [];
    $l['keywords'] = is_array($d['keywords'] ?? null) ? $d['keywords'] : [];
    $l['aliases'] = list_of($d['aliases'] ?? []);
    $l['nameTa'] = str_or_null($d['nameTa'] ?? null);
    $l['order'] = ((float)($d['order'] ?? 0)) ?: 99;
    $l['image'] = str_or_null($d['image'] ?? null);
    $l['imageAlt'] = str_or_null($d['imageAlt'] ?? null);
    $list[] = $l;
  }
  usort($list, fn($a, $b) => $a['order'] <=> $b['order']);
  return $list;
}
function get_location(?string $slug): ?array { foreach (locations() as $l) if ($l['slug'] === $slug) return $l; return null; }

function site(): array {
  static $s = null;
  if ($s !== null) return $s;
  $file = CONTENT_DIR . '/settings/site.json';
  $s = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
  $s['social'] = $s['social'] ?? [];
  $s['areaServed'] = ['Nagercoil', 'Palugal', 'Kiliyoor', 'Marthandam', 'Kanyakumari District', 'Tamil Nadu–Kerala border'];
  $s['defaultTitle'] = 'Plots & Land for Sale in Nagercoil, Kanyakumari | V Hunt Properties';
  $s['defaultDescription'] = 'Residential plots, land and independent houses for sale in Nagercoil, Marthandam and across Kanyakumari district. Prices per cent, real photos, site visits.';
  return $s;
}

/** Same as JavaScript encodeURIComponent. */
function enc_uri(string $s): string { return strtr(rawurlencode($s), ['%21' => '!', '%27' => "'", '%28' => '(', '%29' => ')', '%2A' => '*']); }
function wa_link(string $text): string { return 'https://wa.me/' . site()['whatsapp'] . '?text=' . enc_uri($text); }

const NAV = [
  ['/properties', 'Properties'], ['/locations', 'Locations'], ['/sell-property', 'Sell Property'],
  ['/land-price-calculator', 'Calculator'], ['/blog', 'Buyer Guide'], ['/about', 'About'], ['/contact', 'Contact'],
];

/* ───────────── Blog ───────────── */

/** Blog posts, newest first ($sorted = false keeps file-name order, as the sitemap and llms.txt use). */
function blog_posts(bool $sorted = true): array {
  static $posts = null;
  if ($posts !== null) return $sorted ? sort_posts($posts) : $posts;
  $posts = [];
  foreach (glob(ROOT_DIR . '/storage/blog/*.md') ?: [] as $file) {
    $raw = (string)file_get_contents($file);
    if (!preg_match('/^---\s*\n(.*?)\n---\s*\n(.*)$/s', $raw, $m)) continue;
    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
      if (!preg_match('/^(\w+):\s*(.*)$/', trim($line), $kv)) continue;
      $v = trim($kv[2]);
      if (preg_match('/^([\'"])(.*)\1$/s', $v, $q)) $v = str_replace("''", "'", $q[2]);
      $meta[$kv[1]] = $v;
    }
    if (($meta['draft'] ?? 'false') === 'true') continue;
    $posts[] = [
      'id' => basename($file, '.md'),
      'title' => $meta['title'] ?? '',
      'description' => $meta['description'] ?? '',
      'pubDate' => $meta['pubDate'] ?? '',
      'updatedDate' => $meta['updatedDate'] ?? null,
      'category' => $meta['category'] ?? 'Buyer guide',
      'readMinutes' => (int)($meta['readMinutes'] ?? 4),
      'body' => $m[2],
    ];
  }
  return $sorted ? sort_posts($posts) : $posts;
}
function sort_posts(array $posts): array { usort($posts, fn($a, $b) => strcmp($b['pubDate'], $a['pubDate'])); return $posts; }

/** Typographic quotes, as Markdown renderers do ("smartypants"). Runs on escaped text. */
function smart_quotes(string $t): string {
  $t = preg_replace('/(?<=[\p{L}\p{N}])&#039;/u', '’', $t);
  $t = preg_replace('/&#039;(?=[\p{L}\p{N}])/u', '‘', $t);
  $t = str_replace('&#039;', '’', $t);
  $t = preg_replace('/&quot;(?=\S)(.*?)(?<=\S)&quot;/u', '“$1”', $t);
  return $t;
}

function iso_datetime(string $date): string { return gmdate('Y-m-d\TH:i:s.000\Z', strtotime($date . ' UTC')); }
function date_long(string $iso): string { $t = strtotime($iso . ' UTC'); return gmdate('j', $t) . ' ' . gmdate('F', $t) . ' ' . gmdate('Y', $t); }
function date_short(string $iso): string { $t = strtotime($iso . ' UTC'); $m = gmdate('M', $t); return gmdate('j', $t) . ' ' . ($m === 'Sep' ? 'Sept' : $m) . ' ' . gmdate('Y', $t); }

/** Small Markdown renderer for blog posts: headings, paragraphs, lists, tables, quotes, bold, italic, links. */
function markdown(string $md): string {
  $inline = function (string $t): string {
    $t = smart_quotes(e($t));
    $t = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t);
    $t = preg_replace('/(?<![\*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/', '<em>$1</em>', $t);
    $t = preg_replace('/`([^`]+)`/', '<code>$1</code>', $t);
    $t = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', fn($m) => '<a href="' . $m[2] . '">' . $m[1] . '</a>', $t);
    return $t;
  };
  $lines = preg_split('/\r?\n/', trim($md));
  $html = []; $i = 0; $n = count($lines);
  while ($i < $n) {
    $line = $lines[$i];
    if (trim($line) === '') { $i++; continue; }
    if (preg_match('/^\s*(-{3,}|\*{3,})\s*$/', $line)) { $html[] = '<hr>'; $i++; continue; }
    if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $m)) {
      $lvl = strlen($m[1]); $text = trim($m[2]);
      $id = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text))), '-');
      $html[] = "<h$lvl id=\"$id\">" . $inline($text) . "</h$lvl>"; $i++; continue;
    }
    if (preg_match('/^\s*\|/', $line)) {
      $rows = [];
      while ($i < $n && preg_match('/^\s*\|/', $lines[$i])) { $rows[] = $lines[$i]; $i++; }
      $cells = fn($r) => array_map('trim', explode('|', trim(trim($r), '|')));
      $head = $cells($rows[0]);
      $body = array_slice($rows, 2);
      $t = '<table><thead><tr>' . implode('', array_map(fn($c) => '<th>' . $inline($c) . '</th>', $head)) . '</tr></thead><tbody>';
      foreach ($body as $r) $t .= '<tr>' . implode('', array_map(fn($c) => '<td>' . $inline($c) . '</td>', $cells($r))) . '</tr>';
      $html[] = $t . '</tbody></table>'; continue;
    }
    if (preg_match('/^\s*([-*]|\d+\.)\s+/', $line, $m)) {
      $ordered = is_numeric(rtrim($m[1], '.'));
      $items = [];
      while ($i < $n && preg_match('/^\s*([-*]|\d+\.)\s+(.*)$/', $lines[$i], $mm)) { $items[] = $mm[2]; $i++; }
      $tag = $ordered ? 'ol' : 'ul';
      $html[] = "<$tag>\n" . implode("\n", array_map(fn($x) => '<li>' . $inline($x) . '</li>', $items)) . "\n</$tag>"; continue;
    }
    if (preg_match('/^>\s?(.*)$/', $line)) {
      $q = [];
      while ($i < $n && preg_match('/^>\s?(.*)$/', $lines[$i], $mm)) { $q[] = $mm[1]; $i++; }
      $html[] = "<blockquote>\n<p>" . $inline(implode(' ', $q)) . "</p>\n</blockquote>"; continue;
    }
    $para = [];
    while ($i < $n && trim($lines[$i]) !== '' && !preg_match('/^(#{1,6}\s|\s*\||\s*([-*]|\d+\.)\s+|>|\s*-{3,}\s*$)/', $lines[$i])) { $para[] = trim($lines[$i]); $i++; }
    $html[] = '<p>' . $inline(implode("\n", $para)) . '</p>';
  }
  return implode("\n", $html);
}

/* ───────────── SEO helpers (answers built only from admin data) ───────────── */

function join_and(array $xs): string { return count($xs) <= 1 ? implode('', $xs) : implode(', ', array_slice($xs, 0, -1)) . ' and ' . end($xs); }
function kind_of(array $p): string { return $p['category'] === 'house' ? 'house' : ($p['category'] === 'commercial' ? 'property' : 'land'); }

function price_sentence(array $p): string {
  $neg = $p['negotiable'] ? ', negotiable' : '';
  if (!$p['priceConfirmed'] && !$p['priceTotal'] && !$p['pricePerCent']) return 'Price on request — call ' . site()['phoneDisplay'] . '.';
  $parts = [];
  if ($p['priceTotal']) $parts[] = inr($p['priceTotal']) . ' in total';
  if ($p['pricePerCent']) $parts[] = inr($p['pricePerCent']) . ' per cent';
  $s = 'The asking price is ' . implode(' (', $parts) . (count($parts) > 1 ? ')' : '') . $neg . '.';
  if (!$p['priceTotal'] && $p['pricePerCent'] && $p['sizeCents']) $s .= ' For ' . jsnum($p['sizeCents']) . ' cents that works out to about ' . inr($p['pricePerCent'] * $p['sizeCents']) . '.';
  if (!$p['priceConfirmed'] || $p['priceNote']) $s .= ' ' . preg_replace('/[.\s]*$/', '.', $p['priceNote'] ?: 'Please call to confirm the latest price');
  return $s;
}

function where_of(array $p, ?array $loc): string {
  return implode(', ', array_filter([$p['locality'], ($loc && $loc['name'] && strpos($p['locality'], $loc['name']) === false) ? $loc['name'] : '']));
}

function property_answer(array $p, ?array $loc): string {
  $where = where_of($p, $loc);
  $size = implode(', ', array_filter([
    $p['sizeCents'] ? jsnum($p['sizeCents']) . ' cents (' . sqft($p['sizeCents']) . ' sq. ft.)' : '',
    $p['bedrooms'] ? jsnum($p['bedrooms']) . ' bedrooms' : '',
    $p['builtUpSqft'] ? en_in($p['builtUpSqft']) . ' sq. ft. built-up' : '',
  ]));
  $status = $p['availability'] === 'available' ? 'for sale' : ($p['availability'] === 'reserved' ? '(reserved)' : '(sold)');
  return $p['title'] . ' is ' . ($p['category'] === 'house' ? 'an independent house' : 'residential land') . " $status in $where, Kanyakumari district, Tamil Nadu" . ($size ? " — $size" : '') . '. ' . price_sentence($p) . ' Property ID: ' . $p['id'] . ', listed by ' . site()['name'] . '.';
}

function property_faqs(array $p, ?array $loc): array {
  $k = kind_of($p);
  $ph = site()['phoneDisplay'];
  $out = [['q' => "What is the price of this $k in " . ($loc['name'] ?? $p['locality']) . '?', 'a' => price_sentence($p)]];
  if ($p['sizeCents'] || $p['builtUpSqft']) {
    $bits = array_values(array_filter([
      $p['sizeCents'] ? jsnum($p['sizeCents']) . ' cents of land (' . sqft($p['sizeCents']) . ' sq. ft.)' : null,
      $p['builtUpSqft'] ? en_in($p['builtUpSqft']) . ' sq. ft. of built-up area' : null,
      $p['bedrooms'] ? jsnum($p['bedrooms']) . ' bedrooms' : null,
    ]));
    $out[] = ['q' => "How big is the $k?", 'a' => 'It has ' . join_and($bits) . '. 1 cent = 435.6 sq. ft.'];
  }
  $out[] = ['q' => 'Where exactly is it located?', 'a' => where_of($p, $loc) . ', Kanyakumari district, Tamil Nadu.' . ($p['landmarks'] ? ' Nearby: ' . join_and($p['landmarks']) . '.' : '') . ' The exact location is shared before your site visit.'];
  $out[] = ['q' => 'Is it still available?', 'a' => $p['availability'] === 'available'
    ? 'Yes, it is available (listing updated ' . date_long($p['updatedAt'] ?: $p['listedAt']) . "). Call $ph to confirm before visiting."
    : ($p['availability'] === 'reserved' ? 'It is currently reserved. Ask us about similar properties.' : 'It has been sold. Ask us about similar properties.')];
  if ($p['idealFor']) $out[] = ['q' => "Who is this $k suitable for?", 'a' => 'It is a good fit for buyers looking for: ' . strtolower(implode(', ', $p['idealFor'])) . '.'];
  $out[] = ['q' => 'How do I book a site visit?', 'a' => "Use the \"Book a site visit\" form on this page, call $ph or WhatsApp us with property ID {$p['id']}. We arrange a visit at a time that suits you."];
  $out[] = ['q' => 'Can I see the property documents?', 'a' => 'Yes. The documents available for this property are shared once you enquire. Please have them checked by your own advocate before paying any advance.'];
  return $out;
}

function location_faqs(array $l, array $items): array {
  $s = site(); $out = [];
  $live = array_values(array_filter($items, fn($p) => $p['availability'] === 'available'));
  $land = count(array_filter($live, fn($p) => $p['category'] === 'land'));
  $houses = count(array_filter($live, fn($p) => $p['category'] === 'house'));
  $out[] = ['q' => "Is there land or a house for sale in {$l['name']}?", 'a' => $live
    ? 'Yes. We currently have ' . implode(' and ', array_filter([$land ? "$land land / plot listing" . ($land > 1 ? 's' : '') : '', $houses ? "$houses house" . ($houses > 1 ? 's' : '') : ''])) . " in {$l['name']}. New listings are added regularly."
    : "We don't have a listing in {$l['name']} right now. Share your requirement and we'll call you when one comes up."];
  $perCent = array_values(array_filter(array_map(fn($p) => $p['pricePerCent'], $live)));
  if ($perCent) {
    $lo = min($perCent); $hi = max($perCent);
    $out[] = ['q' => "What is the price of land per cent in {$l['name']}?", 'a' => "Our current listings in {$l['name']} are priced " . ($lo == $hi ? 'at ' . inr($lo) : 'from ' . inr($lo) . ' to ' . inr($hi)) . ' per cent (asking prices, usually negotiable). Prices vary with road access, frontage, plot shape and distance from the main road.'];
  }
  $out[] = ['q' => "How can I sell my land or house in {$l['name']}?", 'a' => "List it with {$s['name']}: share the location, size and expected price on our \"Sell property\" page, by phone ({$s['phoneDisplay']}) or on WhatsApp. We review the property, publish a clear listing and promote it to buyers online."];
  $out[] = ['q' => "How do I visit a property in {$l['name']}?", 'a' => "Book a site visit online or call {$s['phoneDisplay']}. We arrange the visit and walk the property with you."];
  return $out;
}

const SELLER_FAQS = [
  ['q' => 'How do I sell my land in Kanyakumari district?', 'a' => 'Share the location, land size, expected price and a few photos with V Hunt Properties through the Sell property form, a call or WhatsApp. We review the details, create a listing page with clear information and promote it to buyers on our website, Instagram, Facebook and Google.'],
  ['q' => 'Which areas do you sell property in?', 'a' => 'Nagercoil, Palugal, Kiliyoor, Marthandam and other parts of Kanyakumari district, including the Tamil Nadu–Kerala border near Parassala.'],
  ['q' => 'What documents do I need to sell land in Tamil Nadu?', 'a' => 'Buyers usually ask for the sale deed, parent (earlier) documents, patta, an encumbrance certificate (EC), recent tax receipts and the owners’ ID proof. Keeping these ready speeds up a sale. Your advocate can confirm exactly what is needed for your property.'],
  ['q' => 'How do you find buyers for my property?', 'a' => 'Each property gets its own page on our website, plus posts on Instagram and Facebook, targeted ads and direct calls to buyers who have registered their requirement with us. We handle enquiries and arrange site visits.'],
  ['q' => 'How long does it take to sell?', 'a' => 'It depends on the price, location, road access and how ready the documents are. Realistic pricing and complete documents usually lead to faster sales.'],
  ['q' => 'What does it cost to list my property?', 'a' => 'We explain our terms when we review your property. Call or WhatsApp us to discuss.'],
];

function faq_schema(array $faqs): array {
  return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
}
function breadcrumbs(array $items): array {
  $all = array_merge([['label' => 'Home', 'href' => '/']], $items);
  $list = [];
  foreach ($all as $i => $it) $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['label'], 'item' => abs_url($it['href'])];
  return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function auto_alt(array $p): string { return $p['title'] . ' — ' . ($p['category'] === 'house' ? 'house' : 'land') . ' for sale in ' . $p['locality'] . ', Kanyakumari'; }
function cover_of(array $p): ?array {
  if ($p['cover']) return ['src' => $p['cover'], 'alt' => $p['coverAlt'] ?: auto_alt($p)];
  $f = $p['images'][0] ?? null;
  return $f ? ['src' => $f['src'], 'alt' => ($f['alt'] ?? '') ?: auto_alt($p)] : null;
}
function gallery_of(array $p): array {
  if ($p['images']) { $out = []; foreach ($p['images'] as $n => $i) $out[] = ['src' => $i['src'], 'alt' => ($i['alt'] ?? '') ?: auto_alt($p) . ' — photo ' . ($n + 1)]; return $out; }
  $c = cover_of($p);
  return $c ? [$c] : [];
}

function price_short(array $p): string { return $p['priceTotal'] ? inr($p['priceTotal']) : ($p['pricePerCent'] ? inr($p['pricePerCent']) . '/cent' : 'Price on Request'); }
function cents_word($n): string { return jsnum($n) . ' Cent' . ($n == 1 ? '' : 's'); }

function auto_title(array $p): string {
  $place = trim(explode(',', $p['locality'])[0]);
  $what = $p['category'] === 'house'
    ? ($p['bedrooms'] ? jsnum($p['bedrooms']) . ' BHK ' : '') . 'Independent House'
    : ($p['category'] === 'commercial' ? ($p['sizeCents'] ? cents_word($p['sizeCents']) . ' ' : '') . 'Commercial Land' : ($p['sizeCents'] ? cents_word($p['sizeCents']) . ' ' : '') . 'Residential Plot');
  return "$what for Sale in $place, Kanyakumari | " . price_short($p);
}

function auto_description(array $p, ?array $loc): string {
  $size = implode(', ', array_filter([$p['sizeCents'] ? jsnum($p['sizeCents']) . ' cents (' . sqft($p['sizeCents']) . ' sq. ft.)' : '', $p['bedrooms'] ? jsnum($p['bedrooms']) . ' bedrooms' : '']));
  $price = $p['pricePerCent'] ? inr($p['pricePerCent']) . ' per cent' : ($p['priceTotal'] ? inr($p['priceTotal']) : 'price on request');
  $near = implode(' & ', array_slice($p['landmarks'], 0, 2));
  $parts = array_values(array_filter([
    ($p['category'] === 'house' ? 'House' : 'Land') . ' for sale in ' . where_of($p, $loc) . ", Kanyakumari: $size" . ($size ? ', ' : '') . $price . ($p['negotiable'] ? ' (negotiable)' : '') . '.',
    $near ? "Near $near." : '',
    'Book a site visit.',
    $p['id'] . '.',
  ]));
  $out = '';
  foreach ($parts as $part) if (mb_strlen(trim($out . ' ' . $part)) <= 158) $out = trim($out . ' ' . $part);
  return $out;
}

/* ───────────── Output ───────────── */

function not_found(): void {
  http_response_code(404);
  require APP_DIR . '/views/pages/404.php';
  exit;
}
