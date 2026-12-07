<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'cashier']);
$pdo = db();

if ($action === 'list') {
    $where = ['1=1']; $p = [];
    if ($s = post_str('search', 60)) { $where[] = '(p.reference_no LIKE ? OR p.external_ref LIKE ? OR c.full_name LIKE ? OR c.account_no LIKE ?)'; array_push($p, ...array_fill(0, 4, "%$s%")); }
    if (in_array($_POST['status'] ?? '', ['pending', 'verified', 'rejected'], true)) { $where[] = 'p.status=?'; $p[] = $_POST['status']; }
    if (in_array($_POST['method'] ?? '', METHODS, true)) { $where[] = 'p.method=?'; $p[] = $_POST['method']; }
    if (valid_date(post_str('from', 10))) { $where[] = 'p.payment_date >= ?'; $p[] = $_POST['from']; }
    if (valid_date(post_str('to', 10))) { $where[] = 'p.payment_date <= ?'; $p[] = $_POST['to']; }
    $from = 'FROM payments p JOIN consumers c ON c.id=p.consumer_id JOIN bills b ON b.id=p.bill_id LEFT JOIN users u1 ON u1.id=p.received_by LEFT JOIN users u2 ON u2.id=p.verified_by WHERE ' . implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) $from", $p);
    $sum = q_one("SELECT COALESCE(SUM(CASE WHEN p.status='verified' THEN p.amount END),0) verified, COALESCE(SUM(CASE WHEN p.status='pending' THEN p.amount END),0) pending $from", $p);
    [$page, $pages, $off] = paginate($total, 12, (int)($_POST['page'] ?? 1));
    $rows = q_all("SELECT p.*, c.full_name, c.account_no, b.bill_no, b.billing_period, u1.full_name received_name, u2.full_name verified_name $from ORDER BY p.id DESC LIMIT 12 OFFSET $off", $p);
    ok(['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total, 'sum' => $sum]);
}

if ($action === 'payable') {
    $s = post_str('search', 60);
    $rows = q_all("SELECT b.id, b.bill_no, b.billing_period, b.total_amount, b.balance, b.due_date, c.full_name, c.account_no,
        (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.bill_id=b.id AND p.status='pending') pending
        FROM bills b JOIN consumers c ON c.id=b.consumer_id
        WHERE b.status IN ('unpaid','partial') AND b.balance > 0 AND (c.account_no LIKE ? OR c.full_name LIKE ? OR b.bill_no LIKE ?)
        ORDER BY c.full_name, b.billing_period LIMIT 15", ["%$s%", "%$s%", "%$s%"]);
    ok(['rows' => $rows]);
}

if ($action === 'save') {
    $billId = (int)($_POST['bill_id'] ?? 0); $amount = round(post_num('amount'), 2);
    $method = $_POST['method'] ?? ''; $date = post_str('payment_date', 10) ?: date('Y-m-d');
    $ext = post_str('external_ref', 80); $remarks = post_str('remarks');
    $bill = q_one('SELECT * FROM bills WHERE id=?', [$billId]);
    if (!$bill) fail('Select the bill being paid.');
    if (!in_array($bill['status'], ['unpaid', 'partial'], true)) fail('This bill is not open for payment.');
    if (!in_array($method, METHODS, true)) fail('Select a payment method.');
    if ($amount <= 0) fail('Enter a valid amount.');
    if (!valid_date($date) || $date > date('Y-m-d')) fail('Payment date cannot be in the future.');
    $pending = (float)q_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE bill_id=? AND status='pending'", [$billId]);
    $avail = round((float)$bill['balance'] - $pending, 2);
    if ($amount > $avail + 0.004) fail('Amount exceeds the payable balance (' . peso($avail) . ($pending > 0 ? ', after ' . peso($pending) . ' pending verification' : '') . ').');
    $online = $method !== 'Cash';
    if ($online && $ext === '') fail('Enter the transaction/reference number from the payment app or bank.');
    if ($ext !== '' && q_val("SELECT id FROM payments WHERE method=? AND external_ref=? AND status<>'rejected'", [$method, $ext])) fail('Duplicate transaction: this reference number was already recorded.');
    if (q_val("SELECT id FROM payments WHERE bill_id=? AND amount=? AND method=? AND status<>'rejected' AND created_at > (NOW() - INTERVAL 2 MINUTE)", [$billId, $amount, $method])) fail('A identical payment was just recorded. Please check the transaction history.');
    $proof = null;
    if (!empty($_FILES['proof']['name'])) {
        $f = $_FILES['proof'];
        if ($f['error'] !== UPLOAD_ERR_OK) fail('Proof upload failed.');
        if ($f['size'] > 3 * 1024 * 1024) fail('Proof file must be 3 MB or smaller.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $x = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$mime] ?? null;
        if (!$x) fail('Proof must be a JPG, PNG or PDF file.');
        $proof = bin2hex(random_bytes(12)) . '.' . $x;
    } elseif ($online) fail('Upload the proof of payment (screenshot or receipt).');
    try {
        $pdo->beginTransaction();
        $ref = gen_reference();
        $pdo->prepare('INSERT INTO payments (reference_no, bill_id, consumer_id, amount, method, payment_date, external_ref, proof_file, status, remarks, received_by) VALUES (?,?,?,?,?,?,?,?,\'pending\',?,?)')
            ->execute([$ref, $billId, $bill['consumer_id'], $amount, $method, $date, $ext ?: null, $proof, $remarks ?: null, user()['id']]);
        $pid = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO payment_verifications (payment_id, action, performed_by, remarks) VALUES (?, 'recorded', ?, ?)")->execute([$pid, user()['id'], $online ? 'Submitted for verification' : 'Cash received at counter']);
        if (!$online) { // cash is received in hand by the cashier -> verified at once
            $pdo->prepare("UPDATE payments SET status='verified', verified_by=?, verified_at=NOW() WHERE id=?")->execute([user()['id'], $pid]);
            $pdo->prepare("INSERT INTO payment_verifications (payment_id, action, performed_by, remarks) VALUES (?, 'verified', ?, 'Cash payment confirmed by cashier')")->execute([$pid, user()['id']]);
            refresh_bill($billId);
        }
        if ($proof && !move_uploaded_file($_FILES['proof']['tmp_name'], UPLOAD_DIR . $proof)) throw new Exception('Could not store the proof file (check uploads folder permissions).');
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Payment failed: ' . $ex->getMessage()); }
    log_activity('record_payment', 'payments', "$ref $method " . number_format($amount, 2) . " bill {$bill['bill_no']}");
    ok(['message' => $online ? "Payment $ref submitted. It stays PENDING until a cashier verifies it." : "Cash payment $ref recorded.", 'id' => $pid, 'reference_no' => $ref, 'status' => $online ? 'pending' : 'verified']);
}

if ($action === 'verify') {
    $id = (int)($_POST['id'] ?? 0); $decision = $_POST['decision'] ?? ''; $remarks = post_str('remarks');
    $p = q_one('SELECT * FROM payments WHERE id=?', [$id]);
    if (!$p || $p['status'] !== 'pending') fail('Only pending payments can be verified or rejected.');
    if (!in_array($decision, ['verify', 'reject'], true)) fail('Invalid decision.');
    if ($decision === 'reject' && strlen($remarks) < 3) fail('Enter the reason for rejection.');
    try {
        $pdo->beginTransaction();
        $billId = (int)$p['bill_id'];
        while (($b = q_one('SELECT id, status, carried_to, balance FROM bills WHERE id=?', [$billId])) && $b['status'] === 'carried' && $b['carried_to']) $billId = (int)$b['carried_to'];
        if ($billId !== (int)$p['bill_id']) $pdo->prepare('UPDATE payments SET bill_id=? WHERE id=?')->execute([$billId, $id]); // balance was carried forward
        if ($decision === 'verify') {
            $bal = (float)q_val('SELECT balance FROM bills WHERE id=?', [$billId]);
            if ((float)$p['amount'] > $bal + 0.004) { $pdo->rollBack(); fail('Amount exceeds the bill\'s current balance (' . peso($bal) . '). Reject it or ask the consumer for a corrected payment.'); }
            $pdo->prepare("UPDATE payments SET status='verified', verified_by=?, verified_at=NOW() WHERE id=?")->execute([user()['id'], $id]);
            refresh_bill($billId);
        } else {
            $pdo->prepare("UPDATE payments SET status='rejected', verified_by=?, verified_at=NOW(), remarks=CONCAT(COALESCE(remarks,''),' [Rejected: ', ?, ']') WHERE id=?")->execute([user()['id'], $remarks, $id]);
        }
        $pdo->prepare('INSERT INTO payment_verifications (payment_id, action, performed_by, remarks) VALUES (?,?,?,?)')->execute([$id, $decision === 'verify' ? 'verified' : 'rejected', user()['id'], $remarks ?: null]);
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Failed: ' . $ex->getMessage()); }
    log_activity($decision, 'payments', $p['reference_no']);
    ok(['message' => $decision === 'verify' ? 'Payment verified. The bill balance was updated.' : 'Payment rejected.']);
}
fail('Unknown action');
