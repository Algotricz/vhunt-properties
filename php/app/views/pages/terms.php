<?php
// TEMPLATE — have this reviewed by the client's advocate before launch (spec §21, §24).
$s = site();
ob_start();
?>
<section class="section"><div class="container prose">
    <h2>About our service</h2>
    <p><?= e($s['name']) ?> provides property marketing and buyer–seller facilitation services. Unless stated otherwise, we are not the owner of the properties listed.</p>
    <h2>Property information</h2>
    <p>Listings are prepared in good faith from information supplied by owners. Prices, sizes, availability, approvals and other details may change and are subject to verification. Photos and maps may be indicative. Nothing on this website is an offer or a contract.</p>
    <p>Buyers are responsible for independently verifying title, documents, measurements, approvals and all other details — we recommend consulting an advocate and surveyor before any purchase or payment.</p>
    <h2>Calculators and guides</h2>
    <p>Calculators and articles are for general information only. They are not legal, financial or tax advice and exclude registration, stamp duty and other charges.</p>
    <h2>Payments</h2>
    <p>We do not accept property payments through this website. Never make a payment based only on a message or call — confirm details directly with us at <?= e($s['phoneDisplay']) ?>.</p>
    <h2>Listing submissions</h2>
    <p>By submitting a property, you confirm that you are the owner or authorised to sell it and that the information is accurate. We may decline or remove any listing.</p>
    <h2>Liability</h2>
    <p>To the extent permitted by law, we are not liable for decisions made based on information on this website.</p>
    <h2>Contact</h2>
    <p>Questions about these terms: <?= e($s['phoneDisplay']) ?> · <?= e($s['email']) ?></p>
  </div></section>
<?php
render_page(['title' => 'Terms of Use | V Hunt Properties', 'description' => 'Terms for using the V Hunt Properties website and property information.'],
  page_hero('Terms of use', 'Last updated: December 2026', [['label' => 'Terms']]) . ' ' . ob_get_clean());
