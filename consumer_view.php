<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
$c = q_one('SELECT c.*, m.meter_no, m.status mstatus FROM consumers c LEFT JOIN meters m ON m.consumer_id=c.id WHERE c.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$c) { http_response_code(404); exit('Consumer not found.'); }
$readings = q_all('SELECT * FROM meter_readings WHERE consumer_id=? ORDER BY billing_period DESC LIMIT 36', [$c['id']]);
$bills = q_all("SELECT *, (status IN ('unpaid','partial') AND due_date < CURDATE()) is_overdue FROM bills WHERE consumer_id=? ORDER BY billing_period DESC", [$c['id']]);
$pays = q_all('SELECT p.*, b.bill_no FROM payments p JOIN bills b ON b.id=p.bill_id WHERE p.consumer_id=? ORDER BY p.id DESC', [$c['id']]);
$owed = (float)q_val("SELECT COALESCE(SUM(balance),0) FROM bills WHERE consumer_id=? AND status IN ('unpaid','partial')", [$c['id']]);
$series = array_reverse(array_slice($readings, 0, 12));
$pageTitle = 'Consumer Profile'; $active = 'consumers';
include __DIR__ . '/includes/header.php'; ?>
<div class="no-print mb-3 d-flex gap-2"><a href="consumers.php" class="btn btn-light"><i class="fa-solid fa-arrow-left me-1"></i>Back</a><button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button></div>
<div class="cardx mb-3">
  <div class="d-flex justify-content-between flex-wrap gap-2">
    <div><h4 class="mb-0 fw-bold"><?= e($c['full_name']) ?></h4><div class="text-muted mono"><?= e($c['account_no']) ?></div></div>
    <div class="text-end"><?= '<span class="badge-s b-' . e($c['status']) . '">' . e($c['status']) . '</span>' ?><div class="num fs-4 <?= $owed > 0 ? 'text-danger' : '' ?>"><?= peso($owed) ?></div><small class="text-muted">outstanding balance</small></div>
  </div><hr>
  <div class="row g-3">
    <div class="col-md-4"><small class="text-muted">Address</small><div><?= e($c['address']) ?></div></div>
    <div class="col-md-2"><small class="text-muted">Contact</small><div><?= e($c['contact_no']) ?></div></div>
    <div class="col-md-3"><small class="text-muted">Email</small><div><?= e($c['email'] ?: '—') ?></div></div>
    <div class="col-md-2"><small class="text-muted">Type</small><div><?= e($c['connection_type']) ?></div></div>
    <div class="col-md-1"><small class="text-muted">Meter</small><div class="mono small"><?= e($c['meter_no'] ?: '—') ?></div></div>
  </div>
</div>
<div class="cardx mb-3 no-print"><h6>Consumption history (last 12 readings, m³)</h6><div class="chart-box" style="height:220px"><canvas id="ch"></canvas></div></div>
<div class="cardx mb-3"><h6>Meter reading history</h6><div class="table-responsive"><table class="table"><thead><tr><th>Period</th><th>Date</th><th class="text-end">Previous</th><th class="text-end">Current</th><th class="text-end">Used (m³)</th><th></th></tr></thead><tbody>
<?php foreach ($readings as $r): ?><tr><td><?= e($r['billing_period']) ?></td><td><?= e($r['reading_date']) ?></td><td class="text-end num"><?= number_format($r['previous_reading'], 2) ?></td><td class="text-end num"><?= number_format($r['current_reading'], 2) ?></td><td class="text-end num"><?= number_format($r['consumption'], 2) ?></td><td><?= $r['is_high'] ? '<span class="badge-s b-high">high</span>' : '' ?></td></tr>
<?php endforeach; if (!$readings) echo '<tr><td colspan="6" class="text-muted text-center">No readings yet.</td></tr>'; ?></tbody></table></div></div>
<div class="cardx mb-3"><h6>Billing history</h6><div class="table-responsive"><table class="table"><thead><tr><th>Bill</th><th>Period</th><th class="text-end">Charge</th><th class="text-end">Prev.</th><th class="text-end">Penalty</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Due</th><th>Status</th><th class="no-print"></th></tr></thead><tbody>
<?php foreach ($bills as $b): ?><tr><td class="mono small"><?= e($b['bill_no']) ?></td><td><?= e($b['billing_period']) ?></td><td class="text-end num"><?= number_format($b['water_charge'], 2) ?></td><td class="text-end num"><?= number_format($b['previous_balance'], 2) ?></td><td class="text-end num"><?= number_format($b['penalty'], 2) ?></td><td class="text-end num"><?= number_format($b['total_amount'], 2) ?></td><td class="text-end num"><?= number_format($b['balance'], 2) ?></td><td><?= e($b['due_date']) ?></td>
<td><span class="badge-s b-<?= e($b['status']) ?>"><?= e($b['status']) ?></span> <?= $b['is_overdue'] ? '<span class="badge-s b-overdue">overdue</span>' : '' ?></td><td class="no-print"><a href="bill_print.php?id=<?= $b['id'] ?>" target="_blank"><i class="fa-solid fa-print"></i></a></td></tr>
<?php endforeach; if (!$bills) echo '<tr><td colspan="10" class="text-muted text-center">No bills yet.</td></tr>'; ?></tbody></table></div></div>
<div class="cardx"><h6>Payment history</h6><div class="table-responsive"><table class="table"><thead><tr><th>Reference</th><th>Date</th><th>Bill</th><th>Method</th><th class="text-end">Amount</th><th>Status</th><th class="no-print"></th></tr></thead><tbody>
<?php foreach ($pays as $p): ?><tr><td class="mono small"><?= e($p['reference_no']) ?></td><td><?= e($p['payment_date']) ?></td><td class="mono small"><?= e($p['bill_no']) ?></td><td><?= e($p['method']) ?></td><td class="text-end num"><?= number_format($p['amount'], 2) ?></td><td><span class="badge-s b-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td><td class="no-print"><?php if ($p['status'] === 'verified'): ?><a href="receipt.php?id=<?= $p['id'] ?>" target="_blank"><i class="fa-solid fa-print"></i></a><?php endif; ?></td></tr>
<?php endforeach; if (!$pays) echo '<tr><td colspan="7" class="text-muted text-center">No payments yet.</td></tr>'; ?></tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>new Chart(document.getElementById('ch'),{type:'bar',data:{labels:<?= json_encode(array_column($series, 'billing_period')) ?>,datasets:[{data:<?= json_encode(array_map('floatval', array_column($series, 'consumption'))) ?>,backgroundColor:'#1b7f8c',borderRadius:5}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}}}});</script>
