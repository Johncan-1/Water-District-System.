<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'cashier']);
$pdo = db();

if ($action === 'list') {
    $where = ['1=1']; $p = [];
    if ($s = post_str('search', 80)) {
        $where[] = '(c.account_no LIKE ? OR c.full_name LIKE ? OR c.address LIKE ? OR c.contact_no LIKE ? OR m.meter_no LIKE ?)';
        array_push($p, ...array_fill(0, 5, "%$s%"));
    }
    if (in_array($_POST['status'] ?? '', ['active', 'inactive'], true)) { $where[] = 'c.status = ?'; $p[] = $_POST['status']; }
    if (in_array($_POST['type'] ?? '', CONN_TYPES, true)) { $where[] = 'c.connection_type = ?'; $p[] = $_POST['type']; }
    $sorts = ['account_no' => 'c.account_no', 'full_name' => 'c.full_name', 'connection_type' => 'c.connection_type', 'status' => 'c.status', 'created_at' => 'c.created_at', 'balance' => 'balance'];
    $sort = $sorts[$_POST['sort'] ?? ''] ?? 'c.id';
    $dir = ($_POST['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
    $from = 'FROM consumers c LEFT JOIN meters m ON m.consumer_id = c.id WHERE ' . implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) $from", $p);
    [$page, $pages, $off] = paginate($total, 10, (int)($_POST['page'] ?? 1));
    $rows = q_all("SELECT c.*, m.meter_no, (SELECT COALESCE(SUM(b.balance),0) FROM bills b WHERE b.consumer_id=c.id AND b.status IN ('unpaid','partial')) AS balance $from ORDER BY $sort $dir LIMIT 10 OFFSET $off", $p);
    ok(['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages]);
}

if ($action === 'get') {
    $r = q_one('SELECT c.*, m.meter_no, m.initial_reading FROM consumers c LEFT JOIN meters m ON m.consumer_id=c.id WHERE c.id = ?', [(int)($_POST['id'] ?? 0)]);
    $r ? ok(['row' => $r]) : fail('Consumer not found.');
}

if ($action === 'save') {
    only(['admin']);
    $id = (int)($_POST['id'] ?? 0);
    $name = post_str('full_name', 150); $addr = post_str('address'); $contact = post_str('contact_no', 30);
    $email = post_str('email', 120); $type = $_POST['connection_type'] ?? ''; $status = $_POST['status'] ?? 'active';
    $meterNo = strtoupper(post_str('meter_no', 30)); $initial = max(0, post_num('initial_reading'));
    if ($name === '' || $addr === '') fail('Full name and address are required.');
    if (!preg_match('/^[0-9+\-() ]{7,20}$/', $contact)) fail('Enter a valid contact number.');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
    if (!in_array($type, CONN_TYPES, true)) fail('Select a connection type.');
    if (!in_array($status, ['active', 'inactive'], true)) $status = 'active';
    if ($meterNo !== '' && !preg_match('/^[A-Z0-9\-_.]{3,30}$/', $meterNo)) fail('Meter number may only contain letters, numbers, dash, dot or underscore (3-30 chars).');
    try {
        $pdo->beginTransaction();
        if ($id) {
            $pdo->prepare('UPDATE consumers SET full_name=?, address=?, contact_no=?, email=?, connection_type=?, status=? WHERE id=?')
                ->execute([$name, $addr, $contact, $email ?: null, $type, $status, $id]);
            $acct = q_val('SELECT account_no FROM consumers WHERE id=?', [$id]);
        } else {
            $acct = gen_account_no();
            $pdo->prepare('INSERT INTO consumers (account_no, full_name, address, contact_no, email, connection_type, status, created_by) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$acct, $name, $addr, $contact, $email ?: null, $type, $status, user()['id']]);
            $id = (int)$pdo->lastInsertId();
        }
        if ($meterNo !== '') {
            $cur = q_one('SELECT meter_no FROM meters WHERE consumer_id = ?', [$id]);
            if (!$cur || $cur['meter_no'] !== $meterNo) {
                $m = q_one('SELECT id, consumer_id FROM meters WHERE meter_no = ?', [$meterNo]);
                if ($m && $m['consumer_id'] && (int)$m['consumer_id'] !== $id) { $pdo->rollBack(); fail("Meter $meterNo is already assigned to another consumer."); }
                $pdo->prepare('UPDATE meters SET consumer_id = NULL WHERE consumer_id = ?')->execute([$id]);
                if ($m) $pdo->prepare('UPDATE meters SET consumer_id = ? WHERE id = ?')->execute([$id, $m['id']]);
                else $pdo->prepare("INSERT INTO meters (meter_no, consumer_id, install_date, initial_reading, status) VALUES (?,?,CURDATE(),?, 'active')")->execute([$meterNo, $id, $initial]);
            }
        }
        $pdo->commit();
        log_activity($_POST['id'] ? 'update' : 'create', 'consumers', "$acct - $name");
        ok(['message' => 'Consumer saved.', 'account_no' => $acct, 'id' => $id]);
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Could not save consumer: ' . $ex->getMessage()); }
}

if ($action === 'toggle') {
    only(['admin']);
    $id = (int)($_POST['id'] ?? 0);
    $c = q_one('SELECT account_no, status FROM consumers WHERE id=?', [$id]);
    if (!$c) fail('Consumer not found.');
    $new = $c['status'] === 'active' ? 'inactive' : 'active';
    $pdo->prepare('UPDATE consumers SET status=? WHERE id=?')->execute([$new, $id]);
    log_activity($new === 'active' ? 'activate' : 'deactivate', 'consumers', $c['account_no']);
    ok(['message' => "Connection {$c['account_no']} is now $new.", 'status' => $new]);
}
fail('Unknown action');
