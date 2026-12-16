<?php
$s = site();
ob_start();
?>
<section class="section"> <div class="container ct"> <div class="ct__info"> <a class="ch" href="tel:<?= e($s['phone']) ?>" data-track="phone_click"><?= icon('phone', 22) ?><div><span>Call</span><strong><?= e($s['phoneDisplay']) ?></strong></div></a> <a class="ch ch--wa" href="<?= e(wa_link('Hi V Hunt Properties, I would like to enquire about a property.')) ?>" target="_blank" rel="noopener" data-track="whatsapp_click"><?= icon('chat', 22) ?><div><span>WhatsApp</span><strong>Chat with us</strong></div></a> <div class="ch"><?= icon('pin', 22) ?><div><span>Office</span><strong><?= e($s['address']) ?></strong></div></div> <div class="ch"><?= icon('clock', 22) ?><div><span>Hours</span><strong><?= e($s['hours']) ?></strong></div></div> <div class="ch"><?= icon('instagram', 22) ?><div><span>Social</span><strong><a href="<?= e($s['social']['instagram'] ?? '') ?>" target="_blank" rel="noopener">@vhuntproperties</a></strong></div></div> </div> <div class="ct__forms"> <div class="tabs" role="tablist"> <button role="tab" aria-selected="true" aria-controls="tab-visit" id="t-visit" data-tab="visit">Book a site visit</button> <button role="tab" aria-selected="false" aria-controls="tab-enq" id="t-enq" data-tab="enq">Send a requirement</button> </div> <div class="card panel" id="tab-visit" role="tabpanel" aria-labelledby="t-visit"> <span id="visit" class="anchor"></span> <?= lead_form('visit', null, false, 'visit-form') ?> </div> <div class="card panel" id="tab-enq" role="tabpanel" aria-labelledby="t-enq" hidden> <?= lead_form('enquiry', null, false, 'enq-form') ?> </div> </div> </div> </section>
<?php
render_page([
  'title' => 'Contact V Hunt Properties | Book a Site Visit in Kanyakumari',
  'description' => 'Call, WhatsApp or send your requirement to V Hunt Properties. Book a site visit for land and houses in Nagercoil, Palugal, Kiliyoor and Marthandam.',
  'schema' => [breadcrumbs([['label' => 'Contact', 'href' => '/contact']])],
  'scripts' => [FORMS_JS, 'contact-tabs'],
], page_hero('Talk to us or book a site visit', "Share your requirement and we'll shortlist matching properties, or pick a date to visit one you've seen.", [['label' => 'Contact']], 'Contact') . ' ' . ob_get_clean());
