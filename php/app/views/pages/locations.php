<?php
ob_start();
?>
<section class="section"> <div class="container grid grid--3"> <?php foreach (locations() as $i => $l): $n = count(by_location($l['slug'])); ?><a class="lc card" href="/locations/<?= e($l['slug']) ?>" data-reveal="<?= $i ?>"> <?= $l['image'] ? '<img class="lc__img" src="' . e($l['image']) . '" alt="' . e($l['imageAlt'] ?: $l['name']) . '" loading="lazy" decoding="async" width="800" height="500">' : icon('pin', 26) ?> <h2><?= e($l['name']) ?></h2> <p><?= e($l['intro'][0] ?? '') ?></p> <span><?= $n ? $n . ' propert' . ($n === 1 ? 'y' : 'ies') : 'New listings soon' ?> <?= icon('arrow', 16) ?></span> </a><?php endforeach; ?> </div> </section>
<?php
render_page([
  'title' => 'Land for Sale by Area: Nagercoil, Marthandam, Kiliyoor | V Hunt',
  'description' => 'Explore land and houses for sale by location — Nagercoil, Palugal, Kiliyoor, Marthandam and the Tamil Nadu–Kerala border.',
  'schema' => [breadcrumbs([['label' => 'Locations', 'href' => '/locations']])],
], page_hero('Explore properties by location', 'We focus on Kanyakumari district and the Tamil Nadu–Kerala border — areas we know well.', [['label' => 'Locations']]) . ' ' . ob_get_clean() . ' ' . cta_band('Looking somewhere else in Kanyakumari?'));
