<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$auto = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . 'complaint.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!can(['admin'])) { http_response_code(403); exit('Only the administrator can change this.'); }
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) $_SESSION['qr_flash'] = ['danger', 'Your session expired. Please try again.'];
    else {
        $u = trim((string)($_POST['complaint_url'] ?? ''));
        if ($u === '') {
            db()->prepare("DELETE FROM settings WHERE setting_key='complaint_url'")->execute();
            $_SESSION['qr_flash'] = ['success', 'Address reset to the automatic one.'];
        } elseif (!preg_match('#^https?://#i', $u) || !filter_var($u, FILTER_VALIDATE_URL) || strlen($u) > 255) {
            $_SESSION['qr_flash'] = ['danger', 'Enter a full web address that starts with http:// or https://'];
        } else {
            db()->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?,?)')->execute(['complaint_url', $u]);
            log_activity('save_complaint_url', 'settings', $u);
            $_SESSION['qr_flash'] = ['success', 'QR address saved.'];
        }
    }
    header('Location: ' . BASE_URL . 'complaint_qr.php'); exit;
}

$url = (string)setting('complaint_url', '') ?: $auto;
$isLocal = (bool)preg_match('#^https?://(localhost|127\.|\[::1\])#i', $url);
$lan = @gethostbyname(gethostname());
$lanUrl = ($lan && filter_var($lan, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($lan, '127.') !== 0) ? $scheme . '://' . $lan . BASE_URL . 'complaint.php' : '';
$logo = logo_url();
$pageTitle = 'Complaint QR Code'; $active = 'complaints'; $pageJs = 'complaint_qr';
include __DIR__ . '/includes/header.php';
if (!empty($_SESSION['qr_flash'])) { [$ft, $fm] = $_SESSION['qr_flash']; unset($_SESSION['qr_flash']); echo '<div class="alert alert-' . e($ft) . ' alert-dismissible fade show no-print">' . e($fm) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'; }
?>
<div class="row g-3">
  <div class="col-lg-5 no-print">
    <div class="cardx mb-3"><h6><i class="fa-solid fa-link"></i> Where the QR code leads</h6>
      <form method="post" action="complaint_qr.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label class="form-label small">Complaint form address</label>
        <input name="complaint_url" id="qrUrl" class="form-control mb-2" maxlength="255" value="<?= e($url) ?>" <?= can(['admin']) ? '' : 'readonly' ?>>
        <?php if (can(['admin'])): ?><button class="btn btn-primary btn-sm">Save address</button>
        <button class="btn btn-outline-secondary btn-sm" name="complaint_url" value="" onclick="return confirm('Go back to the automatic address?')">Use automatic</button><?php endif; ?>
      </form>
      <?php if ($isLocal): ?><div class="alert alert-warning small mt-3 mb-0"><b>Phones cannot open "localhost".</b> This address only works on this computer.
        To let consumers scan it, use an address they can reach:
        <ul class="mb-1 mt-1"><?php if ($lanUrl): ?><li>Same Wi-Fi / office network: <a href="#" id="useLan" data-url="<?= e($lanUrl) ?>"><?= e($lanUrl) ?></a> (click to try it, then Save)</li><?php endif; ?>
        <li>Anyone on the internet: your website or hosting address, e.g. <span class="mono">https://yourdomain.gov.ph<?= e(BASE_URL) ?>complaint.php</span></li></ul></div>
      <?php else: ?><div class="alert alert-success small mt-3 mb-0">This address can be opened from other devices. Scan the code with a phone to test it before printing.</div><?php endif; ?>
    </div>
    <div class="cardx"><h6><i class="fa-solid fa-print"></i> Post it</h6>
      <button class="btn btn-primary" id="btnPrint"><i class="fa-solid fa-print"></i> Print poster</button>
      <a class="btn btn-outline-secondary" id="btnDl" download="complaint-qr.png" href="#"><i class="fa-solid fa-download"></i> Download QR image</a>
      <div class="form-text mt-2">The QR code updates as you edit the address. Print on A4 for bulletin boards, or share the image on the district's Facebook page.</div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="qr-poster">
      <?php if ($logo): ?><img src="<?= e($logo) ?>" class="cmp-logo" alt=""><?php endif; ?>
      <div class="fw-bold fs-5"><?= e(setting('district_name', 'Water District')) ?></div>
      <h2 class="qr-title">REPORT A WATER PROBLEM</h2>
      <p class="mb-3">No water? Leak? Dirty water? Scan the QR code with your phone camera to file a complaint.</p>
      <div class="qr-box"><div id="qrBox" data-url="<?= e($url) ?>"></div></div>
      <div class="small text-muted mt-3 mono" id="qrText"><?= e($url) ?></div>
      <?php if (setting('district_contact')): ?><div class="small mt-2"><i class="fa-solid fa-phone"></i> <?= e(setting('district_contact')) ?></div><?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
