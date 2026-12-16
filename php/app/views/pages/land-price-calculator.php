<?php
$tool = ['@context' => 'https://schema.org', '@type' => 'WebApplication', 'name' => 'Land price calculator (cents to sq. ft.)', 'applicationCategory' => 'FinanceApplication', 'operatingSystem' => 'Any', 'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'INR']];
$body = '<section class="section"> <div class="container wrap"> ' . calculator() . ' <div class="prose how"> <h2>How it\'s calculated</h2> <ul> <li><strong>Area in sq. ft.</strong> = cents × 435.6</li> <li><strong>Estimated asking price</strong> = cents × price per cent</li> </ul> <p><strong>Example:</strong> 8 cents at ₹3.75 lakh per cent = <strong>₹30 lakh</strong>, and 8 cents = <strong>3,484.8 sq. ft.</strong></p> <p class="muted">The estimate excludes registration, stamp duty and other charges. Plot sizes are subject to availability and approvals. Read <a href="/blog/how-to-calculate-plot-price">how to calculate plot price</a> for what else to budget for.</p> </div> </div> </section>';
render_page([
  'title' => 'Land Price Calculator — Cents to Sq. Ft. & Plot Price | V Hunt Properties',
  'description' => 'Calculate plot price from price per cent and convert cents to square feet instantly. 1 cent = 435.6 sq. ft. Free tool for land buyers in Tamil Nadu and Kerala.',
  'schema' => [$tool, breadcrumbs([['label' => 'Land price calculator', 'href' => '/land-price-calculator']])],
  'scripts' => ['calc'],
], page_hero('Land price calculator', 'Enter the price per cent and the land you need to see the estimated asking price and area in square feet.', [['label' => 'Land price calculator']], 'Free tool') . ' ' . $body . ' ' . cta_band('Found a size and budget that works?', "Tell us — we'll match it against current listings in Kanyakumari and arrange a visit."));
