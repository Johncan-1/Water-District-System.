<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin', 'cashier']);
$pageTitle = 'Consumers'; $active = 'consumers'; $pageJs = 'consumers'; $isAdmin = can(['admin']);
include __DIR__ . '/includes/header.php'; ?>
<div class="cardx">
  <div class="toolbar">
    <input id="q" class="form-control" placeholder="Search name, account, address, meter…">
    <select id="fStatus" class="form-select"><option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
    <select id="fType" class="form-select"><option value="">All types</option><?php foreach (CONN_TYPES as $t) echo "<option>$t</option>"; ?></select>
    <?php if ($isAdmin): ?><button class="btn btn-primary ms-auto" id="btnNew"><i class="fa-solid fa-plus me-1"></i> Register Consumer</button><?php endif; ?>
  </div>
  <div class="table-responsive"><table class="table" id="tbl"><thead><tr>
    <th class="sortable" data-k="account_no">Account</th><th class="sortable" data-k="full_name">Consumer</th><th>Meter</th><th class="sortable" data-k="connection_type">Type</th>
    <th>Contact</th><th class="sortable text-end" data-k="balance">Balance</th><th class="sortable" data-k="status">Status</th><th class="text-end">Actions</th></tr></thead><tbody></tbody></table></div>
  <div class="d-flex justify-content-between align-items-center"><small class="text-muted" id="count"></small><div class="pager" id="pager"></div></div>
</div>
<?php if ($isAdmin): ?>
<div class="modal fade" id="mdl" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" id="frm">
  <div class="modal-header"><h5 class="modal-title" id="mTitle">Register Consumer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="f_id">
    <div class="row g-3">
      <div class="col-md-8"><label class="form-label">Full name *</label><input name="full_name" id="f_full_name" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Account No.</label><input id="f_acct" class="form-control mono" value="Auto-generated" disabled></div>
      <div class="col-12"><label class="form-label">Address *</label><input name="address" id="f_address" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Contact no. *</label><input name="contact_no" id="f_contact_no" class="form-control" required placeholder="09xx xxx xxxx"></div>
      <div class="col-md-4"><label class="form-label">Email</label><input name="email" id="f_email" type="email" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">Connection type *</label><select name="connection_type" id="f_connection_type" class="form-select"><?php foreach (CONN_TYPES as $t) echo "<option>$t</option>"; ?></select></div>
      <div class="col-md-5"><label class="form-label">Water meter no.</label><input name="meter_no" id="f_meter_no" class="form-control mono text-uppercase" placeholder="e.g. WM-100245"></div>
      <div class="col-md-4"><label class="form-label">Initial reading (m³)</label><input name="initial_reading" id="f_initial_reading" type="number" step="0.01" min="0" value="0" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Status</label><select name="status" id="f_status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
    </div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save consumer</button></div>
</form></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
