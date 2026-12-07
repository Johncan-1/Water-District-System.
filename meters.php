<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'meter_reader']);
$pageTitle = 'Meters & Readings'; $active = 'meters'; $pageJs = 'meters'; $isAdmin = can(['admin']);
include __DIR__ . '/includes/header.php'; ?>
<ul class="nav nav-pills mb-3 gap-1" id="tabs">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tReadings">Meter Readings</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tMeters">Water Meters</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tTrends">Consumption Trends</button></li>
</ul>
<div class="tab-content"><div class="tab-pane fade show active" id="tReadings"><div class="cardx">
  <div class="toolbar"><input type="month" id="rPeriod" class="form-control" style="max-width:170px" title="Billing period">
    <input id="rQ" class="form-control" placeholder="Search consumer / meter…">
    <div class="form-check"><input class="form-check-input" type="checkbox" id="rHigh"><label class="form-check-label" for="rHigh">High usage only</label></div>
    <button class="btn btn-primary ms-auto" id="btnRead"><i class="fa-solid fa-plus me-1"></i> Submit Reading</button></div>
  <div class="table-responsive"><table class="table" id="tblR"><thead><tr><th>Period</th><th>Consumer</th><th>Meter</th><th class="text-end">Previous</th><th class="text-end">Current</th><th class="text-end">Used (m³)</th><th>Read</th><th>Flag</th><th></th></tr></thead><tbody></tbody></table></div>
  <div class="d-flex justify-content-between"><small class="text-muted" id="rCount"></small><div class="pager" id="rPager"></div></div></div></div>
<div class="tab-pane fade" id="tMeters"><div class="cardx">
  <div class="toolbar"><input id="mQ" class="form-control" placeholder="Search meter / consumer…">
    <select id="mStatus" class="form-select"><option value="">All status</option><option>active</option><option>inactive</option><option>faulty</option></select>
    <?php if ($isAdmin): ?><button class="btn btn-primary ms-auto" id="btnMeter"><i class="fa-solid fa-plus me-1"></i> Register Meter</button><?php endif; ?></div>
  <div class="table-responsive"><table class="table" id="tblM"><thead><tr><th>Meter No.</th><th>Assigned to</th><th class="text-end">Initial</th><th class="text-end">Last reading</th><th>Last period</th><th>Status</th><th></th></tr></thead><tbody></tbody></table></div>
  <div class="pager" id="mPager"></div></div></div>
<div class="tab-pane fade" id="tTrends"><div class="row g-3"><div class="col-lg-8"><div class="cardx"><div class="toolbar"><h6 class="mb-0">Monthly consumption (m³)</h6><select id="trMeter" class="form-select ms-auto"><option value="">All meters</option></select></div><div class="chart-box"><canvas id="chTr"></canvas></div></div></div>
  <div class="col-lg-4"><div class="cardx"><h6>Highest consumers (latest period)</h6><div id="topList"></div></div></div></div></div></div>

<div class="modal fade" id="mRead" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="fRead">
  <div class="modal-header"><h5 class="modal-title">Submit Meter Reading</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="reading_save">
    <label class="form-label">Meter / Consumer *</label><select name="meter_id" id="rMeter" class="form-select mb-3" required></select>
    <div class="row g-3 mb-3"><div class="col-6"><label class="form-label">Billing period *</label><input type="month" name="period" id="rpPeriod" class="form-control" required></div>
      <div class="col-6"><label class="form-label">Reading date</label><input type="date" name="reading_date" class="form-control" id="rpDate"></div></div>
    <div class="row g-3 mb-2"><div class="col-6"><label class="form-label">Previous reading (m³)</label><input id="rpPrev" class="form-control mono" disabled></div>
      <div class="col-6"><label class="form-label">Current reading (m³) *</label><input name="current_reading" id="rpCur" type="number" step="0.01" min="0" class="form-control mono" required></div></div>
    <div id="rpInfo" class="alert alert-info py-2 mb-3 d-none"></div>
    <label class="form-label">Remarks</label><input name="remarks" class="form-control" maxlength="255"></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save reading</button></div></form></div></div>

<div class="modal fade" id="mCorr" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="fCorr">
  <div class="modal-header"><h5 class="modal-title">Correct Reading</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="reading_correct"><input type="hidden" name="id" id="cId">
    <p class="small text-muted mb-2" id="cInfo"></p><label class="form-label">New current reading *</label><input name="new_reading" id="cNew" type="number" step="0.01" min="0" class="form-control mb-3" required>
    <label class="form-label">Reason for correction *</label><input name="reason" class="form-control" required minlength="5" maxlength="255">
    <div class="form-text">Corrections are logged. A linked unpaid bill is recalculated automatically.</div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Apply correction</button></div></form></div></div>

<?php if ($isAdmin): ?>
<div class="modal fade" id="mMeter" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="fMeter">
  <div class="modal-header"><h5 class="modal-title" id="mmTitle">Register Meter</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="meter_save"><input type="hidden" name="id" id="mmId">
    <label class="form-label">Meter number *</label><input name="meter_no" id="mmNo" class="form-control mono text-uppercase mb-3" required>
    <label class="form-label">Assign to consumer</label><select name="consumer_id" id="mmCons" class="form-select mb-3"></select>
    <div class="row g-3"><div class="col-6"><label class="form-label">Install date</label><input type="date" name="install_date" id="mmDate" class="form-control"></div>
      <div class="col-6"><label class="form-label">Initial reading (m³)</label><input type="number" step="0.01" min="0" name="initial_reading" id="mmInit" class="form-control" value="0"></div>
      <div class="col-12"><label class="form-label">Status</label><select name="status" id="mmStatus" class="form-select"><option>active</option><option>inactive</option><option>faulty</option></select></div></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save meter</button></div></form></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
