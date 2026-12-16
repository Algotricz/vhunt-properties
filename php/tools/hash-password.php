<?php
// Usage: php tools/hash-password.php 'new admin password'  → paste the output into app/config.php as ADMIN_PASSWORD_HASH
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$pw = $argv[1] ?? '';
if (strlen($pw) < 10) { fwrite(STDERR, "Use a password of at least 10 characters.\n"); exit(1); }
echo password_hash($pw, PASSWORD_DEFAULT), "\n";
