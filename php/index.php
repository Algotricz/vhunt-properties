<?php
/**
 * V Hunt Properties: front controller. Apache sends every request that is not a real file here
 * (see .htaccess). Works on any PHP 8.1+ host (Hostinger, cPanel) with no database.
 */
declare(strict_types=1);
// Local testing with `php -S localhost:8000 index.php`: let the built-in server send real files.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) return false;
require __DIR__ . '/app/lib.php';
require __DIR__ . '/app/components.php';
require __DIR__ . '/app/layout.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
// One address per page: drop trailing slashes (trailingSlash: 'never'), keep the query string.
if ($path !== '/' && substr($path, -1) === '/') {
  $q = $_SERVER['QUERY_STRING'] ?? '';
  header('Location: ' . rtrim($path, '/') . ($q !== '' ? '?' . $q : ''), true, 301);
  exit;
}
$view = fn(string $name, array $vars = []) => (function () use ($name, $vars) { extract($vars); require APP_DIR . '/views/pages/' . $name . '.php'; })();
$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

switch (true) {
  case $path === '/': $view('home'); break;
  case $path === '/properties': $view('listings', ['category' => null]); break;
  case $path === '/properties/land': $view('listings', ['category' => 'land']); break;
  case $path === '/properties/houses': $view('listings', ['category' => 'house']); break;
  case (bool)preg_match("#^/properties/($slug)$#", $path, $m): $view('property', ['slug' => $m[1]]); break;
  case $path === '/locations': $view('locations'); break;
  case (bool)preg_match("#^/locations/($slug)$#", $path, $m): $view('location', ['slug' => $m[1]]); break;
  case $path === '/blog': $view('blog'); break;
  case (bool)preg_match("#^/blog/($slug)$#", $path, $m): $view('post', ['slug' => $m[1]]); break;
  case in_array($path, ['/about', '/contact', '/sell-property', '/land-price-calculator', '/privacy-policy', '/terms'], true): $view(substr($path, 1)); break;
  case $path === '/robots.txt': $view('robots'); break;
  case $path === '/llms.txt': $view('llms'); break;
  case $path === '/llms-full.txt': $view('llms-full'); break;
  case $path === '/sitemap-index.xml': $view('sitemap-index'); break;
  case $path === '/sitemap-0.xml': $view('sitemap'); break;
  case $path === '/admin': header('Location: /admin/', true, 301); break;
  case $path === '/api/lead': require APP_DIR . '/api/lead.php'; break;
  case (bool)preg_match('#^/api/admin/(session|content|doc|upload)$#', $path, $m): require APP_DIR . '/api/admin.php'; admin_api($m[1]); break;
  default: not_found();
}
