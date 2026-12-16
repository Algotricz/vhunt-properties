<?php
// TEMPLATE — have this reviewed by the client's advocate before launch (spec §21, §24).
$s = site();
ob_start();
?>
<section class="section"><div class="container prose">
    <p>This policy explains how <?= e($s['name']) ?> ("we", "us") handles personal information collected through this website.</p>
    <h2>What we collect</h2>
    <ul>
      <li><strong>Information you give us</strong> — name, mobile number, email (optional), property preferences, budget, visit dates and messages submitted through our forms; and, for sellers, property details.</li>
      <li><strong>Usage information</strong> — pages visited, device and browser type, and the advertisement or link that brought you here (for example UTM parameters). Analytics and advertising cookies are set only if you accept them.</li>
    </ul>
    <h2>How we use it</h2>
    <ul>
      <li>To respond to your enquiry by phone, SMS, WhatsApp or email and arrange site visits.</li>
      <li>To match you with suitable properties and, for sellers, to review and market your property.</li>
      <li>To measure and improve our website and advertising.</li>
    </ul>
    <p>We do not sell your personal information. We may share your enquiry details with the property owner or our team members only as needed to handle your request.</p>
    <h2>Cookies and analytics</h2>
    <p>We may use Google Analytics, Google Tag Manager, Google Ads and Meta Pixel to understand site usage and measure ads. You can choose “Essential only” in the cookie banner, and clear your choice at any time by clearing this site's data in your browser.</p>
    <h2>Retention and security</h2>
    <p>We keep enquiry records only as long as needed for the purposes above or as required by law, and protect them with reasonable technical and organisational measures.</p>
    <h2>Your choices</h2>
    <p>You can ask us to access, correct or delete your information, or stop contacting you, by calling <?= e($s['phoneDisplay']) ?> or emailing <?= e($s['email']) ?>.</p>
    <h2>Contact</h2>
    <p><?= e($s['name']) ?>, <?= e($s['address']) ?>. Phone: <?= e($s['phoneDisplay']) ?>.</p>
  </div></section>
<?php
render_page(['title' => 'Privacy Policy | V Hunt Properties', 'description' => 'How V Hunt Properties collects, uses and protects the information you share through this website.'],
  page_hero('Privacy policy', 'Last updated: December 2026', [['label' => 'Privacy policy']]) . ' ' . ob_get_clean());
