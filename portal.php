<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['consumer']);
$pageTitle = 'Overview'; $portalActive = 'overview';
include __DIR__ . '/includes/portal_header.php'; ?>
<div class="cardx p-hero mb-3">
  <div class="flex-fill"><div class="small text-muted">Welcome back</div><h3 class="mb-1" id="hName"><?= e(user()['full_name']) ?></h3>
    <div class="small text-muted" id="hInfo">Loading your account…</div></div>
  <div class="p-bal"><div class="lbl">Amount due</div><div class="p-bal-num" id="hBal">–</div><div class="small" id="hDue">&nbsp;</div>
    <a class="btn btn-primary mt-2" id="hPay" href="portal_payments.php"><i class="fa-solid fa-wallet me-1"></i> Pay a bill</a></div>
</div>
<div id="pAlert"></div>
<div class="row g-3 mb-3">
  <?php foreach ([['s_over','Overdue bills','fa-clock','ic-bad'],['s_pend','Payments awaiting verification','fa-hourglass-half','ic-ink'],['s_last','Last verified payment','fa-circle-check','ic-ok'],['s_cmp','Open complaints','fa-triangle-exclamation','ic-warn']] as [$id,$l,$ic,$cl]): ?>
  <div class="col-6 col-lg-3"><div class="cardx stat"><div class="ic <?= $cl ?>"><i class="fa-solid <?= $ic ?>"></i></div><div><div class="lbl"><?= $l ?></div><div class="val" id="<?= $id ?>">–</div><div class="sub" id="<?= $id ?>_s">&nbsp;</div></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-7"><div class="cardx"><h6><i class="fa-solid fa-water"></i> My water consumption (m³)</h6><div class="chart-box"><canvas id="chUse"></canvas></div></div></div>
  <div class="col-lg-5"><div class="cardx h-100"><h6><i class="fa-solid fa-bullhorn"></i> Announcements</h6><div id="ann"></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="cardx"><h6><i class="fa-solid fa-receipt"></i> Recent payments <a href="portal_payments.php" class="ms-auto small fw-normal">View all</a></h6><div id="recentPay"></div></div></div>
  <div class="col-lg-5"><div class="cardx h-100"><h6><i class="fa-solid fa-headset"></i> Need help?</h6><p class="small text-muted">Report leaks, no water, low pressure or billing concerns and track the response from our staff.</p>
    <a class="btn btn-outline-primary" href="portal_complaints.php"><i class="fa-solid fa-triangle-exclamation me-1"></i> File a complaint</a></div></div>
</div>
<?php include __DIR__ . '/includes/portal_footer.php'; ?>
