<?php
/**
 * Page shell (head, header, footer, quick-contact bar, cookie consent).
 * $o: title, description, image, imageAlt, type, noindex, schema (list), waText, page (body class), scripts (list of /_astro/*.js), head, after (extra HTML after scripts)
 */
declare(strict_types=1);

function render_page(array $o, string $content): void {
  $s = site();
  $title = $o['title'] ?? $s['defaultTitle'];
  $description = $o['description'] ?? $s['defaultDescription'];
  $image = $o['image'] ?? '/og-default.png';
  $type = $o['type'] ?? 'website';
  $noindex = $o['noindex'] ?? false;
  $path = current_path();
  $canonical = abs_url($path === '/' ? '/' : $path);
  $ogImage = abs_url($image);

  $org = [
    '@context' => 'https://schema.org',
    '@type' => 'RealEstateAgent',
    '@id' => abs_url('/#org'),
    'name' => $s['name'],
    'slogan' => $s['tagline'],
    'url' => abs_url('/'),
    'logo' => abs_url('/brand/logo.png'),
    'image' => $ogImage,
    'telephone' => $s['phone'],
    'email' => $s['email'],
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Nagercoil', 'addressRegion' => 'Tamil Nadu', 'addressCountry' => 'IN'],
    'areaServed' => array_map(fn($n) => ['@type' => 'Place', 'name' => $n], $s['areaServed']),
    'sameAs' => array_values($s['social']),
    'knowsLanguage' => ['en', 'ta', 'ml'],
    'description' => 'Real estate service in Kanyakumari district, Tamil Nadu: residential land, plots and independent houses for sale, site visits for buyers, and property marketing for owners who want to sell.',
    'knowsAbout' => ['Residential land for sale', 'Plots for sale', 'Independent houses for sale', 'Selling land in Tamil Nadu', 'Land prices per cent', 'Kanyakumari district real estate'],
    'contactPoint' => [['@type' => 'ContactPoint', 'telephone' => $s['phone'], 'contactType' => 'sales', 'areaServed' => 'IN', 'availableLanguage' => ['English', 'Tamil', 'Malayalam']]],
  ];
  $schemas = array_merge([$org], $o['schema'] ?? []);

  $gtm = config('PUBLIC_GTM_ID'); $ga4 = config('PUBLIC_GA4_ID'); $pixel = config('PUBLIC_META_PIXEL_ID'); $gsc = config('PUBLIC_GSC_VERIFICATION');
  $js = fn($v) => $v ? json_encode((string)$v, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) : 'undefined';

  header('Content-Type: text/html; charset=utf-8');
  ?><!DOCTYPE html><html lang="en-IN" class="no-js" data-wa="<?= e($s['whatsapp']) ?>"> <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><title><?= e($title) ?></title><meta name="description" content="<?= e($description) ?>"><link rel="canonical" href="<?= e($canonical) ?>"><link rel="alternate" hreflang="en-IN" href="<?= e($canonical) ?>"><link rel="alternate" hreflang="x-default" href="<?= e($canonical) ?>"><meta name="robots" content="<?= $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' ?>"><meta name="geo.region" content="IN-TN"><meta name="geo.placename" content="Nagercoil, Kanyakumari"><meta name="theme-color" content="#082645"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32"><link rel="apple-touch-icon" href="/apple-touch-icon.png"><link rel="preload" as="image" href="/brand/logo.webp" type="image/webp" fetchpriority="high"><link rel="sitemap" href="/sitemap-index.xml"><?= $gsc ? '<meta name="google-site-verification" content="' . e($gsc) . '">' : '' ?><meta property="og:type" content="<?= e($type) ?>"><meta property="og:site_name" content="<?= e($s['name']) ?>"><meta property="og:locale" content="en_IN"><meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($description) ?>"><meta property="og:url" content="<?= e($canonical) ?>"><meta property="og:image" content="<?= e($ogImage) ?>"><?= $image === '/og-default.png' ? '<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">' : '' ?><meta property="og:image:alt" content="<?= e(($o['imageAlt'] ?? '') ?: $title) ?>"><meta name="twitter:card" content="summary_large_image"><?php foreach ($schemas as $sc) echo '<script type="application/ld+json">' . ld($sc) . '</script>'; ?><link rel="stylesheet" href="/_astro/site.css?v=<?= @filemtime(ROOT_DIR . '/_astro/site.css') ?>"><script>document.documentElement.classList.remove('no-js');</script><script>(function(){const GTM = <?= $js($gtm) ?>; const GA4 = <?= $js($ga4) ?>; const PIXEL = <?= $js($pixel) ?>;
      // Consent Mode v2 defaults: nothing is stored until the visitor accepts.
      window.dataLayer = window.dataLayer || [];
      window.gtag = function () { dataLayer.push(arguments); };
      gtag('consent', 'default', { ad_storage: 'denied', analytics_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', wait_for_update: 500 });
      window.__vh = { GTM, GA4, PIXEL };
      window.__vhLoadTags = function () {
        if (window.__vhTags) return; window.__vhTags = true;
        gtag('consent', 'update', { ad_storage: 'granted', analytics_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' });
        var s;
        if (GTM) {
          dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
          s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtm.js?id=' + GTM; document.head.appendChild(s);
        } else if (GA4) {
          s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA4; document.head.appendChild(s);
          gtag('js', new Date()); gtag('config', GA4);
        }
        if (PIXEL) {
          !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
          fbq('init', PIXEL); fbq('track', 'PageView');
        }
      };
      try { if (localStorage.getItem('vh_consent') === 'all') window.__vhLoadTags(); } catch (e) {}
    })();</script><?= $o['head'] ?? '' ?><script type="module" src="/_astro/page.BT_9kWGp.js"></script></head> <body class="<?= e($o['page'] ?? '') ?>"> <a class="skip" href="#main">Skip to content</a> <?= header_html() ?> <main id="main"> <?= $content ?> </main> <?= footer_html() ?> <?= mobile_bar($o['waText'] ?? null) ?> <?= consent_html() ?> <?php
  $scripts = array_merge(['header'], $o['scripts'] ?? [], ['consent']);
  foreach ($scripts as $name) {
    $src = strpos($name, '.js') !== false ? $name : $name . '.js';
    echo '<script type="module" src="/_astro/' . e($src) . '"></script>';
  }
  ?><script type="module" src="/_astro/Base.astro_astro_type_script_index_0_lang.CXkbDu_I.js"></script><?= $o['after'] ?? '' ?> </body></html><?php
}

const FORMS_JS = 'LeadForm.astro_astro_type_script_index_0_lang.DpHYiMsU.js';
