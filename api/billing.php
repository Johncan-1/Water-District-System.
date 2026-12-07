<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'cashier']);
$pdo = db();

if ($action === 'list') {
    $where = ['1=1']; $p = [];
    if ($s = post_str('search', 60)) { $where[] = '(b.bill_no LIKE ? OR c.full_name LIKE ? OR c.account_no LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
    $st = $_POST['status'] ?? '';
    if (in_array($st, ['paid', 'unpaid', 'partial', 'carried'], true)) { $where[] = 'b.status=?'; $p[] = $st; }
    if ($st === 'overdue') $where[] = "b.status IN ('unpaid','partial') AND b.due_date < CURDATE()";
    if (valid_period(post_str('period', 7))) { $where[] = 'b.billing_period=?'; $p[] = $_POST['period']; }
    $sorts = ['bill_no' => 'b.bill_no', 'billing_period' => 'b.billing_period', 'total_amount' => 'b.total_amount', 'balance' => 'b.balance', 'due_date' => 'b.due_date', 'full_name' => 'c.full_name'];
    $sort = $sorts[$_POST['sort'] ?? ''] ?? 'b.id'; $dir = ($_POST['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
    $from = 'FROM bills b JOIN consumers c ON c.id=b.consumer_id WHERE ' . implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) $from", $p);
    $sum = q_one("SELECT COALESCE(SUM(b.total_amount),0) billed, COALESCE(SUM(b.balance),0) bal $from", $p);
    [$page, $pages, $off] = paginate($total, 12, (int)($_POST['page'] ?? 1));
    $rows = q_all("SELECT b.*, c.full_name, c.account_no, (b.status IN ('unpaid','partial') AND b.due_date < CURDATE()) AS is_overdue $from ORDER BY $sort $dir LIMIT 12 OFFSET $off", $p);
    ok(['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total, 'sum' => $sum]);
}

if ($action === 'generate') {
    only(['admin']);
    $period = post_str('period', 7); $issue = post_str('issue_date', 10) ?: date('Y-m-d');
    if (!valid_period($period)) fail('Select a billing period.');
    if (!valid_date($issue)) fail('Invalid issue date.');
    $due = post_str('due_date', 10) ?: date('Y-m-d', strtotime($issue . ' +' . (int)setting('due_days', 15) . ' days'));
    if (!valid_date($due) || $due < $issue) fail('Due date must be on or after the issue date.');
    $readings = q_all("SELECT r.*, c.connection_type FROM meter_readings r JOIN consumers c ON c.id=r.consumer_id
        WHERE r.billing_period=? AND c.status='active' AND NOT EXISTS (SELECT 1 FROM bills b WHERE b.consumer_id=r.consumer_id AND b.billing_period=r.billing_period)", [$period]);
    if (!$readings) fail('No unbilled readings found for ' . $period . '.');
    $n = 0; $sum = 0.0;
    try {
        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO bills (bill_no, consumer_id, meter_id, reading_id, billing_period, consumption, water_charge, previous_balance, penalty, adjustment, total_amount, amount_paid, balance, issue_date, due_date, status, created_by) VALUES (?,?,?,?,?,?,?,?,0,0,?,0,?,?,?,\'unpaid\',?)');
        foreach ($readings as $r) {
            $olds = q_all("SELECT id, balance FROM bills WHERE consumer_id=? AND status IN ('unpaid','partial') AND billing_period < ?", [$r['consumer_id'], $period]);
            $prev = round(array_sum(array_column($olds, 'balance')), 2);
            $charge = calc_water_charge($r['connection_type'], (float)$r['consumption']);
            $total = round($charge + $prev, 2);
            $ins->execute(['B' . str_replace('-', '', $period) . '-' . str_pad($r['consumer_id'], 5, '0', STR_PAD_LEFT), $r['consumer_id'], $r['meter_id'], $r['id'], $period, $r['consumption'], $charge, $prev, $total, $total, $issue, $due, user()['id']]);
            $newId = (int)$pdo->lastInsertId();
            foreach ($olds as $o) $pdo->prepare("UPDATE bills SET status='carried', carried_to=?, balance=0 WHERE id=?")->execute([$newId, $o['id']]);
            $n++; $sum += $total;
        }
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Billing failed: ' . $ex->getMessage()); }
    log_activity('generate_bills', 'billing', "$period: $n bills, total " . number_format($sum, 2));
    ok(['message' => "$n bill(s) generated for $period, totaling " . peso($sum) . '.']);
}

if ($action === 'apply_penalties') {
    only(['admin']);
    $pct = (float)setting('penalty_percent', 10); $grace = (int)setting('penalty_grace_days', 0);
    $bills = q_all("SELECT id, balance FROM bills WHERE status IN ('unpaid','partial') AND penalty_applied=0 AND balance>0 AND due_date < DATE_SUB(CURDATE(), INTERVAL $grace DAY)");
    if (!$bills) fail('No overdue bills are due for a penalty.');
    try {
        $pdo->beginTransaction(); $tot = 0.0;
        foreach ($bills as $b) {
            $pen = round((float)$b['balance'] * $pct / 100, 2); $tot += $pen;
            $pdo->prepare('UPDATE bills SET penalty = penalty + ?, penalty_applied = 1 WHERE id=?')->execute([$pen, $b['id']]);
            recalc_bill_totals((int)$b['id']);
        }
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Failed: ' . $ex->getMessage()); }
    log_activity('apply_penalties', 'billing', count($bills) . ' bills, ' . number_format($tot, 2));
    ok(['message' => 'Penalty of ' . $pct . '% applied to ' . count($bills) . ' overdue bill(s) (' . peso($tot) . ').']);
}

if ($action === 'adjust') {
    only(['admin']);
    $id = (int)($_POST['id'] ?? 0); $adj = round(post_num('adjustment'), 2); $reason = post_str('reason');
    $b = q_one('SELECT * FROM bills WHERE id=?', [$id]);
    if (!$b || $b['status'] === 'carried') fail('This bill cannot be adjusted.');
    if (strlen($reason) < 5) fail('Please provide a reason for the adjustment.');
    $newTotal = round((float)$b['water_charge'] + (float)$b['previous_balance'] + (float)$b['penalty'] - $adj, 2);
    if ($newTotal < (float)$b['amount_paid']) fail('Adjustment would make the total lower than the amount already paid.');
    $pdo->prepare('UPDATE bills SET adjustment=?, adjustment_reason=? WHERE id=?')->execute([$adj, $reason, $id]);
    recalc_bill_totals($id);
    log_activity('adjust_bill', 'billing', "{$b['bill_no']} adjustment=$adj ($reason)");
    ok(['message' => 'Adjustment saved and balance updated.']);
}
fail('Unknown action');
