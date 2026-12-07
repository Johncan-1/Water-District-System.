<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier', 'consumer']);
$b = q_one('SELECT b.*, c.full_name, c.account_no, c.address, c.connection_type, m.meter_no, r.previous_reading, r.current_reading FROM bills b JOIN consumers c ON c.id=b.consumer_id JOIN meters m ON m.id=b.meter_id JOIN meter_readings r ON r.id=b.reading_id WHERE b.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$b) { http_response_code(404); exit('Bill not found.'); }
if (($_SESSION['user']['role'] ?? '') === 'consumer' && !consumer_owns((int)$b['consumer_id'])) { http_response_code(403); exit('This bill does not belong to your account.'); }
?><!DOCTYPE html><html><head><meta charset="utf-8"><title>Statement <?= e($b['bill_no']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet"></head><body>
<div class="doc">
  <div class="doc-head"><div class="d-flex align-items-center gap-3"><?php if ($lg = logo_url()): ?><img src="<?= e($lg) ?>" class="doc-logo" alt=""><?php endif; ?><div><h4 class="fw-bold mb-0"><?= e(setting('district_name')) ?></h4><div class="small text-muted"><?= e(setting('district_address')) ?><br><?= e(setting('district_contact')) ?></div></div></div>
    <div class="text-end"><h5 class="fw-bold">WATER BILL STATEMENT</h5><div class="mono"><?= e($b['bill_no']) ?></div><div class="small">Issued: <?= e($b['issue_date']) ?></div></div></div>
  <div class="row mb-3"><div class="col-7"><b><?= e($b['full_name']) ?></b><br><?= e($b['address']) ?><br><span class="small text-muted">Account <span class="mono"><?= e($b['account_no']) ?></span> · <?= e($b['connection_type']) ?> · Meter <span class="mono"><?= e($b['meter_no']) ?></span></span></div>
    <div class="col-5 text-end"><div>Billing period: <b><?= e($b['billing_period']) ?></b></div><div class="text-danger fw-bold">Due date: <?= e($b['due_date']) ?></div></div></div>
  <table class="table table-bordered"><tr><th>Previous reading</th><th>Current reading</th><th>Consumption</th></tr>
    <tr class="mono"><td><?= number_format($b['previous_reading'], 2) ?></td><td><?= number_format($b['current_reading'], 2) ?></td><td><?= number_format($b['consumption'], 2) ?> m³</td></tr></table>
  <table class="table"><tbody>
    <tr><td>Water charge (<?= number_format($b['consumption'], 2) ?> m³, <?= e($b['connection_type']) ?> tiered rate, minimum charge applied)</td><td class="text-end mono"><?= peso($b['water_charge']) ?></td></tr>
    <tr><td>Previous unpaid balance</td><td class="text-end mono"><?= peso($b['previous_balance']) ?></td></tr>
    <tr><td>Penalties</td><td class="text-end mono"><?= peso($b['penalty']) ?></td></tr>
    <tr><td>Adjustments<?= $b['adjustment_reason'] ? ' <small class="text-muted">(' . e($b['adjustment_reason']) . ')</small>' : '' ?></td><td class="text-end mono">− <?= peso($b['adjustment']) ?></td></tr>
    <tr class="fw-bold"><td>TOTAL AMOUNT DUE</td><td class="text-end mono"><?= peso($b['total_amount']) ?></td></tr>
    <tr><td>Payments received</td><td class="text-end mono">− <?= peso($b['amount_paid']) ?></td></tr>
    <tr class="fw-bold fs-5"><td>BALANCE</td><td class="text-end mono"><?= peso($b['balance']) ?></td></tr></tbody></table>
  <p class="small text-muted">Status: <b><?= e(strtoupper($b['status'])) ?></b>. Payments after the due date are subject to a <?= e(setting('penalty_percent')) ?>% penalty. Please present this statement when paying.</p>
  <button class="btn btn-primary no-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
</div></body></html>
