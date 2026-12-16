<?php
// /llms.txt — a plain-text map of the site for AI assistants (llmstxt.org format). Built live from the admin data.
$s = site();
$live = sort_latest(array_values(array_filter(properties(), fn($p) => $p['availability'] !== 'sold')));
$price = fn($p) => implode(', ', array_filter([$p['priceTotal'] ? inr($p['priceTotal']) : '', $p['pricePerCent'] ? inr($p['pricePerCent']) . '/cent' : ''])) ?: 'price on request';
$area = implode(', ', $s['areaServed']);
$props = implode("\n", array_map(fn($p) => '- [' . $p['title'] . '](' . abs_url('/properties/' . $p['slug']) . '): ' . $p['id'] . ', ' . (get_location($p['location'] ?? null)['name'] ?? $p['locality']) . ', ' . ($p['sizeCents'] ? jsnum($p['sizeCents']) . ' cents, ' : '') . ($p['bedrooms'] ? jsnum($p['bedrooms']) . ' bedrooms, ' : '') . $price($p) . ($p['negotiable'] ? ' (negotiable)' : ''), $live));
$locs = implode("\n", array_map(function ($l) { $aka = array_values(array_filter(array_merge([$l['nameTa']], $l['aliases']))); return '- [' . ($l['headline'] ?? '') . '](' . abs_url('/locations/' . $l['slug']) . ')' . ($aka ? ' (also: ' . implode(', ', $aka) . ')' : '') . ': ' . ($l['intro'][0] ?? ''); }, locations()));
$posts = implode("\n", array_map(fn($b) => '- [' . $b['title'] . '](' . abs_url('/blog/' . $b['id']) . '): ' . $b['description'], blog_posts(false)));
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=600');
echo "# {$s['name']}

> {$s['name']} ({$s['tagline']}) is a real estate service in Kanyakumari (Kanniyakumari) district, Tamil Nadu, India. It lists residential land, plots and independent houses for sale in $area, arranges site visits for buyers, and markets properties for owners who want to sell. Phone/WhatsApp: {$s['phoneDisplay']}. Languages: Tamil, English, Malayalam.

Key facts:
- Business type: real estate agent / property marketing (buy and sell land and houses)
- Based in: {$s['address']}
- Service area: $area
- Contact: {$s['phoneDisplay']} (call or WhatsApp), {$s['email']}
- Hours: {$s['hours']}
- Land in this region is measured in cents: 1 cent = 435.6 sq. ft.
- Full details of every listing: " . abs_url('/llms-full.txt') . "

## Properties for sale
$props

## Locations
$locs

## For property owners
- [Sell your land or house](" . abs_url('/sell-property') . "): list a property in Kanyakumari district with {$s['name']}

## Guides
$posts
- [Land price calculator](" . abs_url('/land-price-calculator') . "): price per cent × cents, and cents to sq. ft.

## Company
- [About {$s['name']}](" . abs_url('/about') . ")
- [Contact and site visits](" . abs_url('/contact') . ")
";
