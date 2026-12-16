<?php
// /llms-full.txt — every current listing in full, as plain text for AI assistants.
$s = site();
$live = sort_latest(array_values(array_filter(properties(), fn($p) => $p['availability'] !== 'sold')));
$blocks = array_map(function ($p) {
  $loc = get_location($p['location'] ?? null);
  return '## ' . $p['title'] . "\nURL: " . abs_url('/properties/' . $p['slug']) . "\nProperty ID: {$p['id']} | Type: " . category_label($p['category']) . " | Status: {$p['availability']} | Listed: {$p['listedAt']}" . ($p['updatedAt'] ? " | Updated: {$p['updatedAt']}" : '') . "\n\n"
    . property_answer($p, $loc) . "\n\n" . implode("\n\n", $p['description']) . "\n\nDetails:\n" . implode("\n", array_map(fn($f) => '- ' . ($f['label'] ?? '') . ': ' . ($f['value'] ?? ''), $p['facts'])) . "\n"
    . ($p['highlights'] ? "\nHighlights:\n" . implode("\n", array_map(fn($h) => "- $h", $p['highlights'])) : '') . "\n"
    . ($p['landmarks'] ? "\nNearby: " . implode('; ', $p['landmarks']) : '') . "\n\nQ&A:\n"
    . implode("\n", array_map(fn($f) => "Q: {$f['q']}\nA: {$f['a']}", property_faqs($p, $loc))) . "\n";
}, $live);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=600');
echo "# {$s['name']} — all current listings\nReal estate in Kanyakumari district, Tamil Nadu, India. Call or WhatsApp {$s['phoneDisplay']} to enquire or book a site visit.\nPrices are asking prices in Indian rupees (1 lakh = 100,000; 1 crore = 10,000,000). 1 cent = 435.6 sq. ft.\n\n" . implode("\n---\n\n", $blocks);
