<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['consumer']);
$pageTitle = 'Pay & Payments'; $portalActive = 'payments';
$instr = trim((string)setting('payment_instructions', ''));
include __DIR__ . '/includes/portal_header.php'; ?>
<div class="row g-3 mb-3">
  <div class="col-lg-7"><form class="cardx" id="fPay" enctype="multipart/form-data">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-wallet me-2 text-muted"></i>Pay a bill</h5>
    <input type="hidden" name="action" value="pay">
    <div id="noBills" class="alert alert-success d-none mb-0"><i class="fa-solid fa-circle-check me-1"></i> You have no unpaid bills. Thank you!</div>
    <div id="payBody" class="d-none"><div class="row g-3">
      <div class="col-12"><label class="form-label">Bill to pay *</label><select name="bill_id" id="pBill" class="form-select" required></select></div>
      <div class="col-md-6"><label class="form-label">Amount (₱) *</label><input name="amount" id="pAmt" type="number" step="0.01" min="1" class="form-control mono" required><div class="form-text" id="pHint"></div></div>
      <div class="col-md-6"><label class="form-label">Payment method *</label><select name="method" class="form-select"><option>GCash</option><option>Maya</option><option>Bank Transfer</option><option>Other</option></select></div>
      <div class="col-md-6"><label class="form-label">Transaction / reference no. *</label><input name="external_ref" class="form-control mono" required maxlength="80" placeholder="From your payment receipt"></div>
      <div class="col-md-6"><label class="form-label">Date paid *</label><input name="payment_date" id="pDate" type="date" class="form-control" required></div>
      <div class="col-12"><label class="form-label">Proof of payment * <small class="text-muted">(screenshot or receipt · JPG, PNG, PDF · max 3 MB)</small></label><input name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control" required></div>
      <div class="col-12"><label class="form-label">Note <span class="text-muted fw-normal">(optional)</span></label><input name="remarks" class="form-control" maxlength="255"></div>
    </div>
    <button class="btn btn-primary w-100 py-2 mt-3"><i class="fa-solid fa-paper-plane me-1"></i> Submit payment for verification</button></div>
  </form></div>
  <div class="col-lg-5"><div class="cardx h-100"><h6><i class="fa-solid fa-circle-info"></i> How to pay</h6>
    <ol class="small ps-3 mb-3"><li>Send the amount using one of the accounts below.</li><li>Fill in the form with the reference number and upload your proof.</li><li>A cashier verifies it. Your bill is updated <b>only after verification</b>.</li></ol>
    <?php if ($instr): ?><div class="pay-instr"><?= nl2br(e($instr)) ?></div><?php else: ?><div class="small text-muted">Ask the district office for the official payment accounts. You can also pay in cash at the office.</div><?php endif; ?></div></div>
</div>
<div class="cardx">
  <div class="toolbar"><h5 class="mb-0 me-auto">My payment history</h5>
    <select id="fStatus" class="form-select" style="max-width:170px"><option value="">All status</option><option value="pending">Pending</option><option value="verified">Verified</option><option value="rejected">Rejected</option></select></div>
  <div class="table-responsive"><table class="table" id="tbl"><thead><tr><th>Reference</th><th>Date</th><th>Bill</th><th>Method</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead><tbody></tbody></table></div>
</div>
<?php include __DIR__ . '/includes/portal_footer.php'; ?>
