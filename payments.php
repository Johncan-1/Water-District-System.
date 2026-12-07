<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
$pageTitle = 'Payments'; $active = 'payments'; $pageJs = 'payments';
include __DIR__ . '/includes/header.php'; ?>
<div class="cardx">
  <div class="toolbar">
    <input id="q" class="form-control" placeholder="Search reference, consumer, account…">
    <select id="fStatus" class="form-select"><option value="">All status</option><option value="pending">Pending</option><option value="verified">Verified</option><option value="rejected">Rejected</option></select>
    <select id="fMethod" class="form-select"><option value="">All methods</option><?php foreach (METHODS as $m) echo "<option>$m</option>"; ?></select>
    <input type="date" id="fFrom" class="form-control" style="max-width:150px" title="From"><input type="date" id="fTo" class="form-control" style="max-width:150px" title="To">
    <button class="btn btn-primary ms-auto" id="btnPay"><i class="fa-solid fa-plus me-1"></i> Record Payment</button>
  </div>
  <div class="small text-muted mb-2" id="sum"></div>
  <div class="table-responsive"><table class="table" id="tbl"><thead><tr><th>Reference</th><th>Date</th><th>Consumer</th><th>Bill</th><th>Method</th><th class="text-end">Amount</th><th>Status</th><th>Proof</th><th></th></tr></thead><tbody></tbody></table></div>
  <div class="d-flex justify-content-between"><small class="text-muted" id="count"></small><div class="pager" id="pager"></div></div>
</div>

<div class="modal fade" id="mPay" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" id="fPay" enctype="multipart/form-data">
  <div class="modal-header"><h5 class="modal-title">Record Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="save"><input type="hidden" name="bill_id" id="pBill">
    <label class="form-label">Find consumer / bill *</label><input id="pSearch" class="form-control mb-2" placeholder="Type name, account no. or bill no.…" autocomplete="off">
    <div class="result-list mb-3" id="pResults"><div class="it text-muted">Type to search unpaid bills…</div></div>
    <div id="pPicked" class="alert alert-info py-2 d-none"></div>
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Amount (₱) *</label><input name="amount" id="pAmt" type="number" step="0.01" min="0.01" class="form-control mono" required></div>
      <div class="col-md-4"><label class="form-label">Method *</label><select name="method" id="pMethod" class="form-select"><?php foreach (METHODS as $m) echo "<option>$m</option>"; ?></select></div>
      <div class="col-md-4"><label class="form-label">Payment date</label><input name="payment_date" id="pDate" type="date" class="form-control"></div>
      <div class="col-md-6 online"><label class="form-label">Transaction / reference no. *</label><input name="external_ref" id="pExt" class="form-control mono" maxlength="80"></div>
      <div class="col-md-6 online"><label class="form-label">Proof of payment * <small class="text-muted">(JPG, PNG, PDF · max 3 MB)</small></label><input name="proof" id="pProof" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control"></div>
      <div class="col-12"><label class="form-label">Remarks</label><input name="remarks" class="form-control" maxlength="255"></div>
    </div>
    <div class="alert alert-warning py-2 mt-3 mb-0 small online"><i class="fa-solid fa-shield-halved me-1"></i> Online payments stay <b>Pending</b> and do not reduce the bill until a cashier verifies them.</div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save payment</button></div>
</form></div></div>

<div class="modal fade" id="mVer" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Verify Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div id="vInfo" class="mb-3"></div><label class="form-label">Remarks <small class="text-muted">(required when rejecting)</small></label><input id="vRemarks" class="form-control" maxlength="255"></div>
  <div class="modal-footer"><button class="btn btn-outline-danger me-auto" id="vReject"><i class="fa-solid fa-xmark me-1"></i>Reject</button><button class="btn btn-success" id="vOk"><i class="fa-solid fa-check me-1"></i>Verify &amp; apply</button></div>
</div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
