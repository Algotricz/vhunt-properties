<?php
// Live sitemap: includes properties and locations as soon as they're saved in /admin.
$x = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8');
$urls = [];
foreach (['/about', '/blog', '/contact', '/', '/land-price-calculator', '/locations', '/privacy-policy', '/properties/houses', '/properties', '/properties/land', '/sell-property', '/terms'] as $path) $urls[] = ['path' => $path];
foreach (properties() as $p) {
  $imgs = []; $seen = [];
  foreach (array_merge([cover_of($p)], $p['images']) as $i) {
    if (!$i || empty($i['src']) || isset($seen[$i['src']])) continue;
    $seen[$i['src']] = true;
    $imgs[] = ['loc' => abs_url($i['src']), 'title' => ($i['alt'] ?? '') ?: $p['title']];
  }
  $urls[] = ['path' => '/properties/' . $p['slug'], 'lastmod' => $p['updatedAt'] ?: $p['listedAt'], 'images' => $imgs];
}
foreach (locations() as $l) $urls[] = ['path' => '/locations/' . $l['slug']];
foreach (blog_posts(false) as $b) $urls[] = ['path' => '/blog/' . $b['id'], 'lastmod' => substr($b['updatedDate'] ?: $b['pubDate'], 0, 10)];
$body = '';
foreach ($urls as $u) {
  $body .= '<url><loc>' . abs_url($u['path']) . '</loc>' . (!empty($u['lastmod']) ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '') . '<changefreq>weekly</changefreq>';
  foreach ($u['images'] ?? [] as $i) $body .= '<image:image><image:loc>' . $x($i['loc']) . '</image:loc><image:title>' . $x($i['title']) . '</image:title></image:image>';
  $body .= '</url>';
}
header('Content-Type: application/xml');
header('Cache-Control: public, max-age=600');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . $body . '</urlset>';
