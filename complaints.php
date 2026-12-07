<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
ensure_complaints_table();
const CSTATUS = ['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = (string)($_POST['status'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) $_SESSION['cmp_flash'] = ['danger', 'Your session expired. Please try again.'];
    elseif (!isset(CSTATUS[$st]) || !$id) $_SESSION['cmp_flash'] = ['danger', 'Invalid update.'];
    else {
        db()->prepare("UPDATE complaints SET status=?, admin_notes=?, handled_by=?, resolved_at = CASE WHEN ?='resolved' THEN COALESCE(resolved_at, NOW()) ELSE NULL END WHERE id=?")
            ->execute([$st, post_str('admin_notes', 500) ?: null, user()['id'], $st, $id]);
        log_activity('complaint_update', 'complaints', 'ticket id ' . $id . ' -> ' . $st);
        $_SESSION['cmp_flash'] = ['success', 'Complaint updated.'];
    }
    header('Location: ' . BASE_URL . 'complaints.php' . (!empty($_GET['status']) ? '?status=' . urlencode((string)$_GET['status']) : '')); exit;
}

$filter = isset(CSTATUS[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$counts = array_fill_keys(array_keys(CSTATUS), 0);
foreach (q_all('SELECT status, COUNT(*) n FROM complaints GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
$rows = q_all('SELECT c.*, co.full_name consumer_name, co.account_no, u.full_name handler FROM complaints c LEFT JOIN consumers co ON co.id=c.consumer_id LEFT JOIN users u ON u.id=c.handled_by '
    . ($filter ? 'WHERE c.status=? ' : '') . "ORDER BY (c.status='resolved'), c.id DESC LIMIT 200", $filter ? [$filter] : []);

$pageTitle = 'Consumer Complaints'; $active = 'complaints';
include __DIR__ . '/includes/header.php';
if (!empty($_SESSION['cmp_flash'])) { [$ft, $fm] = $_SESSION['cmp_flash']; unset($_SESSION['cmp_flash']); echo '<div class="alert alert-' . e($ft) . ' alert-dismissible fade show">' . e($fm) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'; }
?>
<div class="toolbar">
  <a class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="complaints.php">All (<?= array_sum($counts) ?>)</a>
  <?php foreach (CSTATUS as $k => $l): ?><a class="btn btn-sm <?= $filter === $k ? 'btn-primary' : 'btn-outline-secondary' ?>" href="complaints.php?status=<?= $k ?>"><?= $l ?> (<?= $counts[$k] ?>)</a><?php endforeach; ?>
  <a class="btn btn-sm btn-outline-primary ms-auto" href="<?= BASE_URL ?>complaint_qr.php"><i class="fa-solid fa-qrcode"></i> QR poster</a>
  <a class="btn btn-sm btn-outline-info" href="<?= BASE_URL ?>complaint.php" target="_blank"><i class="fa-solid fa-link"></i> Public complaint form</a>
</div>
<?php if (!$rows): ?><div class="cardx text-center text-muted py-4">No complaints yet. Share the public complaint form link with consumers.</div><?php endif; ?>
<?php foreach ($rows as $c): ?>
<div class="cardx mb-3">
  <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
    <b class="mono"><?= e($c['ticket_no']) ?></b><span class="badge-s b-<?= e($c['status']) ?>"><?= e(CSTATUS[$c['status']] ?? $c['status']) ?></span>
    <span class="badge text-bg-light border"><?= e($c['category']) ?></span>
    <span class="small text-muted ms-auto">Received <?= e($c['created_at']) ?></span>
  </div>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="mb-1"><b><?= e($c['full_name']) ?></b> · <i class="fa-solid fa-phone small"></i> <?= e($c['contact_no']) ?> · <i class="fa-solid fa-envelope small"></i> <a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></div>
      <div class="small text-muted mb-2">
        <?php if ($c['consumer_name']): ?>Registered consumer: <b><?= e($c['consumer_name']) ?></b> (<?= e($c['account_no']) ?>) · <?php endif; ?>
        <?php if ($c['meter_no']): ?>Meter <span class="mono"><?= e($c['meter_no']) ?></span> · <?php endif; ?>Issue started <?= e($c['issue_date']) ?></div>
      <div class="mb-2"><i class="fa-solid fa-location-dot text-danger"></i> <?= e($c['location']) ?></div>
      <div style="white-space:pre-wrap"><?= e($c['description']) ?></div>
      <?php if ($c['photo_file']): ?><a href="<?= BASE_URL ?>complaint_photo.php?id=<?= (int)$c['id'] ?>" target="_blank" class="d-inline-block mt-2"><img src="<?= BASE_URL ?>complaint_photo.php?id=<?= (int)$c['id'] ?>" class="cmp-photo" alt="Photo of the issue"></a><?php endif; ?>
    </div>
    <div class="col-lg-5">
      <form method="post" action="complaints.php<?= $filter ? '?status=' . e($filter) : '' ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
        <label class="form-label small mb-1">Status</label>
        <select name="status" class="form-select form-select-sm mb-2"><?php foreach (CSTATUS as $k => $l): ?><option value="<?= $k ?>" <?= $c['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <label class="form-label small mb-1">Staff notes / action taken</label>
        <textarea name="admin_notes" class="form-control form-control-sm mb-2" rows="2" maxlength="500"><?= e($c['admin_notes']) ?></textarea>
        <button class="btn btn-sm btn-primary">Save</button>
        <?php if ($c['handler']): ?><span class="small text-muted ms-2">Last updated by <?= e($c['handler']) ?><?= $c['resolved_at'] ? ' · resolved ' . e($c['resolved_at']) : '' ?></span><?php endif; ?>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
