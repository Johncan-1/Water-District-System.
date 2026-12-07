<?php
require_once __DIR__ . '/includes/functions.php'; require_page(['consumer']);
$pageTitle = 'Complaints'; $portalActive = 'complaints';
include __DIR__ . '/includes/portal_header.php'; ?>
<div class="row g-3">
  <div class="col-lg-5"><form class="cardx" id="fCmp" enctype="multipart/form-data">
    <h5 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2 text-muted"></i>File a complaint</h5>
    <p class="small text-muted">We already have your account details. Tell us what is wrong.</p>
    <input type="hidden" name="action" value="complaint_save">
    <div class="row g-3">
      <div class="col-12"><label class="form-label">Issue category *</label><select name="category" class="form-select" required><option value="">Choose</option><?php foreach (COMPLAINT_CATEGORIES as $c) echo '<option>' . e($c) . '</option>'; ?></select></div>
      <div class="col-12"><label class="form-label">Exact location *</label><input name="location" id="cLoc" class="form-control" required maxlength="255" placeholder="Barangay, street or landmark"></div>
      <div class="col-6"><label class="form-label">Since when? *</label><input type="date" name="issue_date" id="cDate" class="form-control" required></div>
      <div class="col-6"><label class="form-label">Contact number *</label><input name="contact_no" id="cPhone" class="form-control" required maxlength="20"></div>
      <div class="col-12"><label class="form-label">Email *</label><input type="email" name="email" id="cMail" class="form-control" required maxlength="120"></div>
      <div class="col-12"><label class="form-label">Describe the problem *</label><textarea name="description" class="form-control" rows="4" required minlength="10" maxlength="1000"></textarea></div>
      <div class="col-12"><label class="form-label">Photo <span class="text-muted fw-normal">(optional · PNG, JPG, WEBP · max 2 MB)</span></label><input type="file" name="photo" class="form-control" accept="image/png,image/jpeg,image/webp"></div>
    </div>
    <button class="btn btn-primary w-100 py-2 mt-3"><i class="fa-solid fa-paper-plane me-1"></i> Submit complaint</button>
  </form></div>
  <div class="col-lg-7"><div class="cardx">
    <div class="toolbar"><h5 class="mb-0 me-auto">My complaints</h5>
      <select id="fStatus" class="form-select" style="max-width:170px"><option value="">All status</option><option value="new">New</option><option value="in_progress">In progress</option><option value="resolved">Resolved</option></select></div>
    <div id="list"></div></div></div>
</div>
<?php include __DIR__ . '/includes/portal_footer.php'; ?>
