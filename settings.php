<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_profile') {
    $err = hash_equals(csrf_token(), $_POST['csrf'] ?? '') ? save_district_profile() : 'Your session expired. Please try again.';
    $_SESSION['settings_flash'] = $err ? ['danger', $err] : ['success', 'District profile saved. The new name and logo now show everywhere.'];
    header('Location: ' . BASE_URL . 'settings.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES))
    $_SESSION['settings_flash'] = ['danger', 'The file is too big for the server (limit ' . ini_get('post_max_size') . '). Use a smaller logo image.'];
$pageTitle = 'Settings'; $active = 'settings'; $pageJs = 'settings';
include __DIR__ . '/includes/header.php'; ?>
<?php if (!empty($_SESSION['settings_flash'])): [$ft, $fm] = $_SESSION['settings_flash']; unset($_SESSION['settings_flash']); ?><div class="alert alert-<?= e($ft) ?> alert-dismissible fade show"><?= e($fm) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<ul class="nav nav-pills mb-3 gap-1">
  <?php foreach ([['tProfile','District Profile &amp; Logo'],['tRates','Rates & Charges'],['tGen','Billing & General'],['tUsers','Users'],['tAnn','Announcements'],['tLogs','Activity Logs']] as $i => [$id, $l]): ?>
  <li class="nav-item"><button class="nav-link <?= $i ? '' : 'active' ?>" data-bs-toggle="pill" data-bs-target="#<?= $id ?>"><?= $l ?></button></li><?php endforeach; ?>
</ul>
<div class="tab-content">
<div class="tab-pane fade show active" id="tProfile"><div class="cardx" style="max-width:700px"><h6>District profile, logo &amp; details</h6>
  <form id="fProfile" method="post" action="<?= BASE_URL ?>settings.php" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_profile"><div class="row g-3">
    <div class="col-12"><label class="form-label">Water district name</label><input name="district_name" class="form-control" required maxlength="120"></div>
    <div class="col-12"><label class="form-label">Address</label><input name="district_address" class="form-control" maxlength="200"></div>
    <div class="col-12"><label class="form-label">Contact details</label><input name="district_contact" class="form-control" maxlength="120"></div>
    <div class="col-12"><label class="form-label">Municipality logo</label>
      <div class="d-flex align-items-center gap-3"><div id="logoBox" class="logo-box"><i class="fa-solid fa-image text-muted"></i></div>
        <div class="flex-fill"><input type="file" name="logo" id="logoFile" class="form-control" accept="image/png,image/jpeg,image/webp"><div class="form-text">PNG, JPG or WEBP, up to 2 MB. A square image works best. Shown in the sidebar, login page, bills and receipts.</div>
          <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rmLogo"><label class="form-check-label" for="rmLogo">Remove the current logo</label></div></div></div></div>
  </div><button class="btn btn-primary mt-3">Save profile</button></form></div></div>
<div class="tab-pane fade" id="tRates"><div class="row g-3">
  <div class="col-lg-8"><div class="cardx"><div class="toolbar"><h6 class="mb-0">Tiered rates per cubic meter</h6><button class="btn btn-primary btn-sm ms-auto" id="btnRate"><i class="fa-solid fa-plus"></i> Add tier</button></div>
    <div class="table-responsive"><table class="table" id="tblRates"><thead><tr><th>Connection</th><th class="text-end">From m³</th><th class="text-end">To m³</th><th class="text-end">Rate / m³</th><th></th></tr></thead><tbody></tbody></table></div>
    <div class="form-text">Water charge = Σ (m³ within each tier × tier rate). The minimum charge applies when the computed charge is lower.</div></div></div>
  <div class="col-lg-4"><div class="cardx"><h6>Minimum water charge</h6><div id="mins"></div></div></div></div></div>
<div class="tab-pane fade" id="tGen"><div class="cardx" style="max-width:700px"><form id="fSet"><input type="hidden" name="action" value="save_settings">
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">Late penalty (%)</label><input name="penalty_percent" type="number" step="0.01" min="0" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Penalty grace (days)</label><input name="penalty_grace_days" type="number" min="0" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Default due days</label><input name="due_days" type="number" min="1" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">High-usage threshold (% of 3-month avg)</label><input name="high_usage_percent" type="number" min="100" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">High-usage floor (m³)</label><input name="high_usage_min_m3" type="number" min="0" class="form-control"></div>
    <div class="col-12"><label class="form-label">Payment instructions shown to consumers in the portal</label><textarea name="payment_instructions" rows="3" maxlength="600" class="form-control" placeholder="GCash/Maya number, bank account details…"></textarea><div class="form-text">Consumers pay by sending money to these accounts, then upload the proof. A cashier verifies it.</div></div>
  </div><button class="btn btn-primary mt-3">Save settings</button></form></div></div>
<div class="tab-pane fade" id="tUsers"><div class="cardx"><div class="toolbar"><h6 class="mb-0">System users</h6><button class="btn btn-primary btn-sm ms-auto" id="btnUser"><i class="fa-solid fa-plus"></i> Add user</button></div>
  <div class="table-responsive"><table class="table" id="tblUsers"><thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead><tbody></tbody></table></div></div></div>
<div class="tab-pane fade" id="tAnn"><div class="row g-3"><div class="col-lg-5"><div class="cardx"><h6>Post announcement</h6><form id="fAnn"><input type="hidden" name="action" value="announcement_save">
  <input name="title" class="form-control mb-2" placeholder="Title" required maxlength="150"><textarea name="body" class="form-control mb-2" rows="4" placeholder="Message" required maxlength="1000"></textarea><button class="btn btn-primary">Post</button></form></div></div>
  <div class="col-lg-7"><div class="cardx"><h6>Announcements</h6><div id="annList"></div></div></div></div></div>
<div class="tab-pane fade" id="tLogs"><div class="cardx"><div class="toolbar"><select id="lMod" class="form-select"><option value="">All modules</option><?php foreach (['auth','consumers','meters','billing','payments','complaints','settings'] as $m) echo "<option>$m</option>"; ?></select><small class="text-muted">Latest 100 entries</small></div>
  <div class="table-responsive"><table class="table table-sm" id="tblLogs"><thead><tr><th>When</th><th>User</th><th>Module</th><th>Action</th><th>Details</th></tr></thead><tbody></tbody></table></div></div></div>
</div>

<div class="modal fade" id="mRate" tabindex="-1"><div class="modal-dialog modal-sm"><form class="modal-content" id="fRate"><div class="modal-header"><h5 class="modal-title">Rate tier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="save_rate"><input type="hidden" name="id" id="rId">
    <label class="form-label">Connection type</label><select name="connection_type" id="rType" class="form-select mb-2"><?php foreach (CONN_TYPES as $t) echo "<option>$t</option>"; ?></select>
    <label class="form-label">From (m³)</label><input name="tier_from" id="rFrom" type="number" step="0.01" min="0" class="form-control mb-2" required>
    <label class="form-label">To (m³) <small class="text-muted">blank = and above</small></label><input name="tier_to" id="rTo" type="number" step="0.01" class="form-control mb-2">
    <label class="form-label">Rate per m³ (₱)</label><input name="rate_per_m3" id="rRate" type="number" step="0.01" min="0.01" class="form-control" required></div>
  <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
<div class="modal fade" id="mUser" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="fUser"><div class="modal-header"><h5 class="modal-title">User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="user_save"><input type="hidden" name="id" id="uId">
    <div class="row g-2"><div class="col-6"><label class="form-label">Username</label><input name="username" id="uName" class="form-control" required></div><div class="col-6"><label class="form-label">Full name</label><input name="full_name" id="uFull" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Role</label><select name="role" id="uRole" class="form-select"><option value="consumer" hidden>Consumer (portal account)</option><option value="admin">Administrator</option><option value="cashier">Cashier</option><option value="meter_reader">Meter reader</option></select></div>
    <div class="col-6"><label class="form-label">Status</label><select name="status" id="uStatus" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
    <div class="col-12"><label class="form-label">Password <small class="text-muted" id="uHint">min. 8 characters</small></label><input name="password" type="password" class="form-control" autocomplete="new-password"></div></div></div>
  <div class="modal-footer"><button class="btn btn-primary">Save user</button></div></form></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
