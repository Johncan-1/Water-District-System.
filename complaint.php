<?php
// PUBLIC page: consumers report water problems here (no login). Complaints land in the staff "Complaints" page.
require_once __DIR__ . '/includes/functions.php';
$err = ''; $old = []; $done = '';
try { ensure_complaints_table(); $district = setting('district_name', 'Water District'); $logo = logo_url(); }
catch (Throwable $e) { $district = 'Water District'; $logo = null; $err = 'The system database is not ready. Please contact the water district office.'; }

if (isset($_GET['done']) && preg_match('/^CMP-[0-9A-Z-]{2,30}$/', (string)$_GET['done'])) $done = $_GET['done'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {
    $old = $_POST;
    if (empty($_POST) && empty($_FILES)) {
        $err = 'The photo is too big for the server (limit ' . ini_get('post_max_size') . '). Please use a smaller image.';
    } elseif (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        $err = 'Your session expired. Please try again.';
    } elseif (trim((string)($_POST['website'] ?? '')) !== '') {          // hidden spam trap
        header('Location: ' . BASE_URL . 'complaint.php?done=CMP-OK'); exit;
    } else {
        $email = post_str('email', 120); $name = post_str('full_name', 120); $phone = post_str('contact_no', 30);
        $meter = post_str('meter_no', 30); $loc = post_str('location', 255); $cat = (string)($_POST['category'] ?? '');
        $since = (string)($_POST['issue_date'] ?? ''); $desc = post_str('description', 1000);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
        elseif ($name === '') $err = 'Please enter the contact person\'s full name.';
        elseif (!preg_match('/^[0-9+\-() ]{7,20}$/', $phone)) $err = 'Please enter a valid contact number.';
        elseif ($loc === '') $err = 'Please enter the exact location (barangay and street or landmark).';
        elseif (!in_array($cat, COMPLAINT_CATEGORIES, true)) $err = 'Please choose an issue category.';
        elseif (!valid_date($since) || $since > date('Y-m-d')) $err = 'Please enter the date the issue started (not a future date).';
        elseif (mb_strlen($desc) < 10) $err = 'Please describe the issue in a few words (at least 10 characters).';
        elseif ((int)q_val('SELECT COUNT(*) FROM complaints WHERE ip=? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [$ip]) >= 5) $err = 'Too many reports from this device. Please try again later or call the office.';
        else {
            $photo = null;
            if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $f = $_FILES['photo'];
                if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) $err = 'The photo is too large (limit ' . ini_get('upload_max_filesize') . '). Please use a smaller image.';
                elseif ($f['error'] !== UPLOAD_ERR_OK) $err = 'The photo did not upload. Please try again.';
                elseif ($f['size'] > 2097152) $err = 'The photo is larger than 2 MB.';
                else {
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                    $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][$mime] ?? null;
                    if (!$ext || !@getimagesize($f['tmp_name'])) $err = 'The photo must be a PNG, JPG or WEBP image.';
                    elseif (!is_dir(COMPLAINT_DIR) && !mkdir(COMPLAINT_DIR, 0775, true)) $err = 'The photo could not be stored. Please contact the office.';
                    else {
                        $photo = 'cmp_' . bin2hex(random_bytes(8)) . '.' . $ext;
                        if (!move_uploaded_file($f['tmp_name'], COMPLAINT_DIR . $photo)) { $photo = null; $err = 'The photo could not be saved. Please try again.'; }
                    }
                }
            }
            if (!$err) {
                $cid = $meter !== '' ? q_val('SELECT consumer_id FROM meters WHERE meter_no=?', [$meter]) : null;
                $ticket = 'CMP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                db()->prepare('INSERT INTO complaints (ticket_no, email, full_name, contact_no, meter_no, consumer_id, location, category, issue_date, description, photo_file, ip) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$ticket, $email, $name, $phone, $meter ?: null, $cid ?: null, $loc, $cat, $since, $desc, $photo, $ip]);
                header('Location: ' . BASE_URL . 'complaint.php?done=' . $ticket); exit;
            }
        }
    }
}
$v = fn($k) => e($old[$k] ?? '');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Report a water problem · <?= e($district) ?></title>
<?php if ($logo): ?><link rel="icon" href="<?= e($logo) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet"></head>
<body class="cmp-body"><div class="cmp-wrap">
  <div class="cardx text-center mb-3">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" class="cmp-logo" alt=""><?php else: ?><span class="drop mx-auto mb-2" style="width:64px;height:64px;font-size:1.6rem"><i class="fa-solid fa-droplet"></i></span><?php endif; ?>
    <h4 class="fw-bold mb-0"><?= e($district) ?></h4><div class="text-muted small">Consumer Complaints &amp; Service Requests</div>
  </div>
<?php if ($done): ?>
  <div class="cardx text-center py-4"><div class="fs-1 text-success"><i class="fa-solid fa-circle-check"></i></div>
    <h5 class="fw-bold">Thank you! Your report was sent.</h5>
    <?php if ($done !== 'CMP-OK'): ?><p class="mb-1">Your reference number:</p><p class="fs-4 mono fw-bold"><?= e($done) ?></p><?php endif; ?>
    <p class="text-muted">Our staff have been notified and will contact you using the number you provided.</p>
    <a class="btn btn-primary" href="<?= BASE_URL ?>complaint.php">Send another report</a></div>
<?php else: ?>
  <form method="post" enctype="multipart/form-data" class="cardx" novalidate>
    <p class="text-muted">Please fill out this form to report water service issues, leaks, water quality concerns, or maintenance requests. <span class="text-danger">*</span> means required.</p>
    <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" required maxlength="120" value="<?= $v('email') ?>"></div>
      <div class="col-md-6"><label class="form-label">Contact person (full name) <span class="text-danger">*</span></label><input name="full_name" class="form-control" required maxlength="120" value="<?= $v('full_name') ?>"></div>
      <div class="col-md-6"><label class="form-label">Contact number (mobile no.) <span class="text-danger">*</span></label><input name="contact_no" class="form-control" required maxlength="20" inputmode="tel" value="<?= $v('contact_no') ?>"></div>
      <div class="col-md-6"><label class="form-label">Water meter no.</label><input name="meter_no" class="form-control" maxlength="30" value="<?= $v('meter_no') ?>"><div class="form-text">Optional. It is printed on your bill.</div></div>
      <div class="col-12"><label class="form-label">Exact location (barangay &amp; street / landmark) <span class="text-danger">*</span></label><input name="location" class="form-control" required maxlength="255" value="<?= $v('location') ?>"></div>
      <div class="col-md-6"><label class="form-label">Issue category <span class="text-danger">*</span></label><select name="category" class="form-select" required><option value="">Choose</option>
        <?php foreach (COMPLAINT_CATEGORIES as $c): ?><option <?= ($old['category'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label class="form-label">Since when? (date the issue started) <span class="text-danger">*</span></label><input type="date" name="issue_date" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= $v('issue_date') ?>"></div>
      <div class="col-12"><label class="form-label">Brief description of the issue <span class="text-danger">*</span></label><textarea name="description" class="form-control" rows="4" required maxlength="1000"><?= $v('description') ?></textarea></div>
      <div class="col-12"><label class="form-label">Picture of the issue</label><input type="file" name="photo" class="form-control" accept="image/png,image/jpeg,image/webp"><div class="form-text">Optional. PNG, JPG or WEBP, up to 2 MB.</div></div>
    </div>
    <button class="btn btn-primary w-100 py-2 mt-4"><i class="fa-solid fa-paper-plane"></i> Submit report</button>
    <div class="text-center mt-3"><a href="<?= BASE_URL ?>login.php" class="small text-muted">Staff sign in</a></div>
  </form>
<?php endif; ?>
</div></body></html>
