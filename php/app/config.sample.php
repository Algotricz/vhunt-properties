<?php
// Copy this file to app/config.php on the server and fill it in. app/config.php is never committed.
// Make the password hash with:  php tools/hash-password.php 'your-password'
return [
  'SITE_URL' => 'https://vhuntproperties.com',          // live address, no trailing slash

  // Admin panel (/admin)
  'ADMIN_EMAIL' => 'team@vhuntproperties.com',
  'ADMIN_PASSWORD_HASH' => '',                          // from tools/hash-password.php
  'SESSION_SECRET' => '',                               // 32+ random characters: php -r "echo bin2hex(random_bytes(24));"

  // Enquiry forms: leads are always saved in storage/leads/*.csv; set an email to be notified.
  'LEAD_EMAIL_TO' => 'sales@vhuntproperties.com',       // comma-separated for more than one
  'LEAD_EMAIL_FROM' => 'V Hunt Website <leads@vhuntproperties.com>', // a mailbox on this domain
  'RESEND_API_KEY' => '',                               // optional: send through Resend instead of the host
  'LEAD_WEBHOOK_URL' => '',                             // optional: Google Sheet (Apps Script) or Zapier
  'ALLOWED_ORIGINS' => 'https://vhuntproperties.com,https://www.vhuntproperties.com',

  // Optional tracking and spam protection
  'PUBLIC_GTM_ID' => '',
  'PUBLIC_GA4_ID' => '',
  'PUBLIC_META_PIXEL_ID' => '',
  'PUBLIC_GSC_VERIFICATION' => '',
  'PUBLIC_TURNSTILE_SITE_KEY' => '',
  'TURNSTILE_SECRET_KEY' => '',
  'META_PIXEL_ID' => '',
  'META_CAPI_TOKEN' => '',
  'INDEXNOW_KEY' => '64d6528917e464be9728d76403766200', // public by design; same value as /<key>.txt
];
