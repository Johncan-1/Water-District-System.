<?php
// Database configuration (XAMPP defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'water_system');
define('DB_USER', 'root');
define('DB_PASS', 'root');
date_default_timezone_set('Asia/Manila');

// Auto-detect the web path of the project (e.g. /water-system/)
$__root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', rtrim(substr($__root, strlen($__doc)), '/') . '/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/proofs/');

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+08:00'");
    }
    return $pdo;
}
