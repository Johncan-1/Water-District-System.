<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier', 'consumer']);
$p = q_one('SELECT p.*, c.full_name, c.account_no, b.bill_no, b.billing_period, b.balance bill_balance, u.full_name cashier FROM payments p JOIN consumers c ON c.id=p.consumer_id JOIN bills b ON b.id=p.bill_id LEFT JOIN users u ON u.id=p.verified_by WHERE p.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$p) { http_response_code(404); exit('Payment not found.'); }
if (($_SESSION['user']['role'] ?? '') === 'consumer' && !consumer_owns((int)$p['consumer_id'])) { http_response_code(403); exit('This receipt does not belong to your account.'); }
if ($p['status'] !== 'verified') exit('<h3 style="font-family:sans-serif;padding:40px">A receipt is only available for VERIFIED payments. This payment is ' . e($p['status']) . '.</h3>');
?><!DOCTYPE html><html><head><meta charset="utf-8"><title>Receipt <?= e($p['reference_no']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet"></head><body>
<div class="doc" style="max-width:480px">
  <div class="text-center border-bottom pb-3 mb-3"><?php if ($lg = logo_url()): ?><img src="<?= e($lg) ?>" class="doc-logo mb-2" alt=""><br><?php endif; ?><h5 class="fw-bold mb-0"><?= e(setting('district_name')) ?></h5><div class="small text-muted"><?= e(setting('district_address')) ?></div><h6 class="mt-3 mb-0 fw-bold">OFFICIAL RECEIPT</h6></div>
  <table class="table table-sm">
    <tr><td class="text-muted">Reference No.</td><td class="text-end mono"><?= e($p['reference_no']) ?></td></tr>
    <tr><td class="text-muted">Date paid</td><td class="text-end"><?= e($p['payment_date']) ?></td></tr>
    <tr><td class="text-muted">Received from</td><td class="text-end"><?= e($p['full_name']) ?><br><span class="mono small"><?= e($p['account_no']) ?></span></td></tr>
    <tr><td class="text-muted">Bill / Period</td><td class="text-end mono"><?= e($p['bill_no']) ?> · <?= e($p['billing_period']) ?></td></tr>
    <tr><td class="text-muted">Method</td><td class="text-end"><?= e($p['method']) ?><?= $p['external_ref'] ? '<br><span class="mono small">' . e($p['external_ref']) . '</span>' : '' ?></td></tr>
    <tr class="fw-bold fs-5"><td>AMOUNT PAID</td><td class="text-end mono"><?= peso($p['amount']) ?></td></tr>
    <tr><td class="text-muted">Remaining bill balance</td><td class="text-end mono"><?= peso($p['bill_balance']) ?></td></tr>
  </table>
  <div class="small text-muted text-center mt-3">Verified by <?= e($p['cashier'] ?: '—') ?> on <?= e($p['verified_at']) ?><br>This is a system-generated receipt.</div>
  <button class="btn btn-primary w-100 mt-3 no-print" onclick="window.print()">Print receipt</button>
</div></body></html>
