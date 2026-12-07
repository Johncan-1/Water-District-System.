<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['consumer']);
$pageTitle = 'My Account'; $portalActive = 'account';
include __DIR__ . '/includes/portal_header.php'; ?>
<div class="row g-3">
  <div class="col-lg-6"><div class="cardx mb-3"><h6><i class="fa-solid fa-id-card"></i> Account details</h6><div id="acct" class="small">Loading…</div></div>
    <form class="cardx" id="fContact"><h6><i class="fa-solid fa-address-book"></i> Contact details</h6><input type="hidden" name="action" value="update_contact">
      <label class="form-label">Contact number</label><input name="contact_no" id="aPhone" class="form-control mb-3" required maxlength="30">
      <label class="form-label">Email</label><input type="email" name="email" id="aMail" class="form-control mb-3" maxlength="120">
      <button class="btn btn-primary">Save contact details</button></form></div>
  <div class="col-lg-6"><form class="cardx" id="fPw"><h6><i class="fa-solid fa-key"></i> Change password</h6><input type="hidden" name="action" value="change_password">
    <label class="form-label">Current password</label><input type="password" name="current" class="form-control mb-3" required autocomplete="current-password">
    <label class="form-label">New password <small class="text-muted">(min. 8 characters)</small></label><input type="password" name="new" class="form-control mb-3" required minlength="8" autocomplete="new-password">
    <label class="form-label">Confirm new password</label><input type="password" name="new2" class="form-control mb-3" required minlength="8" autocomplete="new-password">
    <button class="btn btn-primary">Update password</button></form></div>
</div>
<?php include __DIR__ . '/includes/portal_footer.php'; ?>
