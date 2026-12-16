<?php
$s = site();
$values = [
  ['eye', 'Transparency', 'Clear information and honest communication at every step.'],
  ['handshake', 'Customer satisfaction', 'We measure success by buyers who find the right property.'],
  ['shield', 'Professionalism', 'Respect for your time, your budget and your decision.'],
  ['check', 'Responsible marketing', 'We publish only what is confirmed — no inflated claims.'],
  ['key', 'Long-term relationships', 'Many buyers become sellers and referrers. We earn that trust.'],
];
ob_start();
?>
<section class="section"> <div class="container about"> <div class="prose"> <p class="lede">V Hunt Properties is a real estate service brand focused on helping individuals, families and investors discover suitable properties across Kanyakumari district and surrounding regions.</p> <p>We connect buyers with residential land, houses and property investment opportunities based on their location preferences, requirements and budgets. Our approach is built on clear property information, transparent communication, personalised assistance and a convenient discovery experience.</p> <p>From finding the right property to arranging site visits and facilitating discussions, we aim to simplify the property-buying journey — whether you're building your first home or growing an investment.</p> </div> <div class="vm"> <?= !empty($s['aboutImage']) ? '<img class="about__img" src="' . e($s['aboutImage']) . '" alt="' . e(($s['aboutImageAlt'] ?? '') ?: 'V Hunt Properties team') . '" loading="lazy" decoding="async" width="1200" height="900">' : '' ?> <div class="card"><p class="eyebrow">Vision</p><p>To become a trusted real estate discovery and property marketing brand across Kanyakumari and neighbouring regions.</p></div> <div class="card"><p class="eyebrow">Mission</p><p>To combine local market knowledge, digital technology, transparent communication and personalised customer assistance.</p></div> </div> </div> </section>
<section class="section section--white"> <div class="container"> <div class="facts-box" id="at-a-glance"> <p class="eyebrow">At a glance</p> <h2><?= e($s['name']) ?> — key facts</h2> <dl> <div><dt>What we do</dt><dd>Sell residential land, plots and independent houses; arrange site visits for buyers; market properties for owners who want to sell.</dd></div> <div><dt>Where</dt><dd><?= e(implode(', ', $s['areaServed'])) ?></dd></div> <div><dt>Based in</dt><dd><?= e($s['address']) ?></dd></div> <div><dt>Languages</dt><dd>Tamil, English, Malayalam</dd></div> <div><dt>Contact</dt><dd><a href="tel:<?= e($s['phone']) ?>"><?= e($s['phoneDisplay']) ?></a> (call or WhatsApp) · <?= e($s['email']) ?></dd></div> <div><dt>Hours</dt><dd><?= e($s['hours']) ?></dd></div> <div><dt>Tagline</dt><dd><?= e($s['tagline']) ?></dd></div> </dl> </div> </div> </section>
<section class="section section--white"> <div class="container"> <div class="section-head"><p class="eyebrow">Our values</p><h2>What we stand for</h2></div> <div class="grid grid--3 vals"> <?php foreach ($values as $i => [$ic, $t, $d]) echo '<div class="val" data-reveal="' . $i . '">' . icon($ic, 24) . '<h3>' . e($t) . '</h3><p>' . e($d) . '</p></div>'; ?> </div> </div> </section>
<section class="section"> <div class="container cover"> <div><p class="eyebrow">Where we work</p><h2>Kanyakumari district &amp; the Kerala border</h2></div> <p>Nagercoil · Palugal · Kiliyoor · Marthandam · Parassala side · and surrounding villages. We speak <strong>Tamil, English and Malayalam</strong>.</p> </div> </section>
<?= cta_band() ?>
<?php
render_page([
  'title' => 'About V Hunt Properties | Real Estate in Kanyakumari',
  'description' => 'V Hunt Properties helps families and investors discover land and houses across Kanyakumari district with clear information, transparent communication and personal assistance.',
  'schema' => [breadcrumbs([['label' => 'About', 'href' => '/about']])],
], page_hero('Helping you find the right property — clearly and simply', null, [['label' => 'About']], 'About us') . ' ' . ob_get_clean());
