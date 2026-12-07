<?php
require_once __DIR__ . '/includes/functions.php';
$error = '';
if (!empty($_SESSION['user'])) { header('Location: ' . BASE_URL . (($_SESSION['user']['role'] ?? '') === 'consumer' ? 'portal.php' : 'index.php')); exit; }
$notice = isset($_GET['registered']) ? 'Account created. You can now sign in.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) { $error = 'Invalid session. Please try again.'; }
    else {
        try {
            ensure_portal_schema();
            $st = db()->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
            $st->execute([trim($_POST['username'] ?? '')]);
            $row = $st->fetch();
            if ($row && password_verify($_POST['password'] ?? '', $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => $row['id'], 'username' => $row['username'], 'full_name' => $row['full_name'], 'role' => $row['role'], 'consumer_id' => $row['consumer_id'] ?? null];
                db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$row['id']]);
                log_activity('login', 'auth', 'User logged in');
                header('Location: ' . BASE_URL . ($row['role'] === 'consumer' ? 'portal.php' : 'index.php')); exit;
            }
            $error = 'Incorrect username or password.';
        } catch (Throwable $e) { $error = 'Database error: import database.sql first and check config/db.php.'; }
    }
}
try { $district = setting('district_name', 'Water District'); $logo = logo_url(); } catch (Throwable $e) { $district = 'Water District'; $logo = null; }
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · <?= e($district) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet"></head>
<body class="login-body">
<div class="login-wrap">
  <section class="login-intro">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" class="login-logo" alt=""><?php else: ?><span class="drop"><i class="fa-solid fa-droplet"></i></span><?php endif; ?>
    <h1><?= e($district) ?></h1>
    <p>Meter readings, billing and collections for the district, kept in one place.</p>
    <div class="login-tags"><span>Readings</span><span>Billing</span><span>Payments</span><span>Reports</span></div>
  </section>
  <form method="post" class="login-card">
    <h3>Sign in</h3><p class="text-muted mb-4">Water Monitoring &amp; Payment Management</p>
    <?php if ($notice): ?><div class="alert alert-success py-2"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label class="form-label" for="u">Username</label>
    <input id="u" name="username" class="form-control mb-3" required autofocus autocomplete="username">
    <label class="form-label" for="p">Password</label>
    <div class="pw-wrap mb-4"><input id="p" name="password" type="password" class="form-control" required autocomplete="current-password">
      <button type="button" class="pw-toggle" id="pwt" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
    <button class="btn btn-primary w-100 py-2">Sign in</button>
    <div class="login-or">or</div>
    <a href="<?= BASE_URL ?>complaint.php" class="btn btn-outline-primary w-100 py-2"><i class="fa-solid fa-triangle-exclamation me-1"></i> Report a water problem</a>
    <div class="text-center mt-3 small">Water consumer? <a href="<?= BASE_URL ?>register.php" class="fw-bold">Create your online account</a> to pay bills and track complaints.</div>
  </form>
</div>
<script>
document.getElementById('pwt').addEventListener('click', function () {
  var p = document.getElementById('p'), show = p.type === 'password';
  p.type = show ? 'text' : 'password';
  this.innerHTML = '<i class="fa-regular fa-eye' + (show ? '-slash' : '') + '"></i>';
  this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
});
</script>
</body></html>
