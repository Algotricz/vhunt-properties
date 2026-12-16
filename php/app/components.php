<?php
/** Reusable pieces of markup (same HTML as the Astro components they replace). */
declare(strict_types=1);
require_once __DIR__ . '/icons.php';

function icon(string $name, int $size = 20, string $class = ''): string {
  $cls = $class !== '' ? ' class="' . e($class) . '"' : '';
  return '<svg' . $cls . ' width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (ICONS[$name] ?? '') . '</svg>';
}

// Official V Hunt Properties logo. 'light' = version for dark backgrounds (footer).
function logo(bool $light = false): string {
  $src = $light ? '/brand/logo-dark' : '/brand/logo';
  [$w, $h] = $light ? [560, 325] : [400, 201];
  return '<a href="/" class="logo' . ($light ? ' logo--light' : '') . '" aria-label="V Hunt Properties — home"> <picture> <source srcset="' . $src . '.webp" type="image/webp"> <img src="' . $src . '.png" alt="V Hunt Properties — Find • Buy • Grow" width="' . $w . '" height="' . $h . '" decoding="async" fetchpriority="' . ($light ? 'low' : 'high') . '" loading="' . ($light ? 'lazy' : 'eager') . '"> </picture> </a>';
}

function current_path(): string { return rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/'; }
function nav_current(string $href): string {
  $path = current_path();
  return ($path === $href || strpos($path, $href . '/') === 0) ? ' aria-current="page"' : '';
}

function header_html(): string {
  $s = site();
  $nav = ''; $mnav = '';
  foreach (NAV as [$href, $label]) {
    $nav .= '<a href="' . $href . '"' . nav_current($href) . '>' . e($label) . '</a>';
    $mnav .= '<a href="' . $href . '"' . nav_current($href) . '>' . e($label) . icon('arrow', 18) . '</a>';
  }
  return '<header class="hdr" data-hdr> <div class="container hdr__in"> ' . logo() . '  <nav class="hdr__nav" aria-label="Main"> ' . $nav . ' </nav> <div class="hdr__cta"> <a class="hdr__phone" href="tel:' . e($s['phone']) . '" data-track="phone_click"> ' . icon('phone', 18) . '<span>' . e($s['phoneDisplay']) . '</span> </a> <a class="btn btn--sm" href="/contact#visit" data-track="cta_book_visit">Book a site visit</a> </div> <button class="hdr__toggle" type="button" aria-expanded="false" aria-controls="mnav" data-menu> <span class="sr-only">Open menu</span> ' . icon('menu', 24) . ' </button> </div> <div class="mnav" id="mnav" hidden> <nav class="container" aria-label="Mobile"> ' . $mnav . ' <a class="btn btn--gold btn--block" href="/contact#visit">Book a site visit</a> </nav> </div> </header>';
}

function footer_html(): string {
  $s = site();
  $locs = '';
  foreach (locations() as $l) $locs .= '<li><a href="/locations/' . e($l['slug']) . '">' . e($l['name']) . '</a></li>';
  $soc = $s['social'];
  return '<footer class="ftr"> <div class="container ftr__grid"> <div class="ftr__brand"> ' . logo(true) . ' <p>Helping families and investors find the right land and homes across Kanyakumari district and the Tamil Nadu–Kerala border.</p> <div class="ftr__social"> <a href="' . e($soc['instagram'] ?? '') . '" target="_blank" rel="noopener" aria-label="Instagram">' . icon('instagram') . '</a> <a href="' . e($soc['facebook'] ?? '') . '" target="_blank" rel="noopener" aria-label="Facebook">' . icon('facebook') . '</a> <a href="' . e($soc['threads'] ?? '') . '" target="_blank" rel="noopener" aria-label="Threads">' . icon('threads') . '</a> </div> </div> <div> <h3>Properties</h3> <ul> <li><a href="/properties">All properties</a></li> <li><a href="/properties/land">Land &amp; plots</a></li> <li><a href="/properties/houses">Houses</a></li> <li><a href="/sell-property">Sell your property</a></li> <li><a href="/land-price-calculator">Land price calculator</a></li> </ul> </div> <div> <h3>Locations</h3> <ul> ' . $locs . ' </ul> </div> <div> <h3>Contact</h3> <ul class="ftr__contact"> <li>' . icon('phone', 16) . '<a href="tel:' . e($s['phone']) . '" data-track="phone_click">' . e($s['phoneDisplay']) . '</a></li> <li>' . icon('chat', 16) . '<a href="' . e(wa_link('Hi V Hunt Properties, I would like to know more about your properties.')) . '" target="_blank" rel="noopener" data-track="whatsapp_click">WhatsApp us</a></li> <li>' . icon('pin', 16) . '<span>' . e($s['address']) . '</span></li> <li>' . icon('clock', 16) . '<span>' . e($s['hours']) . '</span></li> </ul> </div> </div> <div class="container ftr__legal"> <p>© ' . date('Y') . ' ' . e($s['name']) . '. Property details are shared in good faith and are subject to availability, verification and approvals. Please verify all documents before purchase.</p> <nav aria-label="Legal"><a href="/about">About</a><a href="/blog">Buyer guide</a><a href="/privacy-policy">Privacy</a><a href="/terms">Terms</a></nav> </div> </footer>';
}

function mobile_bar(?string $text = null): string {
  $s = site();
  $text = $text ?? 'Hi V Hunt Properties, I am looking for a property. Please share details.';
  $wa = e(wa_link($text));
  return '<!-- Always-visible conversion bar on phones; floating WhatsApp on desktop --> <div class="mbar" role="navigation" aria-label="Quick contact"> <a href="tel:' . e($s['phone']) . '" data-track="phone_click">' . icon('phone') . '<span>Call</span></a> <a href="' . $wa . '" target="_blank" rel="noopener" data-track="whatsapp_click" class="mbar__wa">' . icon('chat') . '<span>WhatsApp</span></a> <a href="/contact#visit" data-track="cta_book_visit" class="mbar__visit">' . icon('calendar') . '<span>Site visit</span></a> </div> <a class="fwa" href="' . $wa . '" target="_blank" rel="noopener" data-track="whatsapp_click" aria-label="Chat on WhatsApp"> ' . icon('chat', 26) . ' <span>Chat on WhatsApp</span> </a>';
}

function consent_html(): string {
  return '<div class="consent" data-consent hidden role="dialog" aria-live="polite" aria-label="Cookie preferences"> <p>We use cookies for analytics and to measure our ads, so we can show you more relevant properties. <a href="/privacy-policy">Privacy policy</a></p> <div> <button class="btn btn--sm btn--ghost" type="button" data-choice="essential">Essential only</button> <button class="btn btn--sm btn--gold" type="button" data-choice="all">Accept</button> </div> </div>';
}

/** $crumbs: [['label' => ..., 'href' => ...?], ...] */
function page_hero(string $title, ?string $lead, array $crumbs, ?string $eyebrow = null, string $extra = ''): string {
  $c = '';
  foreach ($crumbs as $cr) $c .= !empty($cr['href']) ? '<li><a href="' . e($cr['href']) . '">' . e($cr['label']) . '</a></li>' : '<li aria-current="page">' . e($cr['label']) . '</li>';
  return '<section class="page-hero"> <div class="container" style="position:relative;z-index:1"> <nav aria-label="Breadcrumb"> <ol class="crumbs"> <li><a href="/">Home</a></li> ' . $c . ' </ol> </nav> ' . ($eyebrow ? '<p class="eyebrow">' . e($eyebrow) . '</p>' : '') . ' <h1>' . e($title) . '</h1> ' . ($lead ? '<p>' . e($lead) . '</p>' : '') . ' ' . $extra . ' </div> </section>';
}

function cta_band(?string $title = null, ?string $text = null): string {
  $s = site();
  $title = $title ?? 'Tell us what you are looking for. We will shortlist it for you.';
  $text = $text ?? 'Share your location, budget and plot size — we will call you with matching properties and arrange site visits at your convenience.';
  return '<section class="cta"> <div class="container cta__in" data-reveal> <div> <p class="eyebrow">Personal assistance</p> <h2>' . e($title) . '</h2> <p>' . e($text) . '</p> </div> <div class="cta__btns"> <a class="btn btn--gold" href="/contact#visit" data-track="cta_book_visit">' . icon('calendar') . 'Book a site visit</a> <a class="btn btn--light" href="' . e(wa_link('Hi V Hunt Properties, I am looking for a property. My requirement: ')) . '" target="_blank" rel="noopener" data-track="whatsapp_click">' . icon('chat') . 'WhatsApp requirement</a> <a class="btn btn--light" href="tel:' . e($s['phone']) . '" data-track="phone_click">' . icon('phone') . e($s['phoneDisplay']) . '</a> </div> </div> </section>';
}

function faq_block(array $faqs, string $title = 'Frequently asked questions', string $eyebrow = 'Quick answers', string $id = 'faq'): string {
  $list = '';
  foreach ($faqs as $i => $f) $list .= '<details' . ($i === 0 ? ' open' : '') . '> <summary><h3>' . e($f['q']) . '</h3><span class="faqb__pm" aria-hidden="true"></span></summary> <p>' . e($f['a']) . '</p> </details>';
  return '<section class="faqb" id="' . e($id) . '" aria-labelledby="' . e($id) . '-h"> <p class="eyebrow">' . e($eyebrow) . '</p> <h2 id="' . e($id) . '-h">' . e($title) . '</h2> <div class="faqb__list"> ' . $list . ' </div> </section>';
}

/**
 * Property image inside the V Hunt photo frame (blurred navy backdrop, gold hairline, soft vignette).
 * $variant: card | hero | thumb | plain.  $source: cover | gallery.
 */
function property_media(array $p, bool $eager = false, int $index = 0, string $class = '', string $variant = 'card', string $source = 'cover'): string {
  $img = $source === 'gallery' ? (gallery_of($p)[$index] ?? null) : cover_of($p);
  $loading = $eager ? 'eager' : 'lazy';
  $cls = $class !== '' ? ' ' . e($class) : '';
  if ($img) {
    $alt = e(($img['alt'] ?? '') ?: $p['title']);
    if ($variant === 'plain') return '<img class="pm' . $cls . '" src="' . e($img['src']) . '" alt="' . $alt . '" loading="' . $loading . '" decoding="async" width="1600" height="1067">';
    $mark = ($source === 'gallery' && $variant === 'card') ? '<span class="pf__mark" aria-hidden="true"><img src="/favicon-32.png" alt="" width="16" height="16">V Hunt</span>' : '';
    return '<div class="pf pf--' . $variant . $cls . '"><img class="pf__bg" src="' . e($img['src']) . '" alt="" aria-hidden="true" loading="' . $loading . '" decoding="async"><img class="pm pf__img" src="' . e($img['src']) . '" alt="' . $alt . '" loading="' . $loading . '" fetchpriority="' . ($eager ? 'high' : 'auto') . '" decoding="async" width="1600" height="1067"><span class="pf__frame" aria-hidden="true"></span>' . $mark . '</div>';
  }
  $seed = 0;
  foreach (str_split((string)$p['id']) as $ch) $seed += ord($ch);
  return '<div class="pm pm--ph pf--' . $variant . $cls . '" style="--x:' . (15 + ($seed % 70)) . '%;--y:' . (($seed * 7) % 90) . '%" role="img" aria-label="' . e($p['title']) . ' — photos coming soon"> <div class="pm__icon">' . icon($p['category'] === 'house' ? 'home' : 'land', 26) . '</div> <span class="pm__note">Site photos coming soon</span> ' . ($variant !== 'plain' ? '<span class="pf__frame pf__frame--light" aria-hidden="true"></span>' : '') . ' </div>';
}

function property_card(array $p, ?int $reveal = null): string {
  $url = '/properties/' . e($p['slug']);
  $loc = get_location($p['location'] ?? null);
  $photos = count($p['images']);
  $attr = fn($v) => $v === null || $v === '' ? '' : '="' . e($v) . '"';
  $badges = ($p['urgent'] ? '<span class="badge badge--gold">Priority sale</span>' : '') . ' ' . ($p['availability'] !== 'available' ? '<span class="badge">' . ($p['availability'] === 'reserved' ? 'Reserved' : 'Sold') . '</span>' : '');
  $stats = ($p['sizeCents'] ? '<li><strong>' . jsnum($p['sizeCents']) . '</strong> cents<span> · ' . sqft($p['sizeCents']) . ' sq. ft.</span></li>' : '') . ' '
    . ($p['bedrooms'] ? '<li><strong>' . jsnum($p['bedrooms']) . '</strong> bedrooms</li>' : '') . ' '
    . ($p['builtUpSqft'] ? '<li><strong>' . en_in($p['builtUpSqft']) . '</strong> sq. ft. built</li>' : '');
  $small = ($p['pricePerCent'] ? inr($p['pricePerCent']) . ' per cent' : ($p['priceConfirmed'] ? 'Total price' : 'Price unit being confirmed')) . ' ' . ($p['negotiable'] ? ' · Negotiable' : '');
  return '<article class="pc"' . ($reveal !== null ? ' data-reveal="' . $reveal . '"' : '') . ' data-category="' . e($p['category']) . '" data-location="' . e($p['location'] ?? '') . '" data-price' . $attr($p['priceConfirmed'] && $p['priceTotal'] !== null ? jsnum($p['priceTotal']) : '') . ' data-cents' . $attr($p['sizeCents'] !== null ? jsnum($p['sizeCents']) : '') . ' data-beds' . $attr($p['bedrooms'] !== null ? jsnum($p['bedrooms']) : '') . ' data-sqft' . $attr($p['builtUpSqft'] !== null ? jsnum($p['builtUpSqft']) : '') . ' data-availability="' . e($p['availability']) . '" data-date="' . e($p['listedAt']) . '"> '
    . '<a class="pc__media" href="' . $url . '" tabindex="-1" aria-hidden="true"> ' . property_media($p) . ' <div class="pc__badges"> ' . $badges . ' </div> ' . ($photos > 1 ? '<span class="pc__count">' . icon('grid', 13) . $photos . '</span>' : '') . ' </a> '
    . '<div class="pc__body"> <div class="pc__meta"> <span>' . e(category_label($p['category'])) . '</span> <span class="pc__loc">' . icon('pin', 13) . e($loc['name'] ?? '') . '</span> </div> '
    . '<h3 class="pc__title"><a href="' . $url . '">' . e($p['title']) . '</a></h3> <ul class="pc__stats"> ' . $stats . ' </ul> '
    . '<div class="pc__foot"> <div class="pc__price"> <strong>' . e(price_label($p)) . '</strong> <small> ' . e($small) . ' </small> </div> '
    . '<a class="pc__wa" href="' . e(wa_link("Hi, I'm interested in {$p['id']} – {$p['title']}. Please share details.")) . '" target="_blank" rel="noopener" aria-label="WhatsApp about ' . e($p['id']) . '" data-track="whatsapp_click" data-property-id="' . e($p['id']) . '">' . icon('chat', 18) . '</a> </div> </div> </article>';
}

function calculator(bool $compact = false): string {
  return '<div class="calc card' . ($compact ? ' calc--compact' : '') . '" data-calc> <div class="calc__inputs"> <div class="field"> <label for="calc-rate">Price per cent</label> <div class="calc__unit"> <span>₹</span> <input class="input" id="calc-rate" type="number" inputmode="decimal" min="0" step="0.05" value="3.75" data-rate> <select class="input" data-rate-unit aria-label="Price unit"> <option value="100000" selected>lakh</option> <option value="1">rupees</option> </select> </div> </div> <div class="field"> <label for="calc-cents">Land required (cents)</label> <input class="input" id="calc-cents" type="number" inputmode="decimal" min="0" step="0.5" value="8" data-cents> <input type="range" min="1" max="100" step="0.5" value="8" data-cents-range aria-label="Cents slider"> </div> </div> <div class="calc__out" aria-live="polite"> <div><span>Estimated asking price</span><strong data-total>₹30 lakh</strong><small data-total-full>₹30,00,000</small></div> <div><span>Area</span><strong data-sqft>3,484.8 sq. ft.</strong><small data-sqm>≈ 323.7 sq. m</small></div> <div><span>Price per sq. ft.</span><strong data-psf>₹861</strong><small>at the rate above</small></div> </div> <p class="calc__note">' . icon('file', 16) . 'Excludes registration, stamp duty and other charges. Plot sizes are subject to availability and approvals. 1 cent = 435.6 sq. ft.</p> </div>';
}

function lead_form(string $kind = 'enquiry', ?string $propertyId = null, bool $compact = false, string $id = 'lead-form', ?string $submitLabel = null): string {
  $turnstile = config('PUBLIC_TURNSTILE_SITE_KEY');
  $minDate = gmdate('Y-m-d', time() + 86400);
  $label = $submitLabel ?? ($kind === 'visit' ? 'Book my site visit' : 'Get a call back');
  $i = e($id);
  if ($propertyId) {
    $prop = '<input type="hidden" name="property" value="' . e($propertyId) . '">';
  } else {
    $opts = '';
    foreach (properties() as $p) $opts .= '<option value="' . e($p['id']) . '">' . e($p['id']) . ' · ' . e($p['title']) . '</option>';
    $prop = '<div class="field full"> <label for="' . $i . '-property">Interested property</label> <select class="input" id="' . $i . '-property" name="property"> <option value="">Not sure yet — help me find one</option> ' . $opts . ' </select> </div>';
  }
  $more = '';
  if (!$compact) {
    $locs = '';
    foreach (locations() as $l) $locs .= '<option>' . e($l['name']) . '</option>';
    $more = '<div class="field"> <label for="' . $i . '-email">Email <span class="muted">(optional)</span></label> <input class="input" id="' . $i . '-email" name="email" type="email" autocomplete="email" maxlength="120"> </div> <div class="field"> <label for="' . $i . '-type">Property type</label> <select class="input" id="' . $i . '-type" name="property_type"> <option value="">Any</option> <option>Land / Plot</option> <option>Independent House</option> <option>Commercial</option> </select> </div> <div class="field"> <label for="' . $i . '-loc">Preferred location</label> <select class="input" id="' . $i . '-loc" name="location"> <option value="">Anywhere in Kanyakumari</option> ' . $locs . ' <option>Tamil Nadu–Kerala border</option> </select> </div> <div class="field"> <label for="' . $i . '-budget">Budget</label> <select class="input" id="' . $i . '-budget" name="budget"> <option value="">Select budget</option> <option>Under ₹25 lakh</option> <option>₹25 – 50 lakh</option> <option>₹50 lakh – 1 crore</option> <option>₹1 – 2 crore</option> <option>Above ₹2 crore</option> </select> </div> <div class="field"> <label for="' . $i . '-timeline">When do you plan to buy?</label> <select class="input" id="' . $i . '-timeline" name="timeline"> <option value="">Select timeline</option> <option>Immediately</option> <option>Within 3 months</option> <option>3 – 6 months</option> <option>Just exploring</option> </select> </div>';
  }
  $slot = $kind === 'visit' ? '<div class="field"> <label for="' . $i . '-slot">Preferred time</label> <select class="input" id="' . $i . '-slot" name="visit_slot"> <option>Morning (9 – 12)</option> <option>Afternoon (12 – 4)</option> <option>Evening (4 – 7)</option> </select> </div>' : '';
  return '<div class="lf"> <form data-lead-form data-kind="' . e($kind) . '" id="' . $i . '"> <div class="form-grid"> <div class="field"> <label for="' . $i . '-name">Your name *</label> <input class="input" id="' . $i . '-name" name="name" required autocomplete="name" maxlength="80"> </div> <div class="field"> <label for="' . $i . '-mobile">Mobile / WhatsApp *</label> <input class="input" id="' . $i . '-mobile" name="mobile" type="tel" inputmode="tel" required autocomplete="tel" placeholder="98765 43210" maxlength="16"> </div> '
    . $prop . ' ' . $more
    . ' <div class="field"> <label for="' . $i . '-date">Preferred visit date ' . ($kind !== 'visit' ? '<span class="muted">(optional)</span>' : '') . '</label> <input class="input" id="' . $i . '-date" name="visit_date" type="date" min="' . $minDate . '"' . ($kind === 'visit' ? ' required' : '') . '> </div> ' . $slot
    . ' <div class="field full"> <label for="' . $i . '-msg">Requirements <span class="muted">(optional)</span></label> <textarea class="input" id="' . $i . '-msg" name="message" maxlength="1000" rows="' . ($compact ? 3 : 4) . '" placeholder="e.g. 5–10 cents near a main road, for building a family home"></textarea> </div> <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div> '
    . ($turnstile ? '<div class="full cf-turnstile" data-sitekey="' . e($turnstile) . '" data-theme="light"></div>' : '')
    . ' <label class="check full"> <input type="checkbox" name="consent" value="yes" required> <span>I agree to be contacted by V Hunt Properties by phone, SMS or WhatsApp about my enquiry. See our <a href="/privacy-policy">privacy policy</a>.</span> </label> <div class="full"> <button class="btn btn--gold btn--block" type="submit">' . icon($kind === 'visit' ? 'calendar' : 'phone') . e($label) . '</button> <p class="form-status" data-status role="status" aria-live="polite"></p> </div> </div> </form> <div class="lf__done" data-success hidden tabindex="-1"> <div class="lf__tick">' . icon('check', 28) . '</div> <h3>' . ($kind === 'visit' ? 'Visit request received' : 'Thank you — we have your details') . '</h3> <p>Our team will call you to confirm' . ($kind === 'visit' ? ' your visit time' : '') . '. Want a faster reply? Message us on WhatsApp.</p> <a class="btn btn--wa" href="#" data-wa-followup target="_blank" rel="noopener" data-track="whatsapp_click">' . icon('chat') . 'Continue on WhatsApp</a> </div> </div>'
    . ($turnstile ? ' <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>' : '');
}

function listings(?string $category = null): string {
  $all = properties();
  $list = sort_latest($category ? array_values(array_filter($all, fn($p) => $p['category'] === $category)) : $all);
  $budgets = [['1000000', '₹10 lakh'], ['2500000', '₹25 lakh'], ['5000000', '₹50 lakh'], ['7500000', '₹75 lakh'], ['10000000', '₹1 crore'], ['15000000', '₹1.5 crore'], ['20000000', '₹2 crore']];
  $bopts = ''; foreach ($budgets as [$v, $l]) $bopts .= '<option value="' . $v . '">' . $l . '</option>';
  $locs = ''; foreach (locations() as $l) $locs .= '<option value="' . e($l['slug']) . '">' . e($l['name']) . '</option>';
  $cards = ''; foreach ($list as $p) $cards .= property_card($p);
  $cat = !$category ? '<fieldset class="field"> <legend class="label">Category</legend> <div class="seg"> <label><input type="radio" name="category" value="" checked><span>All</span></label> <label><input type="radio" name="category" value="land"><span>Land</span></label> <label><input type="radio" name="category" value="house"><span>Houses</span></label> </div> </fieldset>' : '';
  $house = $category !== 'land' ? '<div class="field"> <label for="f-beds">Bedrooms</label> <select class="input" id="f-beds" name="beds"> <option value="">Any</option><option value="1">1+</option><option value="2">2+</option><option value="3">3+</option><option value="4">4+</option> </select> </div> <div class="field"> <label for="f-sqft">Built-up area (min sq. ft.)</label> <input class="input" id="f-sqft" type="number" name="sqft" min="0" step="100" placeholder="e.g. 800" inputmode="numeric"> </div>' : '';
  return '<div class="lst container" data-listings data-fixed-category="' . e($category ?? '') . '"> <aside class="flt" aria-label="Filters" data-filters> <div class="flt__head"> <h2>Filters</h2> <button type="button" class="flt__reset" data-reset>Reset</button> </div> <form data-filter-form> ' . $cat
    . ' <div class="field"> <label for="f-loc">Town / locality</label> <select class="input" id="f-loc" name="location"> <option value="">All locations</option> ' . $locs . ' </select> </div> <div class="field"> <span class="label">Budget</span> <div class="pair"> <select class="input" name="min" aria-label="Minimum budget"><option value="">Min</option>' . $bopts . '</select> <select class="input" name="max" aria-label="Maximum budget"><option value="">Max</option>' . $bopts . '</select> </div> <span class="hint">Listings with unconfirmed prices are hidden when a budget is set.</span> </div> <div class="field"> <span class="label">Land size (cents)</span> <div class="pair"> <input class="input" type="number" name="cmin" min="0" step="0.5" placeholder="Min" aria-label="Minimum cents" inputmode="decimal"> <input class="input" type="number" name="cmax" min="0" step="0.5" placeholder="Max" aria-label="Maximum cents" inputmode="decimal"> </div> </div> '
    . $house . ' <div class="field"> <label for="f-av">Availability</label> <select class="input" id="f-av" name="availability"> <option value="">All</option><option value="available" selected>Available</option><option value="reserved">Reserved</option><option value="sold">Sold</option> </select> </div> <button type="button" class="btn btn--block flt__apply" data-close-filters>Show results</button> </form> </aside> '
    . '<div class="res"> <div class="res__bar"> <p class="res__count" aria-live="polite"><strong data-count>' . count($list) . '</strong> <span data-count-label>properties</span></p> <div class="res__tools"> <button type="button" class="btn btn--sm btn--ghost res__filters" data-open-filters>' . icon('search', 16) . 'Filters</button> <label class="sr-only" for="sort">Sort by</label> <select class="input res__sort" id="sort" data-sort> <option value="latest">Latest</option> <option value="price-asc">Price: low to high</option> <option value="price-desc">Price: high to low</option> </select> <div class="view" role="group" aria-label="View"> <button type="button" aria-pressed="true" data-view="grid" aria-label="Grid view">' . icon('grid', 18) . '</button> <button type="button" aria-pressed="false" data-view="list" aria-label="List view">' . icon('list', 18) . '</button> </div> </div> </div> '
    . '<div class="grid grid--2 res__grid" data-grid> ' . $cards . ' </div> <div class="empty card" data-empty hidden> ' . icon('search', 28) . ' <h3>No exact matches right now</h3> <p>New properties come in every week. Share your requirement and we\'ll call you when something fits.</p> <div class="empty__btns"> <a class="btn btn--gold" href="/contact">Share my requirement</a> <a class="btn btn--wa" href="' . e(wa_link('Hi V Hunt Properties, I could not find a matching property. My requirement: ')) . '" target="_blank" rel="noopener" data-track="whatsapp_click">' . icon('chat') . 'WhatsApp</a> <button type="button" class="btn btn--ghost" data-reset>Clear filters</button> </div> </div> </div> </div>';
}
