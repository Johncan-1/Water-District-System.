<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
$pageTitle = 'Billing'; $active = 'billing'; $pageJs = 'billing'; $isAdmin = can(['admin']);
include __DIR__ . '/includes/header.php'; ?>
<div class="cardx">
  <div class="toolbar">
    <input id="q" class="form-control" placeholder="Search bill no., consumer, account…">
    <select id="fStatus" class="form-select"><option value="">All status</option><option value="unpaid">Unpaid</option><option value="partial">Partially paid</option><option value="paid">Paid</option><option value="overdue">Overdue</option><option value="carried">Carried forward</option></select>
    <input type="month" id="fPeriod" class="form-control" style="max-width:170px" title="Billing period">
    <?php if ($isAdmin): ?><div class="ms-auto d-flex gap-2"><button class="btn btn-outline-primary" id="btnPen"><i class="fa-solid fa-gavel me-1"></i> Apply Penalties</button><button class="btn btn-primary" id="btnGen"><i class="fa-solid fa-file-circle-plus me-1"></i> Generate Bills</button></div><?php endif; ?>
  </div>
  <div class="small text-muted mb-2" id="sum"></div>
  <div class="table-responsive"><table class="table" id="tbl"><thead><tr>
    <th class="sortable" data-k="bill_no">Bill</th><th class="sortable" data-k="full_name">Consumer</th><th class="sortable" data-k="billing_period">Period</th><th class="text-end">m³</th><th class="text-end">Charge</th><th class="text-end">Prev.</th><th class="text-end">Penalty</th>
    <th class="sortable text-end" data-k="total_amount">Total</th><th class="sortable text-end" data-k="balance">Balance</th><th class="sortable" data-k="due_date">Due</th><th>Status</th><th></th></tr></thead><tbody></tbody></table></div>
  <div class="d-flex justify-content-between"><small class="text-muted" id="count"></small><div class="pager" id="pager"></div></div>
</div>
<?php if ($isAdmin): ?>
<div class="modal fade" id="mGen" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="fGen">
  <div class="modal-header"><h5 class="modal-title">Generate Monthly Bills</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="generate">
    <label class="form-label">Billing period *</label><input type="month" name="period" id="gPeriod" class="form-control mb-3" required>
    <div class="row g-3"><div class="col-6"><label class="form-label">Issue date</label><input type="date" name="issue_date" id="gIssue" class="form-control"></div><div class="col-6"><label class="form-label">Payment deadline</label><input type="date" name="due_date" id="gDue" class="form-control"></div></div>
    <div class="form-text mt-2">Bills are created from each active consumer’s reading for the period (tiered rates, minimum charge, and any unpaid balance from earlier bills carried forward). Consumers already billed for the period are skipped.</div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Generate</button></div></form></div></div>
<div class="modal fade" id="mAdj" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="fAdj">
  <div class="modal-header"><h5 class="modal-title">Bill Adjustment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" id="aId"><p class="small text-muted" id="aInfo"></p>
    <label class="form-label">Adjustment amount (₱, deducted from total) *</label><input name="adjustment" id="aAmt" type="number" step="0.01" class="form-control mb-3" required>
    <label class="form-label">Reason *</label><input name="reason" id="aReason" class="form-control" required minlength="5" maxlength="255"></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save adjustment</button></div></form></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
