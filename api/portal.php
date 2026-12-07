<?php
// Consumer portal API. Every query is scoped to the consumer linked to the logged-in account.
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['consumer']);
$pdo = db();
if ($action === '' && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) fail('The upload is too large for the server (limit ' . ini_get('post_max_size') . '). Use a smaller file.');
$cid = (int)($_SESSION['user']['consumer_id'] ?? 0);
$me = $cid ? q_one('SELECT c.*, m.meter_no FROM consumers c LEFT JOIN meters m ON m.consumer_id=c.id WHERE c.id=?', [$cid]) : null;
if (!$me) fail('Your account is not linked to a consumer record. Please contact the district office.');

/** Validates and stores an uploaded file; returns the stored file name (or null if none was sent). */
function store_upload(string $field, array $types, int $maxBytes, string $dir, string $prefix, bool $required, string $label): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) { if ($required) fail("Please attach the $label."); return null; }
    $f = $_FILES[$field];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) fail("The $label is too large for the server.");
    if ($f['error'] !== UPLOAD_ERR_OK) fail("The $label did not upload. Please try again.");
    if ($f['size'] > $maxBytes) fail("The $label must be " . round($maxBytes / 1048576) . ' MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = $types[$mime] ?? null;
    if (!$ext) fail('Unsupported file type for the ' . $label . '.');
    if ($mime !== 'application/pdf' && !@getimagesize($f['tmp_name'])) fail("The $label is not a valid image.");
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) fail('The upload folder could not be created. Contact the office.');
    $name = $prefix . bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) fail('The file could not be saved. Contact the office.');
    return $name;
}

if ($action === 'summary') {
    $bal = (float)q_val("SELECT COALESCE(SUM(balance),0) FROM bills WHERE consumer_id=? AND status IN ('unpaid','partial')", [$cid]);
    $next = q_one("SELECT bill_no, due_date, id FROM bills WHERE consumer_id=? AND status IN ('unpaid','partial') ORDER BY due_date ASC LIMIT 1", [$cid]);
    $pend = q_one("SELECT COUNT(*) n, COALESCE(SUM(amount),0) amt FROM payments WHERE consumer_id=? AND status='pending'", [$cid]);
    ok([
      'me' => ['full_name' => $me['full_name'], 'account_no' => $me['account_no'], 'address' => $me['address'], 'type' => $me['connection_type'], 'meter_no' => $me['meter_no'], 'status' => $me['status'], 'contact_no' => $me['contact_no'], 'email' => $me['email']],
      'balance' => $bal, 'next_due' => $next['due_date'] ?? null, 'next_bill_id' => $next['id'] ?? null,
      'overdue' => (int)q_val("SELECT COUNT(*) FROM bills WHERE consumer_id=? AND status IN ('unpaid','partial') AND due_date < CURDATE()", [$cid]),
      'pending' => ['n' => (int)$pend['n'], 'amt' => (float)$pend['amt']],
      'last_payment' => q_one("SELECT amount, payment_date FROM payments WHERE consumer_id=? AND status='verified' ORDER BY payment_date DESC, id DESC LIMIT 1", [$cid]) ?: null,
      'open_complaints' => (int)q_val("SELECT COUNT(*) FROM complaints WHERE consumer_id=? AND status<>'resolved'", [$cid]),
      'usage' => array_reverse(q_all('SELECT billing_period, consumption, is_high FROM meter_readings WHERE consumer_id=? ORDER BY billing_period DESC LIMIT 12', [$cid])),
      'payments' => q_all("SELECT id, reference_no, amount, method, status, payment_date FROM payments WHERE consumer_id=? ORDER BY id DESC LIMIT 5", [$cid]),
      'announcements' => q_all('SELECT title, body, created_at FROM announcements WHERE is_active=1 ORDER BY id DESC LIMIT 3'),
    ]);
}

if ($action === 'bills') {
    ok(['rows' => q_all("SELECT b.id, b.bill_no, b.billing_period, b.consumption, b.water_charge, b.previous_balance, b.penalty, b.adjustment, b.total_amount, b.amount_paid, b.balance, b.issue_date, b.due_date, b.status,
        (b.status IN ('unpaid','partial') AND b.due_date < CURDATE()) is_overdue,
        (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.bill_id=b.id AND p.status='pending') pending
        FROM bills b WHERE b.consumer_id=? ORDER BY b.billing_period DESC, b.id DESC LIMIT 60", [$cid])]);
}

if ($action === 'payments') {
    ok(['rows' => q_all("SELECT p.id, p.reference_no, p.amount, p.method, p.payment_date, p.external_ref, p.status, p.remarks, p.verified_at, (p.proof_file IS NOT NULL) has_proof, b.bill_no, b.billing_period
        FROM payments p JOIN bills b ON b.id=p.bill_id WHERE p.consumer_id=? ORDER BY p.id DESC LIMIT 100", [$cid])]);
}

if ($action === 'pay') {
    $billId = (int)($_POST['bill_id'] ?? 0); $amount = round(post_num('amount'), 2);
    $method = $_POST['method'] ?? ''; $date = post_str('payment_date', 10); $ext = post_str('external_ref', 80); $remarks = post_str('remarks');
    $bill = q_one('SELECT * FROM bills WHERE id=? AND consumer_id=?', [$billId, $cid]);
    if (!$bill) fail('Select one of your bills.');
    if (!in_array($bill['status'], ['unpaid', 'partial'], true)) fail('This bill is not open for payment.');
    if (!in_array($method, ['GCash', 'Maya', 'Bank Transfer', 'Other'], true)) fail('Select a payment method. (Cash is paid at the office.)');
    if ($amount <= 0) fail('Enter a valid amount.');
    if (!valid_date($date) || $date > date('Y-m-d')) fail('The payment date cannot be in the future.');
    if ($ext === '') fail('Enter the transaction / reference number from your payment receipt.');
    $pending = (float)q_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE bill_id=? AND status='pending'", [$billId]);
    $avail = round((float)$bill['balance'] - $pending, 2);
    if ($avail <= 0) fail('Your earlier payment for this bill is still being verified. Please wait for the cashier.');
    if ($amount > $avail + 0.004) fail('The amount is more than the payable balance (' . peso($avail) . ($pending > 0 ? ', after ' . peso($pending) . ' pending verification' : '') . ').');
    if (q_val("SELECT id FROM payments WHERE method=? AND external_ref=? AND status<>'rejected'", [$method, $ext])) fail('This reference number was already submitted.');
    if (q_val("SELECT id FROM payments WHERE bill_id=? AND amount=? AND method=? AND status<>'rejected' AND created_at > (NOW() - INTERVAL 2 MINUTE)", [$billId, $amount, $method])) fail('This payment was just submitted. Check your payment history.');
    $proof = store_upload('proof', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'], 3145728, UPLOAD_DIR, '', true, 'proof of payment');
    try {
        $pdo->beginTransaction();
        $ref = gen_reference();
        // Always PENDING: a consumer submission never changes the bill until a cashier verifies it.
        $pdo->prepare("INSERT INTO payments (reference_no, bill_id, consumer_id, amount, method, payment_date, external_ref, proof_file, status, remarks, received_by) VALUES (?,?,?,?,?,?,?,?,'pending',?,?)")
            ->execute([$ref, $billId, $cid, $amount, $method, $date, $ext, $proof, $remarks ?: null, user()['id']]);
        $pdo->prepare("INSERT INTO payment_verifications (payment_id, action, performed_by, remarks) VALUES (?, 'recorded', ?, 'Submitted online by consumer')")->execute([(int)$pdo->lastInsertId(), user()['id']]);
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); @unlink(UPLOAD_DIR . $proof); fail('Could not save the payment. Please try again.'); }
    log_activity('portal_payment', 'payments', "$ref $method " . number_format($amount, 2) . " bill {$bill['bill_no']}");
    ok(['message' => "Payment $ref submitted. It will show as Pending until a cashier verifies it.", 'reference_no' => $ref]);
}

if ($action === 'complaints_list') {
    $st = $_POST['status'] ?? '';
    ok(['rows' => q_all('SELECT id, ticket_no, category, location, issue_date, description, status, admin_notes, created_at, resolved_at, (photo_file IS NOT NULL) has_photo FROM complaints WHERE consumer_id=?' . (in_array($st, ['new', 'in_progress', 'resolved'], true) ? ' AND status=?' : '') . ' ORDER BY id DESC LIMIT 100',
        in_array($st, ['new', 'in_progress', 'resolved'], true) ? [$cid, $st] : [$cid]),
      'defaults' => ['contact_no' => $me['contact_no'], 'email' => $me['email'], 'address' => $me['address']]]);
}

if ($action === 'complaint_save') {
    ensure_complaints_table();
    $cat = $_POST['category'] ?? ''; $loc = post_str('location'); $since = post_str('issue_date', 10); $desc = post_str('description', 1000);
    $phone = post_str('contact_no', 30); $email = post_str('email', 120);
    if (!in_array($cat, COMPLAINT_CATEGORIES, true)) fail('Choose an issue category.');
    if ($loc === '') fail('Enter the exact location of the problem.');
    if (!valid_date($since) || $since > date('Y-m-d')) fail('Enter the date the issue started (not a future date).');
    if (!preg_match('/^[0-9+\-() ]{7,20}$/', $phone)) fail('Enter a valid contact number.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
    if (mb_strlen($desc) < 10) fail('Describe the problem in a few words (at least 10 characters).');
    if ((int)q_val('SELECT COUNT(*) FROM complaints WHERE consumer_id=? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [$cid]) >= 5) fail('You have sent several complaints in the last hour. Please wait or call the office.');
    $photo = store_upload('photo', ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'], 2097152, COMPLAINT_DIR, 'cmp_', false, 'photo');
    $ticket = 'CMP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $pdo->prepare('INSERT INTO complaints (ticket_no, email, full_name, contact_no, meter_no, consumer_id, location, category, issue_date, description, photo_file, ip) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$ticket, $email, $me['full_name'], $phone, $me['meter_no'] ?: null, $cid, $loc, $cat, $since, $desc, $photo, $_SERVER['REMOTE_ADDR'] ?? null]);
    log_activity('portal_complaint', 'complaints', "$ticket $cat");
    ok(['message' => "Complaint sent. Your reference number is $ticket.", 'ticket_no' => $ticket]);
}

if ($action === 'change_password') {
    $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
    $hash = q_val('SELECT password FROM users WHERE id=?', [user()['id']]);
    if (!$hash || !password_verify($cur, $hash)) fail('Your current password is incorrect.');
    if (strlen($new) < 8) fail('The new password must be at least 8 characters.');
    if ($new !== $new2) fail('The new passwords do not match.');
    $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), user()['id']]);
    log_activity('change_password', 'auth', 'Consumer changed password');
    ok(['message' => 'Password updated.']);
}

if ($action === 'update_contact') {
    $phone = post_str('contact_no', 30); $email = post_str('email', 120);
    if (!preg_match('/^[0-9+\-() ]{7,20}$/', $phone)) fail('Enter a valid contact number.');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
    $pdo->prepare('UPDATE consumers SET contact_no=?, email=? WHERE id=?')->execute([$phone, $email ?: null, $cid]);
    log_activity('update_contact', 'consumers', $me['account_no']);
    ok(['message' => 'Contact details saved.']);
}
fail('Unknown action');
