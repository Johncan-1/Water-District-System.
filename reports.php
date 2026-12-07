<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
$pageTitle = 'Reports'; $active = 'reports'; $pageJs = 'reports';
include __DIR__ . '/includes/header.php'; ?>
<div class="cardx mb-3 no-print">
  <div class="toolbar mb-0">
    <select id="type" class="form-select" style="max-width:300px">
      <optgroup label="Financial"><option value="revenue_monthly">Monthly revenue</option><option value="revenue_method">Collections by payment method</option><option value="collections_daily">Daily collection report</option><option value="billing_summary">Billing &amp; collection summary</option><option value="delinquent">Overdue accounts</option></optgroup>
      <optgroup label="Consumption"><option value="consumption">Water consumption summary</option><option value="high_usage">High consumption alerts</option></optgroup>
    </select>
    <label class="small text-muted">From</label><input type="date" id="from" class="form-control" style="max-width:160px">
    <label class="small text-muted">To</label><input type="date" id="to" class="form-control" style="max-width:160px">
    <button class="btn btn-primary" id="run"><i class="fa-solid fa-play me-1"></i> Generate</button>
    <button class="btn btn-outline-secondary ms-auto" id="csv"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</button>
    <button class="btn btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Print</button>
  </div>
</div>
<div class="cardx">
  <div class="mb-3"><h5 class="fw-bold mb-0" id="rTitle">Report</h5><div class="small text-muted" id="rSub"><?= e(setting('district_name')) ?></div></div>
  <div class="chart-box mb-3 d-none" id="chartWrap"><canvas id="ch"></canvas></div>
  <div class="table-responsive"><table class="table" id="tbl"><thead></thead><tbody></tbody><tfoot></tfoot></table></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
