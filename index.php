<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier', 'meter_reader']);
$pageTitle = 'Dashboard'; $active = 'dashboard'; $pageJs = 'dashboard';
include __DIR__ . '/includes/header.php'; ?>
<?php $logo = logo_url(); ?>
<div class="cardx dash-hero mb-3">
  <?php if ($logo): ?><img src="<?= e($logo) ?>" class="hero-logo" alt="Municipality logo"><?php else: ?><span class="hero-logo hero-ph"><i class="fa-solid fa-droplet"></i></span><?php endif; ?>
  <div class="flex-fill">
    <h4 class="fw-bold mb-1"><?= e(setting('district_name', 'Water District')) ?></h4>
    <div class="small text-muted"><?= e(setting('district_address', '')) ?><?= setting('district_contact') ? ' · ' . e(setting('district_contact')) : '' ?></div>
  </div>
</div>
<div id="alerts"></div>
<div class="row g-3 mb-3" id="cards">
  <?php foreach ([
    ['c_consumers','Registered Consumers','fa-users','ic-aqua'],['c_active','Active Connections','fa-plug-circle-check','ic-ok'],
    ['c_inactive','Inactive Connections','fa-plug-circle-xmark','ic-bad'],['c_cons','Total Water Consumption','fa-water','ic-aqua'],
    ['c_paid','Paid Bills','fa-circle-check','ic-ok'],['c_unpaid','Unpaid Bills','fa-file-circle-exclamation','ic-warn'],
    ['c_pending','Pending Payments','fa-hourglass-half','ic-ink'],['c_rev','Revenue This Month','fa-coins','ic-ok']] as [$id,$l,$ic,$cl]): ?>
  <div class="col-6 col-xl-3"><div class="cardx stat"><div class="ic <?= $cl ?>"><i class="fa-solid <?= $ic ?>"></i></div>
    <div><div class="lbl"><?= $l ?></div><div class="val" id="<?= $id ?>">–</div><div class="sub" id="<?= $id ?>_s">&nbsp;</div></div></div></div>
  <?php endforeach; ?>
</div>
<?php if (can(['admin', 'cashier'])): ?>
<div class="row g-3 mb-3" id="cmpCards">
  <?php foreach ([['c_cmp_total','Consumer Complaints','fa-comments','ic-ink','complaints.php'],['c_cmp_new','New Complaints','fa-triangle-exclamation','ic-bad','complaints.php?status=new'],
    ['c_cmp_prog','In Progress','fa-screwdriver-wrench','ic-warn','complaints.php?status=in_progress'],['c_cmp_res','Resolved','fa-circle-check','ic-ok','complaints.php?status=resolved']] as [$id,$l,$ic,$cl,$href]): ?>
  <div class="col-6 col-xl-3"><a href="<?= BASE_URL . $href ?>" class="text-decoration-none text-reset"><div class="cardx stat"><div class="ic <?= $cl ?>"><i class="fa-solid <?= $ic ?>"></i></div>
    <div><div class="lbl"><?= $l ?></div><div class="val" id="<?= $id ?>">–</div><div class="sub" id="<?= $id ?>_s">&nbsp;</div></div></div></a></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="cardx"><h6><i class="fa-solid fa-water text-info"></i> Monthly Water Consumption (m³)</h6><div class="chart-box"><canvas id="chCons"></canvas></div></div></div>
  <div class="col-lg-6"><div class="cardx"><h6><i class="fa-solid fa-coins text-success"></i> Monthly Revenue (₱)</h6><div class="chart-box"><canvas id="chRev"></canvas></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-7"><div class="cardx"><h6><i class="fa-solid fa-receipt"></i> Recent Payment Transactions</h6>
    <div class="table-responsive"><table class="table"><thead><tr><th>Reference</th><th>Consumer</th><th>Method</th><th class="text-end">Amount</th><th>Status</th></tr></thead><tbody id="tPay"></tbody></table></div></div></div>
  <div class="col-lg-5"><div class="cardx"><h6><i class="fa-solid fa-triangle-exclamation text-danger"></i> Overdue Billing <span class="badge text-bg-danger ms-auto" id="odCount">0</span></h6><div id="overdue"></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-4"><div class="cardx"><h6><i class="fa-solid fa-user-plus"></i> Recently Registered Consumers</h6><div id="recentC"></div></div></div>
  <div class="col-lg-4"><div class="cardx"><h6><i class="fa-solid fa-gauge"></i> Recent Meter Readings</h6><div id="recentR"></div></div></div>
  <div class="col-lg-4"><div class="cardx"><h6><i class="fa-solid fa-bullhorn"></i> Service Announcements</h6><div id="ann"></div></div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
