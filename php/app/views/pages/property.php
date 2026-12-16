<?php
// Rendered on request from the live data, so new listings work without a rebuild.
$p = find_property($slug);
if (!$p) not_found();
$s = site();
$loc = get_location($p['location'] ?? null) ?? ['slug' => $p['location'] ?? '', 'name' => $p['locality']];
$cover = cover_of($p);
$gallery = gallery_of($p);
$url = abs_url('/properties/' . $p['slug']);
$catHref = $p['category'] === 'house' ? '/properties/houses' : '/properties/land';
$catName = $p['category'] === 'house' ? 'Houses' : 'Land';
$waText = "Hi V Hunt Properties, I'm interested in {$p['id']} – {$p['title']}. Please share more details.\n$url";
$similar = array_values(array_filter(properties(), fn($x) => $x['id'] !== $p['id']));
usort($similar, fn($a, $b) => (int)($b['category'] === $p['category']) - (int)($a['category'] === $p['category']));
$similar = array_slice($similar, 0, 3);

$stats = array_values(array_filter([
  $p['sizeCents'] ? ['area', 'Land area', jsnum($p['sizeCents']) . ' cents', sqft($p['sizeCents']) . ' sq. ft.'] : null,
  $p['pricePerCent'] ? ['calc', 'Price per cent', inr($p['pricePerCent']), $p['negotiable'] ? 'Negotiable' : ''] : null,
  $p['bedrooms'] ? ['bed', 'Bedrooms', jsnum($p['bedrooms']), 'Attached bathrooms'] : null,
  $p['builtUpSqft'] ? ['ruler', 'Built-up area', en_in($p['builtUpSqft']) . ' sq. ft.', ''] : null,
]));

$images = array_values(array_unique(array_filter(array_merge([$cover['src'] ?? null], array_map(fn($i) => $i['src'], $p['images'])))));
$about = ['@type' => $p['category'] === 'house' ? 'SingleFamilyResidence' : 'Place', 'name' => $p['title'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $p['locality'], 'addressRegion' => 'Tamil Nadu', 'addressCountry' => 'IN']];
if ($p['bedrooms']) $about['numberOfRooms'] = $p['bedrooms'];
if ($p['builtUpSqft']) $about['floorSize'] = ['@type' => 'QuantitativeValue', 'value' => $p['builtUpSqft'], 'unitCode' => 'FTK'];
$listing = ['@context' => 'https://schema.org', '@type' => 'RealEstateListing', 'name' => $p['title'], 'description' => $p['summary'] ?? '', 'url' => $url, 'datePosted' => $p['listedAt'], 'identifier' => $p['id']];
if ($images) $listing['image'] = array_map('abs_url', $images);
$listing['about'] = $about;
if ($p['priceConfirmed'] && $p['priceTotal']) $listing['offers'] = ['@type' => 'Offer', 'price' => $p['priceTotal'], 'priceCurrency' => 'INR', 'availability' => $p['availability'] === 'available' ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut', 'seller' => ['@id' => abs_url('/#org')]];
$answer = property_answer($p, $loc);
$faqs = property_faqs($p, $loc);
$updated = $p['updatedAt'] ?: $p['listedAt'];
$seoTitle = $p['seoTitle'] ?: auto_title($p);
$seoDesc = $p['seoDescription'] ?: auto_description($p, $loc);
$listing['dateModified'] = $updated;
$listing['mainEntityOfPage'] = $url;
$mapSrc = $p['mapQuery'] ? 'https://maps.google.com/maps?q=' . enc_uri($p['mapQuery']) . '&z=15&output=embed' : null;
$n = count($gallery);
ob_start();
?>
<section class="pd-top"> <div class="container"> <nav aria-label="Breadcrumb"> <ol class="crumbs crumbs--dark"> <li><a href="/">Home</a></li> <li><a href="/properties">Properties</a></li> <li><a href="<?= $catHref ?>"><?= $catName ?></a></li> <li aria-current="page"><?= e($p['id']) ?></li> </ol> </nav> <div class="pd-title"> <div> <div class="pd-tags"> <span class="badge badge--navy"><?= e($p['id']) ?></span> <span class="badge badge--success"><span class="dot"></span><?= $p['availability'] === 'available' ? 'Available' : e($p['availability']) ?></span> <?= $p['urgent'] ? '<span class="badge badge--gold">Priority sale</span>' : '' ?> <span class="badge"><?= e(category_label($p['category'])) ?></span> </div> <h1><?= e($p['title']) ?></h1> <p class="pd-loc"><?= icon('pin', 18) ?><?= e($p['locality']) ?> · <a href="/locations/<?= e($loc['slug']) ?>">More in <?= e($loc['name']) ?></a></p> </div> <div class="pd-price"> <strong><?= e(price_label($p)) ?></strong> <span><?= e($p['priceConfirmed'] ? ($p['pricePerCent'] ? inr_full($p['priceTotal']) . ' total' : 'Total asking price') : (string)$p['priceNote']) ?><?= $p['negotiable'] ? ' · Negotiable' : '' ?></span> </div> </div> </div> </section>
<section class="container gallery" data-gallery> <button class="gallery__main" type="button" data-open="0" aria-label="View photos"<?= $n === 0 ? ' disabled' : '' ?>><?= property_media($p, true, 0, '', 'hero', 'gallery') ?></button> <?php if ($n > 1): ?><div class="gallery__thumbs"> <?php foreach (array_slice($gallery, 1, 4) as $i => $_): ?><button type="button" data-open="<?= $i + 1 ?>" aria-label="View photo <?= $i + 2 ?>"> <?= property_media($p, false, $i + 1, '', 'thumb', 'gallery') ?> <?= ($i === 3 && $n > 5) ? '<span class="gallery__more">+' . ($n - 5) . ' more</span>' : '' ?> </button><?php endforeach; ?> </div><?php endif; ?> <div class="gallery__tools"> <?= $n > 0 ? '<button class="btn btn--sm btn--white" type="button" data-open="0">' . icon('grid', 16) . $n . ' photo' . ($n === 1 ? '' : 's') . '</button>' : '' ?> <button class="btn btn--sm btn--white" type="button" data-share data-title="<?= e($p['title']) ?>"><?= icon('share', 16) ?>Share</button> </div> </section>
<?php if ($n > 0): ?><dialog class="lb" data-lightbox aria-label="<?= e($p['title']) ?> photos"> <div class="lb__bar"> <span data-lb-count>1 / <?= $n ?></span> <button type="button" class="lb__x" data-lb-close aria-label="Close"><?= icon('close', 22) ?></button> </div> <div class="lb__stage"> <button type="button" class="lb__nav" data-lb-prev aria-label="Previous photo"><?= icon('arrow', 22) ?></button> <figure> <img data-lb-img src="<?= e($gallery[0]['src']) ?>" alt="<?= e($gallery[0]['alt']) ?>"> <figcaption data-lb-cap><?= e($gallery[0]['alt']) ?></figcaption> </figure> <button type="button" class="lb__nav lb__nav--next" data-lb-next aria-label="Next photo"><?= icon('arrow', 22) ?></button> </div> <script type="application/json" data-lb-data><?= ld($gallery) ?></script> </dialog><?php endif; ?>
<div class="container pd"> <div class="pd__main"> <div class="answer" data-speakable> <p><strong>In short:</strong> <?= e($answer) ?></p> <p class="answer__meta">Updated <time datetime="<?= e($updated) ?>"><?= e(date_long($updated)) ?></time> · Listed by <?= e($s['name']) ?></p> </div> <div class="stats"> <?php foreach ($stats as [$ic, $label, $value, $sub]): ?><div class="stat"><?= icon($ic, 22) ?><span><?= e($label) ?></span><strong><?= e($value) ?></strong><?= $sub ? '<small>' . e($sub) . '</small>' : '' ?></div><?php endforeach; ?> </div>
<section class="blk"> <h2>About this property</h2> <?php foreach ($p['description'] as $d) echo '<p>' . e($d) . '</p>'; ?> </section>
<section class="blk"> <h2>Highlights</h2> <ul class="ticks"><?php foreach ($p['highlights'] as $h) echo '<li>' . icon('check', 18) . e($h) . '</li>'; ?></ul> </section>
<?php if ($p['facts']): ?><section class="blk"> <h2>Property details</h2> <dl class="facts"> <div><dt>Property ID</dt><dd><?= e($p['id']) ?></dd></div> <div><dt>Type</dt><dd><?= e(category_label($p['category'])) ?></dd></div> <?php foreach ($p['facts'] as $f) echo '<div><dt>' . e($f['label'] ?? '') . '</dt><dd>' . e($f['value'] ?? '') . '</dd></div>'; ?> <div><dt>Price</dt><dd><?= e($p['priceConfirmed'] ? inr_full($p['priceTotal']) : inr($p['priceTotal']) . ' — ' . $p['priceNote']) ?></dd></div> <?= $p['pricePerCent'] ? '<div><dt>Price per cent</dt><dd>' . e(inr_full($p['pricePerCent'])) . '</dd></div>' : '' ?> <div><dt>Negotiable</dt><dd><?= $p['negotiable'] ? 'Yes' : 'Contact us' ?></dd></div> <div><dt>Suitable for</dt><dd><?= e(implode(', ', $p['idealFor'])) ?></dd></div> </dl> <p class="note">Road width, facing, water, electricity, approvals and ownership documents are shared on request once confirmed with the owner. <a href="<?= e(wa_link("Hi, please share the documents and road access details for {$p['id']}.")) ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-property-id="<?= e($p['id']) ?>">Ask for documents</a></p> </section><?php endif; ?>
<section class="blk"> <h2>Nearby landmarks</h2> <ul class="lms"><?php foreach ($p['landmarks'] as $l) echo '<li>' . icon('pin', 16) . e($l) . '</li>'; ?></ul> </section>
<?php if ($p['videoUrl']): ?><section class="blk"> <h2>Video walkthrough</h2> <div class="video"><iframe src="<?= e($p['videoUrl']) ?>" title="<?= e($p['title']) ?> video" loading="lazy" allowfullscreen></iframe></div> </section><?php endif; ?>
<?php if ($mapSrc): ?><section class="blk"> <h2>Location</h2> <div class="map" data-map data-src="<?= e($mapSrc) ?>"> <button type="button" class="btn btn--ghost" data-load-map><?= icon('pin') ?>Show area map</button> <p class="muted">Approximate area shown. Exact location is shared before your site visit.</p> </div> </section><?php endif; ?>
<?= $p['brochureUrl'] ? '<a class="btn btn--ghost" href="' . e($p['brochureUrl']) . '" download>' . icon('file') . 'Download brochure</a>' : '' ?>
<div class="blk"><?= faq_block($faqs, 'Questions about ' . $p['id'], 'Quick answers', 'property-faq') ?></div> <p class="disclaimer">Information is provided in good faith based on details shared by the owner and is subject to change, availability, verification and approvals. Buyers should independently verify all documents, measurements and approvals before purchase.</p> </div>
<aside class="pd__side"> <div class="side card" id="visit"> <p class="eyebrow">Interested?</p> <h2>Book a site visit</h2> <div class="side__quick"> <a class="btn btn--wa" href="<?= e(wa_link($waText)) ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-property-id="<?= e($p['id']) ?>"><?= icon('chat') ?>WhatsApp</a> <a class="btn btn--ghost" href="tel:<?= e($s['phone']) ?>" data-track="phone_click" data-property-id="<?= e($p['id']) ?>"><?= icon('phone') ?>Call</a> </div> <div class="side__or"><span>or request a visit</span></div> <?= lead_form('visit', $p['id'], true, 'pd-form') ?> </div> </aside> </div>
<section class="section section--white"> <div class="container"> <div class="section-head section-head--row"> <div><p class="eyebrow">Similar properties</p><h2>You may also like</h2></div> <a class="btn btn--ghost" href="/properties">All properties<?= icon('arrow', 16) ?></a> </div> <div class="grid grid--3"><?php foreach ($similar as $x) echo property_card($x); ?></div> </div> </section>
<?php
$track = '<script>(function(){const id = ' . ld($p['id']) . '; const cat = ' . ld($p['category']) . '; const price = ' . (($p['priceConfirmed'] && $p['priceTotal'] !== null) ? jsnum($p['priceTotal']) : 'null') . ";\n  window.addEventListener('load', () => window.vhTrack && window.vhTrack('view_property', { property_id: id, category: cat, value: price, currency: 'INR' }));\n})();</script>";
render_page([
  'title' => $seoTitle . ' | V Hunt',
  'description' => $seoDesc,
  'image' => $cover['src'] ?? null,
  'imageAlt' => $cover['alt'] ?? null,
  'waText' => $waText,
  'page' => 'pg-property',
  'schema' => [$listing, faq_schema($faqs), breadcrumbs([['label' => 'Properties', 'href' => '/properties'], ['label' => $catName, 'href' => $catHref], ['label' => $p['title'], 'href' => '/properties/' . $p['slug']]])],
  'scripts' => [FORMS_JS, 'property'],
  'after' => $track,
], ob_get_clean());
