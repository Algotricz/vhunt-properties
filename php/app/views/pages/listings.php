<?php
$items = $category ? array_values(array_filter(properties(), fn($p) => $p['category'] === $category)) : properties();
$itemList = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => array_map(fn($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => abs_url('/properties/' . $p['slug']), 'name' => $p['title']], $items, array_keys($items))];
if ($category === 'land') {
  $o = ['title' => 'Plots & Land for Sale in Nagercoil, Kanyakumari | Price per Cent', 'description' => 'Residential land and plots for sale in Nagercoil, Palugal and Kanyakumari district. Prices per cent, plot sizes and landmarks. Book a site visit.', 'hero' => ['Residential plots & land for sale in Kanyakumari', 'Plots for your own home or long-term investment — priced per cent, with sizes in square feet.'], 'crumb' => ['Land', '/properties/land', 'Land & plots']];
} elseif ($category === 'house') {
  $o = ['title' => 'Independent House for Sale in Nagercoil & Kanyakumari | V Hunt', 'description' => 'Independent houses for sale in Kiliyoor and across Kanyakumari district. See bedrooms, plot size and built-up area, then book a site visit.', 'hero' => ['Independent houses for sale in Kanyakumari', 'Ready homes with land across Kanyakumari district.'], 'crumb' => ['Houses', '/properties/houses']];
} else {
  $o = ['title' => 'Property for Sale in Kanyakumari & Nagercoil | Plots, Land, Houses', 'description' => 'Browse land, residential plots and independent houses for sale in Nagercoil, Palugal, Kiliyoor and across Kanyakumari district. Filter by location, budget and size.', 'hero' => ['Property for sale in Kanyakumari & Nagercoil', 'Land, plots and houses with confirmed details. No registration needed — filter, compare and book a site visit.'], 'crumb' => null];
}
$crumbs = $o['crumb'] ? [['label' => 'Properties', 'href' => '/properties'], ['label' => $o['crumb'][2] ?? $o['crumb'][0]]] : [['label' => 'Properties']];
$bc = $o['crumb'] ? [['label' => 'Properties', 'href' => '/properties'], ['label' => $o['crumb'][0], 'href' => $o['crumb'][1]]] : [['label' => 'Properties', 'href' => '/properties']];
render_page([
  'title' => $o['title'], 'description' => $o['description'],
  'schema' => [breadcrumbs($bc), $itemList],
  'scripts' => ['listings'],
], page_hero($o['hero'][0], $o['hero'][1], $crumbs) . ' ' . listings($category) . ' ' . cta_band("Can't find the right property?"));
