<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
const METHODS = ['Cash', 'GCash', 'Maya', 'Bank Transfer', 'Other'];
const CONN_TYPES = ['Residential', 'Commercial', 'Institutional', 'Industrial'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function peso($n) { return '₱' . number_format((float)$n, 2); }
function user() { return $_SESSION['user'] ?? null; }
function csrf_token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24)); return $_SESSION['csrf']; }

function json_out(array $d, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $code = 200) { json_out(['ok' => false, 'message' => $msg], $code); }
function ok(array $d = []) { json_out(['ok' => true] + $d); }

/** Boot an API endpoint: login + role + CSRF check. Returns the action name. */
function api_boot(array $roles): string {
    if (empty($_SESSION['user'])) fail('Session expired. Please log in again.', 401);
    if (!in_array($_SESSION['user']['role'], $roles, true)) fail('You are not allowed to perform this action.', 403);
    $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $t)) fail('Invalid request token. Refresh the page.', 403);
    return $_POST['action'] ?? '';
}
function require_page(array $roles) {
    if (empty($_SESSION['user'])) { header('Location: ' . BASE_URL . 'login.php'); exit; }
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        if (($_SESSION['user']['role'] ?? '') === 'consumer') { header('Location: ' . BASE_URL . 'portal.php'); exit; }
        http_response_code(403);
        exit('<h3 style="font-family:sans-serif;padding:40px">403 – You do not have access to this page. <a href="' . BASE_URL . 'index.php">Back</a></h3>');
    }
}
function can(array $roles) { return in_array($_SESSION['user']['role'] ?? '', $roles, true); }

function log_activity(string $action, string $module, string $details = '') {
    try {
        $u = user();
        db()->prepare('INSERT INTO activity_logs (user_id, username, action, module, details, ip) VALUES (?,?,?,?,?,?)')
            ->execute([$u['id'] ?? null, $u['username'] ?? null, $action, $module, mb_substr($details, 0, 500), $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {}
}

function setting(string $key, $default = null) {
    static $all = null;
    if ($all === null) $all = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $all[$key] ?? $default;
}

define('BRAND_DIR', __DIR__ . '/../uploads/branding/');
/** Web URL of the uploaded district logo, or null when none is set. */
function logo_url(): ?string {
    $f = (string)setting('district_logo', '');
    if ($f === '' || !is_file(BRAND_DIR . basename($f))) return null;
    return BASE_URL . 'logo.php?v=' . rawurlencode(basename($f));
}

/** Saves the district name/address/contact and the optional logo upload. Returns an error message, or null on success. */
function save_district_profile(): ?string {
    $pdo = db();
    $name = post_str('district_name', 120); $addr = post_str('district_address', 200); $contact = post_str('district_contact', 120);
    if ($name === '') return 'The water district name is required.';
    $old = basename((string)q_val("SELECT setting_value FROM settings WHERE setting_key='district_logo'"));
    $newLogo = null;
    if (!empty($_POST['remove_logo'])) $newLogo = '';
    if (!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['logo'];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return 'The logo is too large for the server (limit ' . ini_get('upload_max_filesize') . '). Use a smaller image.';
        if ($f['error'] !== UPLOAD_ERR_OK) return 'The logo did not upload. Please try again.';
        if ($f['size'] > 2097152) return 'The logo is larger than 2 MB.';
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][$mime] ?? null;
        if (!$ext || !@getimagesize($f['tmp_name'])) return 'The logo must be a PNG, JPG or WEBP image.';
        if (!is_dir(BRAND_DIR) && !mkdir(BRAND_DIR, 0775, true)) return 'Could not create the uploads/branding folder.';
        $file = 'logo_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], BRAND_DIR . $file)) return 'The logo could not be saved. Check that the uploads/branding folder exists and is writable.';
        $newLogo = $file;
    }
    $put = function ($k, $v) use ($pdo) { $pdo->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?,?)')->execute([$k, $v]); };
    $put('district_name', $name); $put('district_address', $addr); $put('district_contact', $contact);
    if ($newLogo !== null) {
        $put('district_logo', $newLogo);
        if ($old !== '') @unlink(BRAND_DIR . $old);
    }
    log_activity('save_profile', 'settings', 'District profile updated: ' . $name . ($newLogo === null ? '' : ($newLogo === '' ? ' (logo removed)' : ' (logo changed)')));
    return null;
}
/** URL of a static asset with a cache-busting version so browsers never keep an old copy. */
function asset(string $path): string { return BASE_URL . $path . '?v=' . (@filemtime(__DIR__ . '/../' . $path) ?: 1); }

const COMPLAINT_CATEGORIES = ['No water supply', 'Low water pressure', 'Leak / broken pipe', 'Dirty or discolored water', 'Water quality concern', 'Meter problem', 'Billing concern', 'Illegal connection', 'Other'];
define('COMPLAINT_DIR', __DIR__ . '/../uploads/complaints/');
/** Creates the complaints table if it does not exist yet (so existing installs need no manual SQL). */
function ensure_complaints_table(): void {
    static $done = false; if ($done) return; $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS complaints (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      ticket_no VARCHAR(30) NOT NULL UNIQUE,
      email VARCHAR(120) NOT NULL,
      full_name VARCHAR(120) NOT NULL,
      contact_no VARCHAR(30) NOT NULL,
      meter_no VARCHAR(30) NULL,
      consumer_id INT NULL,
      location VARCHAR(255) NOT NULL,
      category VARCHAR(60) NOT NULL,
      issue_date DATE NOT NULL,
      description TEXT NOT NULL,
      photo_file VARCHAR(80) NULL,
      status ENUM('new','in_progress','resolved') NOT NULL DEFAULT 'new',
      admin_notes VARCHAR(500) NULL,
      handled_by INT NULL,
      ip VARCHAR(45) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      resolved_at DATETIME NULL,
      INDEX (status), INDEX (created_at), INDEX (ip)
    ) ENGINE=InnoDB");
}
function new_complaints_count(): int {
    try { ensure_complaints_table(); return (int)q_val("SELECT COUNT(*) FROM complaints WHERE status='new'"); } catch (Throwable $e) { return 0; }
}

function post_str(string $k, int $max = 255): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function post_num(string $k): float { return (float)str_replace(',', '', (string)($_POST[$k] ?? 0)); }
function valid_period(string $p): bool { return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p); }
function valid_date(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

function gen_account_no(): string {
    $pre = 'WD-' . date('Y') . '-';
    $st = db()->prepare('SELECT account_no FROM consumers WHERE account_no LIKE ? ORDER BY account_no DESC LIMIT 1');
    $st->execute([$pre . '%']);
    $last = $st->fetchColumn();
    return $pre . str_pad($last ? ((int)substr($last, -4) + 1) : 1, 4, '0', STR_PAD_LEFT);
}
function gen_reference(): string { return 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }

/** Tiered water charge with minimum charge applied. */
function calc_water_charge(string $type, float $m3): float {
    $pdo = db();
    $t = $pdo->prepare('SELECT tier_from, tier_to, rate_per_m3 FROM water_rates WHERE connection_type = ? ORDER BY tier_from');
    $t->execute([$type]);
    $total = 0.0;
    foreach ($t->fetchAll() as $r) {
        $from = (float)$r['tier_from'];
        $to = $r['tier_to'] === null ? INF : (float)$r['tier_to'];
        if ($m3 > $from) $total += (min($m3, $to) - $from) * (float)$r['rate_per_m3'];
    }
    $m = $pdo->prepare('SELECT min_charge FROM minimum_charges WHERE connection_type = ?');
    $m->execute([$type]);
    return round(max($total, (float)($m->fetchColumn() ?: 0)), 2);
}

/** Recompute amount_paid / balance / status of a bill from verified payments only. */
function refresh_bill(int $billId) {
    $pdo = db();
    $b = $pdo->prepare('SELECT total_amount, status FROM bills WHERE id = ?');
    $b->execute([$billId]);
    $bill = $b->fetch();
    if (!$bill || $bill['status'] === 'carried') return;
    $p = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE bill_id = ? AND status = 'verified'");
    $p->execute([$billId]);
    $paid = (float)$p->fetchColumn();
    $bal = max(round((float)$bill['total_amount'] - $paid, 2), 0);
    $status = $bal <= 0.004 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
    $pdo->prepare('UPDATE bills SET amount_paid = ?, balance = ?, status = ? WHERE id = ?')->execute([$paid, $bal, $status, $billId]);
}

/** Recompute total from components (after reading correction / adjustment). */
function recalc_bill_totals(int $billId, ?float $newCharge = null) {
    $pdo = db();
    if ($newCharge !== null) $pdo->prepare('UPDATE bills SET water_charge = ? WHERE id = ?')->execute([$newCharge, $billId]);
    $pdo->prepare('UPDATE bills SET total_amount = ROUND(water_charge + previous_balance + penalty - adjustment, 2) WHERE id = ?')->execute([$billId]);
    refresh_bill($billId);
}

function paginate(int $total, int $per, int $page): array {
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}

function only(array $roles) { if (!can($roles)) fail('You are not allowed to perform this action.', 403); }
function q_all(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q_one(string $sql, array $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s->fetch(); }
function q_val(string $sql, array $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s->fetchColumn(); }

/** Consumer portal: adds the 'consumer' role and users.consumer_id on existing installs (no manual SQL needed). */
function ensure_portal_schema(): void {
    static $done = false; if ($done) return; $done = true;
    $pdo = db();
    if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'consumer_id'")->fetch())
        $pdo->exec("ALTER TABLE users ADD COLUMN consumer_id INT NULL AFTER role, ADD INDEX idx_user_consumer (consumer_id)");
    $role = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if ($role && strpos((string)$role['Type'], 'consumer') === false)
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','cashier','meter_reader','consumer') NOT NULL DEFAULT 'cashier'");
}
/** True when the logged-in user is a consumer who owns the given consumer_id. */
function consumer_owns(int $consumerId): bool {
    return ($_SESSION['user']['role'] ?? '') === 'consumer' && (int)($_SESSION['user']['consumer_id'] ?? 0) === $consumerId;
}
