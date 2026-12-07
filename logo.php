<?php
// Public: serves the district logo (the login page needs it before sign-in).
require_once __DIR__ . '/includes/functions.php';
try { $f = basename((string)setting('district_logo', '')); } catch (Throwable $e) { $f = ''; }
$path = $f !== '' ? realpath(BRAND_DIR . $f) : false;
if (!$path || !is_file($path)) { http_response_code(404); exit; }
$types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];
$type = $types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
if (!$type) { http_response_code(404); exit; }
header('Content-Type: ' . $type);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
readfile($path);
