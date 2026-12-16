<?php
/**
 * Admin API for /admin (same endpoints the admin panel already calls):
 *   GET/POST/DELETE /api/admin/session  — am I signed in / sign in / sign out
 *   GET            /api/admin/content  — everything the panel edits, including drafts
 *   PUT/DELETE     /api/admin/doc?collection=&slug= — save or delete one item
 *   POST           /api/admin/upload   — photo or PDF upload, returns /media/... path
 * Sign-in: ADMIN_EMAIL + ADMIN_PASSWORD_HASH (or ADMIN_PASSWORD) in app/config.php,
 * and a signed, HttpOnly cookie made with SESSION_SECRET.
 */
declare(strict_types=1);

const ADMIN_COOKIE = 'vh_admin';
const SESSION_DAYS = 30;
const COLLECTIONS = ['properties', 'locations', 'settings'];
const SLUG_RE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
const UPLOAD_TYPES = ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/avif' => 'avif', 'application/pdf' => 'pdf'];
const UPLOAD_MAX = 15 * 1024 * 1024;

function json_out(int $status, $body): void {
  http_response_code($status);
  header('Content-Type: application/json');
  header('Cache-Control: no-store');
  echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  exit;
}

function admin_configured(): bool {
  return (config('ADMIN_PASSWORD_HASH') || config('ADMIN_PASSWORD')) && strlen((string)config('SESSION_SECRET', '')) >= 16;
}

function sign(string $msg): string {
  return rtrim(strtr(base64_encode(hash_hmac('sha256', $msg, (string)config('SESSION_SECRET'), true)), '+/', '-_'), '=');
}

function check_login(string $email, string $password): bool {
  if (!admin_configured()) return false;
  $want = strtolower(trim((string)config('ADMIN_EMAIL', '')));
  $emailOk = hash_equals($want !== '' ? $want : strtolower(trim($email)), strtolower(trim($email)));
  $hash = config('ADMIN_PASSWORD_HASH');
  $passOk = $hash ? password_verify($password, (string)$hash) : hash_equals(hash('sha256', (string)config('ADMIN_PASSWORD')), hash('sha256', $password));
  return $emailOk && $passOk;
}

function is_admin(): bool {
  $cookie = $_COOKIE[ADMIN_COOKIE] ?? '';
  if ($cookie === '' || !admin_configured()) return false;
  [$exp, $sig] = array_pad(explode('.', $cookie, 2), 2, '');
  if ($exp === '' || $sig === '' || (int)$exp < time() * 1000) return false;
  return hash_equals(sign("admin:$exp"), $sig);
}

function is_https(): bool {
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

// Blocks cross-site form posts: write requests must come from this site.
function same_origin(): bool {
  $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
  $self = (is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
  return $origin !== '' && hash_equals($self, $origin);
}

function set_session_cookie(string $value, int $maxAge): void {
  setcookie(ADMIN_COOKIE, $value, ['expires' => $maxAge > 0 ? time() + $maxAge : time() - 3600, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
}

function body_json(): ?array {
  $d = json_decode((string)file_get_contents('php://input'), true);
  return is_array($d) ? $d : null;
}

function doc_path(string $collection, string $slug): string { return CONTENT_DIR . "/$collection/$slug.json"; }

/** Writes a file atomically, so a visitor never reads a half-written item. */
function write_atomic(string $file, string $data): void {
  $dir = dirname($file);
  if (!is_dir($dir)) mkdir($dir, 0775, true);
  $tmp = $dir . '/.' . basename($file) . '.' . bin2hex(random_bytes(4)) . '.tmp';
  if (file_put_contents($tmp, $data, LOCK_EX) === false || !rename($tmp, $file)) {
    @unlink($tmp);
    json_out(500, ['error' => 'Could not save. Check that storage/content is writable.']);
  }
}

function admin_api(string $route): void {
  $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

  if ($route === 'session') {
    if ($method === 'GET') json_out(200, ['signedIn' => is_admin(), 'configured' => admin_configured()]);
    if (!same_origin()) json_out(403, ['error' => 'Wrong origin']);
    if ($method === 'DELETE') { set_session_cookie('', 0); json_out(200, ['signedIn' => false]); }
    if ($method === 'POST') {
      if (!admin_configured()) json_out(503, ['error' => 'Admin login is not set up yet. Add ADMIN_PASSWORD_HASH and SESSION_SECRET in app/config.php.']);
      $b = body_json() ?? [];
      $email = $b['email'] ?? ''; $password = $b['password'] ?? null;
      if (!is_string($email) || !is_string($password) || !check_login($email, $password)) {
        usleep(800000); // slows down password guessing
        json_out(401, ['error' => 'Incorrect email or password']);
      }
      $exp = (string)((time() + SESSION_DAYS * 86400) * 1000);
      set_session_cookie($exp . '.' . sign("admin:$exp"), SESSION_DAYS * 86400);
      json_out(200, ['signedIn' => true]);
    }
    json_out(405, ['error' => 'Method not allowed']);
  }

  if ($route === 'content') {
    if (!is_admin()) json_out(401, ['error' => 'Please sign in']);
    $out = ['properties' => [], 'locations' => [], 'settings' => []];
    foreach (COLLECTIONS as $c) {
      foreach (glob(CONTENT_DIR . "/$c/*.json") ?: [] as $file) {
        $data = json_decode((string)file_get_contents($file), true);
        if (!is_array($data)) continue;
        $out[$c][] = ['slug' => basename($file, '.json'), 'data' => $data, 'updatedAt' => gmdate('Y-m-d H:i:s', (int)filemtime($file))];
      }
    }
    json_out(200, $out);
  }

  if ($route === 'doc') {
    if (!same_origin()) json_out(403, ['error' => 'Wrong origin']);
    if (!is_admin()) json_out(401, ['error' => 'Please sign in again']);
    $collection = (string)($_GET['collection'] ?? '');
    $slug = (string)($_GET['slug'] ?? '');
    if (!in_array($collection, COLLECTIONS, true)) json_out(400, ['error' => 'Unknown section']);
    if (!preg_match(SLUG_RE, $slug) || strlen($slug) > 120) json_out(400, ['error' => 'Invalid web address (slug)']);
    if ($collection === 'settings' && $slug !== 'site') json_out(400, ['error' => 'Invalid settings document']);
    $file = doc_path($collection, $slug);

    if ($method === 'PUT') {
      $b = body_json();
      $data = $b['data'] ?? null;
      if (!is_array($data) || array_is_list($data) && $data !== []) json_out(400, ['error' => 'Nothing to save']);
      // Freshness date for search engines (sitemap lastmod, schema dateModified, "updated" label)
      if ($collection === 'properties') $data['updatedAt'] = gmdate('Y-m-d');
      $text = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
      if (strlen($text) > 200000) json_out(413, ['error' => 'Too much text in one item']);
      if ($collection === 'properties') {
        $id = (string)($data['id'] ?? '');
        if (!preg_match('/^VH-[A-Z][0-9]{3}$/', $id)) json_out(400, ['error' => 'Property ID must look like VH-L001']);
        foreach (glob(CONTENT_DIR . '/properties/*.json') ?: [] as $f) {
          $other = basename($f, '.json');
          if ($other === $slug) continue;
          $d = json_decode((string)file_get_contents($f), true);
          if (($d['id'] ?? null) === $id) json_out(409, ['error' => "Property ID $id is already used by \"$other\""]);
        }
      }
      if (!empty($b['create']) && is_file($file)) json_out(409, ['error' => 'Something with this title already exists. Change the title a little.']);
      write_atomic($file, $text . "\n");
      if ($collection !== 'settings') indexnow($collection === 'properties' ? "/properties/$slug" : "/locations/$slug");
      json_out(200, ['ok' => true, 'slug' => $slug]);
    }

    if ($method === 'DELETE') {
      if ($collection === 'settings') json_out(400, ['error' => 'Settings cannot be deleted']);
      if ($collection === 'locations') {
        foreach (glob(CONTENT_DIR . '/properties/*.json') ?: [] as $f) {
          $d = json_decode((string)file_get_contents($f), true);
          if (($d['location'] ?? null) === $slug) json_out(409, ['error' => 'This location is used by the property "' . basename($f, '.json') . '". Move that property first.']);
        }
      }
      if (is_file($file)) {
        // Keep a copy for 30 days in storage/trash, in case something was deleted by mistake.
        $trash = ROOT_DIR . '/storage/trash';
        if (!is_dir($trash)) mkdir($trash, 0775, true);
        @copy($file, "$trash/$collection-$slug-" . gmdate('Ymd-His') . '.json');
        foreach (glob("$trash/*.json") ?: [] as $old) if (filemtime($old) < time() - 30 * 86400) @unlink($old);
        unlink($file);
      }
      json_out(200, ['ok' => true]);
    }
    json_out(405, ['error' => 'Method not allowed']);
  }

  if ($route === 'upload') {
    if ($method !== 'POST') json_out(405, ['error' => 'Method not allowed']);
    if (!same_origin()) json_out(403, ['error' => 'Wrong origin']);
    if (!is_admin()) json_out(401, ['error' => 'Please sign in again']);
    $f = $_FILES['file'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) json_out(400, ['error' => 'No file received']);
    // Trust the file's real content, not the name or the browser's label.
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    $ext = UPLOAD_TYPES[$type] ?? null;
    if (!$ext) json_out(415, ['error' => 'Only photos (JPG, PNG, WebP) and PDF brochures can be uploaded']);
    if ($f['size'] > UPLOAD_MAX) json_out(413, ['error' => 'File is larger than 15 MB']);
    $base = strtolower(preg_replace('/\.[^.]+$/', '', (string)($_POST['name'] ?? $f['name'])));
    $base = function_exists('iconv') ? (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) : $base;
    $base = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($base)), '-'), 0, 60) ?: 'file';
    $key = gmdate('Y') . '/' . gmdate('m') . '/' . $base . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = ROOT_DIR . '/media/' . $key;
    if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0775, true);
    if (!move_uploaded_file($f['tmp_name'], $dest)) json_out(500, ['error' => 'Could not store the file. Check that the media folder is writable.']);
    @chmod($dest, 0644);
    json_out(200, ['url' => '/media/' . $key]);
  }

  json_out(404, ['error' => 'Not found']);
}

/** Tells Bing, Yandex and other IndexNow engines straight away that a page changed. */
function indexnow(string $path): void {
  $key = config('INDEXNOW_KEY');
  if (!$key || !function_exists('curl_init')) return;
  $host = parse_url(site_url(), PHP_URL_HOST);
  $ch = curl_init('https://api.indexnow.org/indexnow');
  curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
    CURLOPT_POSTFIELDS => json_encode(['host' => $host, 'key' => $key, 'keyLocation' => site_url() . "/$key.txt", 'urlList' => [site_url() . $path, site_url() . '/properties']]),
  ]);
  @curl_exec($ch);
  curl_close($ch);
}
