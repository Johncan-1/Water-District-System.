<?php
require_once __DIR__ . '/includes/functions.php';
require_page(['admin', 'cashier', 'consumer']);
$row = q_one('SELECT proof_file, consumer_id FROM payments WHERE id=?', [(int)($_GET['id'] ?? 0)]);
if ($row && ($_SESSION['user']['role'] ?? '') === 'consumer' && !consumer_owns((int)$row['consumer_id'])) { http_response_code(403); exit('Not allowed.'); }
$f = $row['proof_file'] ?? null;
$path = $f ? realpath(UPLOAD_DIR . basename($f)) : false;
if (!$path || !is_file($path)) { http_response_code(404); exit('No proof on file.'); }
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
header('Content-Type: ' . ($types[pathinfo($path, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
readfile($path);
