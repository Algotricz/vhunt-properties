<?php
/**
 * Lead intake for /api/lead (buyer enquiry, site visit, seller forms).
 * Every valid lead is saved to storage/leads/<year-month>.csv, then sent by whichever of these is set in app/config.php:
 *   LEAD_EMAIL_TO (+ LEAD_EMAIL_FROM)          → email through the host's mail server (works on Hostinger as is)
 *   RESEND_API_KEY + LEAD_EMAIL_TO             → email through Resend instead
 *   LEAD_WEBHOOK_URL                           → POST JSON (Google Sheet via Apps Script, Zapier…)
 *   TURNSTILE_SECRET_KEY                       → verify Cloudflare Turnstile token
 *   META_PIXEL_ID, META_CAPI_TOKEN             → Meta Conversions API "Lead" event
 *   ALLOWED_ORIGINS                            → comma-separated, e.g. https://vhuntproperties.com
 */
declare(strict_types=1);

const LEAD_KINDS = ['enquiry', 'visit', 'seller'];
const LEAD_LABELS = [
  'name' => 'Name', 'mobile' => 'Mobile', 'email' => 'Email', 'property' => 'Property', 'property_type' => 'Type', 'location' => 'Location',
  'budget' => 'Budget', 'timeline' => 'Timeline', 'visit_date' => 'Visit date', 'visit_slot' => 'Visit time',
  'land_size_cents' => 'Land size (cents)', 'expected_price' => 'Expected price', 'message' => 'Message', 'page' => 'Page',
];
const LEAD_MAX = ['name' => 80, 'email' => 120, 'message' => 1500];

function lead_json(int $status, array $body): void {
  http_response_code($status);
  header('Content-Type: application/json');
  header('Cache-Control: no-store');
  echo json_encode($body, JSON_UNESCAPED_UNICODE);
  exit;
}
function clean($v, int $max = 200): string {
  return is_string($v) || is_numeric($v) ? mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]/u', ' ', (string)$v)), 0, $max) : '';
}
function uuid4(): string { $b = random_bytes(16); $b[6] = chr(ord($b[6]) & 0x0f | 0x40); $b[8] = chr(ord($b[8]) & 0x3f | 0x80); return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)); }

/** Best-effort limit: 8 leads per IP per 10 minutes. */
function rate_limited(string $ip): bool {
  $dir = ROOT_DIR . '/storage/ratelimit';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  $file = $dir . '/' . hash('sha256', $ip) . '.json';
  $now = time();
  $hits = array_values(array_filter((array)json_decode((string)@file_get_contents($file), true), fn($t) => $now - (int)$t < 600));
  $hits[] = $now;
  @file_put_contents($file, json_encode($hits), LOCK_EX);
  if (mt_rand(1, 50) === 1) foreach (glob("$dir/*.json") ?: [] as $f) if (filemtime($f) < $now - 3600) @unlink($f);
  return count($hits) > 8;
}

function http_post(string $url, string $body, array $headers): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 10]);
  $res = curl_exec($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  curl_close($ch);
  return [$code, (string)$res];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') lead_json(405, ['ok' => false, 'error' => 'Method not allowed']);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = array_values(array_filter(array_map('trim', explode(',', (string)config('ALLOWED_ORIGINS', '')))));
if ($allowed && $origin && !in_array($origin, $allowed, true)) lead_json(403, ['ok' => false, 'error' => 'Forbidden']);

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
if (rate_limited($ip)) lead_json(429, ['ok' => false, 'error' => 'Too many requests. Please call or WhatsApp us.']);

$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) lead_json(400, ['ok' => false, 'error' => 'Invalid request']);
if (!empty($body['website'])) lead_json(200, ['ok' => true]); // honeypot: pretend success

$kind = in_array($body['kind'] ?? '', LEAD_KINDS, true) ? $body['kind'] : 'enquiry';
$lead = [];
foreach (array_keys(LEAD_LABELS) as $k) $lead[$k] = clean($body[$k] ?? '', LEAD_MAX[$k] ?? 200);
$lead['mobile'] = substr(preg_replace('/\D/', '', $lead['mobile']), -10);

if (mb_strlen($lead['name']) < 2) lead_json(422, ['ok' => false, 'error' => 'Please enter your name.']);
if (!preg_match('/^[6-9]\d{9}$/', $lead['mobile'])) lead_json(422, ['ok' => false, 'error' => 'Please enter a valid 10-digit mobile number.']);
if ($lead['email'] && !filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) lead_json(422, ['ok' => false, 'error' => 'Please check your email address.']);
if (($body['consent'] ?? '') !== 'yes') lead_json(422, ['ok' => false, 'error' => 'Please accept the contact consent.']);
if ($kind === 'visit' && !$lead['visit_date']) lead_json(422, ['ok' => false, 'error' => 'Please choose a visit date.']);

if ($secret = config('TURNSTILE_SECRET_KEY')) {
  [, $res] = http_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', http_build_query(['secret' => $secret, 'response' => clean($body['cf-turnstile-response'] ?? '', 2048), 'remoteip' => $ip]), []);
  if (empty(json_decode($res, true)['success'])) lead_json(403, ['ok' => false, 'error' => 'Verification failed. Please try again.']);
}

$attribution = is_array($body['attribution'] ?? null) ? $body['attribution'] : [];
$record = array_merge([
  'id' => uuid4(),
  'kind' => $kind,
  'status' => 'New Lead', // New Lead → Contacted → Qualified → Site Visit Scheduled → … (spec §14)
  'source' => clean($attribution['utm_source'] ?? '') ?: clean($attribution['referrer'] ?? '') ?: 'website',
], $lead, ['attribution' => $attribution, 'created_at' => gmdate('Y-m-d\TH:i:s\Z'), 'user_agent' => clean($_SERVER['HTTP_USER_AGENT'] ?? '', 300)]);

// 1. Always keep a copy on the server, so no lead is lost if email or the webhook fails.
$dir = ROOT_DIR . '/storage/leads';
if (!is_dir($dir)) @mkdir($dir, 0775, true);
$csv = $dir . '/' . gmdate('Y-m') . '.csv';
$new = !is_file($csv);
if ($fh = @fopen($csv, 'a')) {
  flock($fh, LOCK_EX);
  $cols = array_merge(['created_at', 'id', 'kind', 'status', 'source'], array_keys(LEAD_LABELS));
  if ($new) fputcsv($fh, $cols);
  // A leading = + - @ would make a spreadsheet run the cell as a formula; prefix with ' to keep it as text.
  fputcsv($fh, array_map(fn($c) => preg_match('/^[=+\-@]/', (string)($record[$c] ?? '')) ? "'" . $record[$c] : (string)($record[$c] ?? ''), $cols));
  flock($fh, LOCK_UN);
  fclose($fh);
}
$saved = is_file($csv);

$sent = [];
$title = ['enquiry' => 'New enquiry', 'visit' => 'Site visit request', 'seller' => 'New seller submission'][$kind];
$subject = "$title: {$lead['name']} (" . ($lead['property'] ?: ($lead['location'] ?: 'general')) . ')';
$rows = '';
foreach (LEAD_LABELS as $k => $l) if ($lead[$k] !== '') $rows .= '<tr><td style="padding:6px 12px;color:#64748b">' . $l . '</td><td style="padding:6px 12px"><b>' . e($lead[$k]) . '</b></td></tr>';
$html = '<h2 style="font-family:sans-serif;color:#082645">' . $title . '</h2><table style="font-family:sans-serif;font-size:14px">' . $rows . '<tr><td style="padding:6px 12px;color:#64748b">Source</td><td style="padding:6px 12px">' . e($record['source']) . '</td></tr></table><p style="font-family:sans-serif"><a href="https://wa.me/91' . $lead['mobile'] . '">WhatsApp ' . e($lead['name']) . '</a> · <a href="tel:+91' . $lead['mobile'] . '">Call</a></p>';
$to = array_values(array_filter(array_map('trim', explode(',', (string)config('LEAD_EMAIL_TO', '')))));
$from = (string)config('LEAD_EMAIL_FROM', 'V Hunt Website <leads@' . preg_replace('/^www\./', '', (string)parse_url(site_url(), PHP_URL_HOST)) . '>');

// 2. Email: Resend if a key is set, otherwise the hosting mail server.
if ($to && config('RESEND_API_KEY') && function_exists('curl_init')) {
  [$code] = http_post('https://api.resend.com/emails', json_encode(['from' => $from, 'to' => $to, 'subject' => $subject, 'html' => $html]), ['Authorization: Bearer ' . config('RESEND_API_KEY'), 'Content-Type: application/json']);
  if ($code >= 200 && $code < 300) $sent[] = 'email'; else error_log("[lead] resend $code");
} elseif ($to) {
  preg_match('/<([^>]+)>/', $from, $fm);
  $headers = ['MIME-Version: 1.0', 'Content-Type: text/html; charset=UTF-8', 'From: ' . $from];
  if ($lead['email']) $headers[] = 'Reply-To: ' . $lead['email'];
  $ok = @mail(implode(',', $to), '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, implode("\r\n", $headers), isset($fm[1]) ? '-f' . $fm[1] : '');
  if ($ok) $sent[] = 'email'; else error_log('[lead] mail() failed');
}

// 3. Webhook (Google Sheet, Zapier…)
if (($hook = config('LEAD_WEBHOOK_URL')) && function_exists('curl_init')) {
  [$code] = http_post($hook, json_encode($record, JSON_UNESCAPED_UNICODE), ['Content-Type: application/json']);
  if ($code >= 200 && $code < 400) $sent[] = 'webhook'; else error_log("[lead] webhook $code");
}

if (!$sent && !$saved) lead_json(502, ['ok' => false, 'error' => 'Could not deliver your request.']);
if (!$sent) error_log('[lead] Saved to storage/leads only. Set LEAD_EMAIL_TO or LEAD_WEBHOOK_URL in app/config.php to be notified.');

// 4. Meta Conversions API (dedupe with the browser pixel via event_id)
if (config('META_PIXEL_ID') && config('META_CAPI_TOKEN') && $kind !== 'seller' && function_exists('curl_init')) {
  $user = ['ph' => [hash('sha256', '91' . $lead['mobile'])], 'client_ip_address' => $ip, 'client_user_agent' => $record['user_agent']];
  if ($lead['email']) $user['em'] = [hash('sha256', strtolower($lead['email']))];
  if (!empty($attribution['fbclid'])) $user['fbc'] = 'fb.1.' . round(microtime(true) * 1000) . '.' . clean($attribution['fbclid']);
  $event = ['event_name' => $kind === 'visit' ? 'Schedule' : 'Lead', 'event_time' => time(), 'event_id' => $record['id'], 'action_source' => 'website', 'user_data' => $user];
  if ($origin) $event['event_source_url'] = $origin . $lead['page'];
  if ($lead['property']) $event['custom_data'] = ['content_ids' => [$lead['property']]];
  http_post('https://graph.facebook.com/v19.0/' . config('META_PIXEL_ID') . '/events?access_token=' . rawurlencode((string)config('META_CAPI_TOKEN')), json_encode(['data' => [$event]]), ['Content-Type: application/json']);
}

lead_json(200, ['ok' => true, 'id' => $record['id']]);
