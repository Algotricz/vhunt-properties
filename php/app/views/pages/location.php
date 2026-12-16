<?php
// Rendered on request from the live data, so new locations work without a rebuild.
$l = get_location($slug);
if (!$l) not_found();
$s = site();
$items = sort_latest(by_location($l['slug']));
$others = array_values(array_filter(locations(), fn($x) => $x['slug'] !== $l['slug']));
$faqs = location_faqs($l, $items);
$pageUrl = abs_url('/locations/' . $l['slug']);
$place = [
  '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $l['headline'] ?? '', 'url' => $pageUrl,
  'about' => ['@type' => 'Place', 'name' => $l['name'], 'alternateName' => array_values(array_filter(array_merge([$l['nameTa']], $l['aliases']))), 'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => 'Kanyakumari district, Tamil Nadu, India']],
  'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(fn($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => abs_url('/properties/' . $p['slug']), 'name' => $p['title']], $items, array_keys($items))],
];
$aka = $l['aliases'] ? '<p class="aka">Also spelt ' . e(implode(', ', $l['aliases'])) . '</p>' : '';
ob_start();
?>
<?= $l['image'] ? '<div class="container loc-hero"><img src="' . e($l['image']) . '" alt="' . e($l['imageAlt'] ?: $l['name']) . '" width="1600" height="700" fetchpriority="high" decoding="async"></div>' : '' ?>
<section class="section"> <div class="container"> <div class="section-head"> <h2><?= e($items ? "Properties in {$l['name']}" : "Looking in {$l['name']}?") ?></h2> <p><?= e($l['intro'][1] ?? '') ?></p> </div> <?php if ($items): ?><div class="grid grid--3"><?php foreach ($items as $i => $p) echo property_card($p, $i); ?></div><?php else: ?><div class="card req"> <div> <h3>Register your requirement for <?= e($l['name']) ?></h3> <p class="muted">Tell us your budget and plot size. We'll call you as soon as a matching property is available.</p> </div> <?= lead_form('enquiry', null, false, 'loc-form', 'Notify me') ?> </div><?php endif; ?> </div> </section>
<section class="section section--soft"> <div class="container sell-loc"> <div> <p class="eyebrow">For owners in <?= e($l['name']) ?></p> <h2>Selling land or a house in <?= e($l['name']) ?>?</h2> <p>List it with <?= e($s['name']) ?>. We create a clear listing page, promote it to buyers on Google, Instagram and Facebook, and handle enquiries and site visits.</p> </div> <div class="sell-loc__cta"> <a class="btn btn--gold" href="/sell-property" data-track="cta_sell">List your property<?= icon('arrow', 16) ?></a> <a class="btn btn--ghost" href="<?= e(wa_link("Hi V Hunt Properties, I want to sell my property in {$l['name']}. Details: ")) ?>" target="_blank" rel="noopener" data-track="whatsapp_click"><?= icon('chat') ?>WhatsApp us</a> </div> </div> </section>
<section class="section"> <div class="container narrow"><?= faq_block($faqs, "Buying and selling property in {$l['name']}", 'Quick answers', 'location-faq') ?></div> </section>
<section class="section section--white"> <div class="container"> <p class="eyebrow">Nearby areas</p> <div class="others"> <?php foreach ($others as $o) echo '<a href="/locations/' . e($o['slug']) . '">' . icon('pin', 16) . e($o['name']) . icon('arrow', 16) . '</a>'; ?> <a href="/properties"><?= icon('search', 16) ?>All properties<?= icon('arrow', 16) ?></a> </div> </div> </section>
<?php
$img = $l['image'] ?: (($items[0] ?? null) ? (cover_of($items[0])['src'] ?? null) : null);
render_page([
  'title' => $l['seoTitle'] ?? $l['name'], 'description' => $l['seoDescription'] ?? null, 'image' => $img,
  'schema' => [$place, faq_schema($faqs), breadcrumbs([['label' => 'Locations', 'href' => '/locations'], ['label' => $l['name'], 'href' => '/locations/' . $l['slug']]])],
  'scripts' => $items ? [] : [FORMS_JS],
], page_hero($l['headline'] ?? $l['name'], $l['intro'][0] ?? null, [['label' => 'Locations', 'href' => '/locations'], ['label' => $l['name']]], implode(' · ', array_filter([$l['name'], $l['nameTa'], 'Kanyakumari district'])), $aka) . ' ' . ob_get_clean());
