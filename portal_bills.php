<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['consumer']);
$pageTitle = 'My Bills'; $portalActive = 'bills';
include __DIR__ . '/includes/portal_header.php'; ?>
<div class="cardx">
  <div class="toolbar"><h5 class="mb-0 me-auto">Billing history</h5>
    <select id="fStatus" class="form-select" style="max-width:180px"><option value="">All bills</option><option value="open">Unpaid / partial</option><option value="paid">Paid</option></select></div>
  <div class="table-responsive"><table class="table" id="tbl"><thead><tr><th>Period</th><th class="text-end">m³</th><th class="text-end">Water charge</th><th class="text-end">Prev. balance</th><th class="text-end">Penalty</th><th class="text-end">Total</th><th class="text-end">Balance</th><th>Due</th><th>Status</th><th></th></tr></thead><tbody></tbody></table></div>
  <p class="small text-muted mb-0 mt-3">Unpaid balances are carried into your next bill. Late payments are subject to the district's penalty.</p>
</div>
<?php include __DIR__ . '/includes/portal_footer.php'; ?>
