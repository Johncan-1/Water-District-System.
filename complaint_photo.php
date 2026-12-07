<?php
require_once __DIR__ . '/includes/functions.php';
require_page(['admin', 'cashier', 'consumer']);
$row = q_one('SELECT photo_file, consumer_id FROM complaints WHERE id=?', [(int)($_GET['id'] ?? 0)]);
if ($row && ($_SESSION['user']['role'] ?? '') === 'consumer' && !consumer_owns((int)$row['consumer_id'])) { http_response_code(403); exit('Not allowed.'); }
$f = $row['photo_file'] ?? null;
$path = $f ? realpath(COMPLAINT_DIR . basename($f)) : false;
if (!$path || !is_file($path)) { http_response_code(404); exit('No photo on file.'); }
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$type = $types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
if (!$type) { http_response_code(404); exit; }
header('Content-Type: ' . $type);
header('X-Content-Type-Options: nosniff');
readfile($path);
