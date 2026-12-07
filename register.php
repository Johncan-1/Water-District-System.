<?php
// PUBLIC page: a consumer creates an online account. Identity is checked against the district's records:
// account number + meter number + contact number must all match the same registered consumer.
require_once __DIR__ . '/includes/functions.php';
if (!empty($_SESSION['user'])) { header('Location: ' . BASE_URL . 'portal.php'); exit; }
$err = ''; $old = $_POST;
try { ensure_portal_schema(); $district = setting('district_name', 'Water District'); $logo = logo_url(); }
catch (Throwable $e) { $district = 'Water District'; $logo = null; $err = 'The system database is not ready. Please contact the water district office.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $acct = strtoupper(post_str('account_no', 20)); $meter = strtoupper(post_str('meter_no', 30)); $phone = post_str('contact_no', 30);
    $email = post_str('email', 120); $un = post_str('username', 30); $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) $err = 'Your session expired. Please try again.';
    elseif ((int)q_val("SELECT COUNT(*) FROM activity_logs WHERE action='register_fail' AND ip=? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)", [$ip]) >= 8) $err = 'Too many failed attempts from this device. Please try again in an hour or visit the office.';
    elseif ($acct === '' || $meter === '' || $phone === '') $err = 'Enter your account number, meter number and contact number.';
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
    elseif (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $un)) $err = 'Username: 4-30 letters, numbers, dot or underscore.';
    elseif (strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
    elseif ($pw !== $pw2) $err = 'The two passwords do not match.';
    else {
        $c = q_one('SELECT c.*, m.meter_no FROM consumers c JOIN meters m ON m.consumer_id=c.id WHERE c.account_no=? AND m.meter_no=?', [$acct, $meter]);
        $digits = fn($s) => substr(preg_replace('/\D/', '', (string)$s), -7);
        if (!$c || strlen($digits($phone)) < 7 || $digits($phone) !== $digits($c['contact_no'])) {
            log_activity('register_fail', 'auth', 'No match for account ' . $acct);
            $err = 'We could not match those details. Check the account number, meter number and contact number exactly as shown on your bill / registered with the office.';
        } elseif ($c['status'] !== 'active') $err = 'This water connection is inactive. Please contact the district office.';
        elseif (q_val('SELECT id FROM users WHERE consumer_id=?', [$c['id']])) $err = 'An online account already exists for this consumer. Sign in instead, or ask the office to reset your password.';
        elseif (q_val('SELECT id FROM users WHERE username=?', [$un])) $err = 'That username is taken. Please choose another.';
        else {
            db()->prepare("INSERT INTO users (username, password, full_name, role, consumer_id) VALUES (?,?,?,'consumer',?)")->execute([$un, password_hash($pw, PASSWORD_DEFAULT), $c['full_name'], $c['id']]);
            if ($email !== '' && trim((string)$c['email']) === '') db()->prepare('UPDATE consumers SET email=? WHERE id=?')->execute([$email, $c['id']]);
            log_activity('register', 'auth', "Portal account created for {$c['account_no']} ($un)");
            header('Location: ' . BASE_URL . 'login.php?registered=1'); exit;
        }
    }
}
$v = fn($k) => e($old[$k] ?? '');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create your account · <?= e($district) ?></title>
<?php if ($logo): ?><link rel="icon" href="<?= e($logo) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet"></head>
<body class="cmp-body"><div class="cmp-wrap">
  <div class="cardx text-center mb-3">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" class="cmp-logo" alt=""><?php else: ?><span class="drop mx-auto mb-2" style="width:64px;height:64px;font-size:1.6rem"><i class="fa-solid fa-droplet"></i></span><?php endif; ?>
    <h4 class="fw-bold mb-0"><?= e($district) ?></h4><div class="text-muted small">Consumer Online Account</div>
  </div>
  <form method="post" class="cardx" novalidate>
    <h5 class="fw-bold">Create your account</h5>
    <p class="text-muted small">Use the details printed on your water bill. They must match the district's records so only you can access your account.</p>
    <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Account number *</label><input name="account_no" class="form-control mono text-uppercase" placeholder="WD-2026-0001" required maxlength="20" value="<?= $v('account_no') ?>"></div>
      <div class="col-md-6"><label class="form-label">Water meter number *</label><input name="meter_no" class="form-control mono text-uppercase" placeholder="WM-100201" required maxlength="30" value="<?= $v('meter_no') ?>"></div>
      <div class="col-md-6"><label class="form-label">Contact number registered with the office *</label><input name="contact_no" class="form-control" inputmode="tel" required maxlength="30" value="<?= $v('contact_no') ?>"></div>
      <div class="col-md-6"><label class="form-label">Email <span class="text-muted fw-normal">(optional)</span></label><input type="email" name="email" class="form-control" maxlength="120" value="<?= $v('email') ?>"></div>
      <div class="col-12"><hr class="my-1"></div>
      <div class="col-md-4"><label class="form-label">Choose a username *</label><input name="username" class="form-control" required maxlength="30" autocomplete="username" value="<?= $v('username') ?>"></div>
      <div class="col-md-4"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
      <div class="col-md-4"><label class="form-label">Confirm password *</label><input type="password" name="password2" class="form-control" required minlength="8" autocomplete="new-password"></div>
    </div>
    <button class="btn btn-primary w-100 py-2 mt-4"><i class="fa-solid fa-user-plus me-1"></i> Create account</button>
    <div class="text-center mt-3 small"><a href="<?= BASE_URL ?>login.php">Already registered? Sign in</a></div>
  </form>
</div></body></html>
