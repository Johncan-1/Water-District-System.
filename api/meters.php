<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'meter_reader']);
$pdo = db();

function prev_reading_for(int $meterId, string $period): array {
    $r = q_one("SELECT current_reading, billing_period FROM meter_readings WHERE meter_id=? AND billing_period < ? ORDER BY billing_period DESC LIMIT 1", [$meterId, $period]);
    if ($r) return [(float)$r['current_reading'], $r['billing_period']];
    return [(float)q_val('SELECT initial_reading FROM meters WHERE id=?', [$meterId]), null];
}
function is_high_usage(int $meterId, string $period, float $m3): bool {
    $avg = (float)q_val("SELECT AVG(c) FROM (SELECT consumption c FROM meter_readings WHERE meter_id=? AND billing_period < ? ORDER BY billing_period DESC LIMIT 3) t", [$meterId, $period]);
    $thr = (float)setting('high_usage_min_m3', 40);
    if ($avg > 0) $thr = max($thr, $avg * (float)setting('high_usage_percent', 150) / 100);
    return $m3 > $thr;
}

if ($action === 'meters_list') {
    $where = ['1=1']; $p = [];
    if ($s = post_str('search', 60)) { $where[] = '(m.meter_no LIKE ? OR c.full_name LIKE ? OR c.account_no LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
    if (in_array($_POST['status'] ?? '', ['active', 'inactive', 'faulty'], true)) { $where[] = 'm.status=?'; $p[] = $_POST['status']; }
    $from = 'FROM meters m LEFT JOIN consumers c ON c.id=m.consumer_id WHERE ' . implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) $from", $p);
    [$page, $pages, $off] = paginate($total, 10, (int)($_POST['page'] ?? 1));
    $rows = q_all("SELECT m.*, c.full_name, c.account_no,
        (SELECT current_reading FROM meter_readings r WHERE r.meter_id=m.id ORDER BY r.billing_period DESC LIMIT 1) last_reading,
        (SELECT billing_period FROM meter_readings r WHERE r.meter_id=m.id ORDER BY r.billing_period DESC LIMIT 1) last_period
        $from ORDER BY m.id DESC LIMIT 10 OFFSET $off", $p);
    ok(['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total]);
}

if ($action === 'meter_save') {
    only(['admin']);
    $id = (int)($_POST['id'] ?? 0);
    $no = strtoupper(post_str('meter_no', 30)); $cid = (int)($_POST['consumer_id'] ?? 0) ?: null;
    $date = post_str('install_date', 10); $init = max(0, post_num('initial_reading')); $st = $_POST['status'] ?? 'active';
    if (!preg_match('/^[A-Z0-9\-_.]{3,30}$/', $no)) fail('Meter number must be 3-30 characters (letters, numbers, - _ .).');
    if (!in_array($st, ['active', 'inactive', 'faulty'], true)) $st = 'active';
    if ($date !== '' && !valid_date($date)) fail('Invalid install date.');
    if ($cid && !q_val('SELECT id FROM consumers WHERE id=?', [$cid])) fail('Consumer not found.');
    if ($cid && q_val('SELECT id FROM meters WHERE consumer_id=? AND id<>?', [$cid, $id])) fail('That consumer already has a meter assigned.');
    if (q_val('SELECT id FROM meters WHERE meter_no=? AND id<>?', [$no, $id])) fail('Meter number already exists.');
    if ($id) {
        if ($init != (float)q_val('SELECT initial_reading FROM meters WHERE id=?', [$id]) && q_val('SELECT id FROM meter_readings WHERE meter_id=? LIMIT 1', [$id])) fail('Initial reading cannot be changed after readings exist.');
        $pdo->prepare('UPDATE meters SET meter_no=?, consumer_id=?, install_date=?, initial_reading=?, status=? WHERE id=?')->execute([$no, $cid, $date ?: null, $init, $st, $id]);
    } else {
        $pdo->prepare('INSERT INTO meters (meter_no, consumer_id, install_date, initial_reading, status) VALUES (?,?,?,?,?)')->execute([$no, $cid, $date ?: null, $init, $st]);
    }
    log_activity($id ? 'update' : 'register', 'meters', $no);
    ok(['message' => 'Meter saved.']);
}

if ($action === 'consumer_options') {
    ok(['rows' => q_all("SELECT id, account_no, full_name FROM consumers WHERE status='active' ORDER BY full_name")]);
}
if ($action === 'reading_options') {
    ok(['rows' => q_all("SELECT m.id, m.meter_no, c.account_no, c.full_name FROM meters m JOIN consumers c ON c.id=m.consumer_id WHERE m.status='active' AND c.status='active' ORDER BY c.full_name")]);
}

if ($action === 'reading_prev') {
    $mid = (int)($_POST['meter_id'] ?? 0); $period = post_str('period', 7);
    if (!$mid || !valid_period($period)) fail('Select a meter and billing period.');
    [$prev, $pp] = prev_reading_for($mid, $period);
    $dup = (bool)q_val('SELECT id FROM meter_readings WHERE meter_id=? AND billing_period=?', [$mid, $period]);
    ok(['previous' => $prev, 'previous_period' => $pp, 'duplicate' => $dup]);
}

if ($action === 'reading_save') {
    $mid = (int)($_POST['meter_id'] ?? 0); $period = post_str('period', 7); $cur = post_num('current_reading');
    $date = post_str('reading_date', 10) ?: date('Y-m-d'); $remarks = post_str('remarks');
    if (!valid_period($period)) fail('Select a valid billing period.');
    if ($period > date('Y-m')) fail('Billing period cannot be in the future.');
    if (!valid_date($date)) fail('Invalid reading date.');
    if (($_POST['current_reading'] ?? '') === '' || !is_numeric(str_replace(',', '', $_POST['current_reading']))) fail('Enter the current meter reading.');
    $m = q_one("SELECT m.id, m.meter_no, m.consumer_id, m.status, c.status cstatus FROM meters m JOIN consumers c ON c.id=m.consumer_id WHERE m.id=?", [$mid]);
    if (!$m) fail('Meter not found or not assigned to a consumer.');
    if ($m['status'] !== 'active' || $m['cstatus'] !== 'active') fail('Meter or consumer connection is not active.');
    if (q_val('SELECT id FROM meter_readings WHERE meter_id=? AND billing_period=?', [$mid, $period])) fail('A reading for this meter and billing period already exists. Ask an administrator to correct it.');
    if (q_val('SELECT id FROM meter_readings WHERE meter_id=? AND billing_period > ?', [$mid, $period])) fail('A later reading already exists for this meter. Earlier periods cannot be added.');
    [$prev] = prev_reading_for($mid, $period);
    if ($cur < $prev) fail('Current reading (' . number_format($cur, 2) . ') cannot be lower than the previous reading (' . number_format($prev, 2) . ').');
    $cons = round($cur - $prev, 2);
    $high = is_high_usage($mid, $period, $cons) ? 1 : 0;
    $pdo->prepare('INSERT INTO meter_readings (meter_id, consumer_id, billing_period, previous_reading, current_reading, consumption, reading_date, read_by, is_high, remarks) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$mid, $m['consumer_id'], $period, $prev, $cur, $cons, $date, user()['id'], $high, $remarks ?: null]);
    log_activity('submit_reading', 'meters', "{$m['meter_no']} $period = $cons m3");
    ok(['message' => "Reading saved: $cons m³ consumed." . ($high ? ' ⚠ Unusually high consumption flagged.' : ''), 'consumption' => $cons, 'high' => $high]);
}

if ($action === 'readings_list') {
    $where = ['1=1']; $p = [];
    if (valid_period(post_str('period', 7))) { $where[] = 'r.billing_period=?'; $p[] = $_POST['period']; }
    if ($s = post_str('search', 60)) { $where[] = '(m.meter_no LIKE ? OR c.full_name LIKE ? OR c.account_no LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
    if (($_POST['high'] ?? '') === '1') $where[] = 'r.is_high=1';
    $from = 'FROM meter_readings r JOIN meters m ON m.id=r.meter_id JOIN consumers c ON c.id=r.consumer_id LEFT JOIN users u ON u.id=r.read_by WHERE ' . implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) $from", $p);
    [$page, $pages, $off] = paginate($total, 12, (int)($_POST['page'] ?? 1));
    $rows = q_all("SELECT r.*, m.meter_no, c.full_name, c.account_no, u.full_name reader,
        (SELECT status FROM bills b WHERE b.reading_id=r.id) bill_status,
        (SELECT COALESCE(amount_paid,0) FROM bills b WHERE b.reading_id=r.id) bill_paid,
        NOT EXISTS (SELECT 1 FROM meter_readings x WHERE x.meter_id=r.meter_id AND x.billing_period > r.billing_period) is_latest
        $from ORDER BY r.billing_period DESC, r.id DESC LIMIT 12 OFFSET $off", $p);
    foreach ($rows as &$r) $r['can_correct'] = (bool)$r['is_latest'] && (float)$r['bill_paid'] == 0.0;
    ok(['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total]);
}

if ($action === 'reading_correct') {
    only(['admin']);
    $id = (int)($_POST['id'] ?? 0); $new = post_num('new_reading'); $reason = post_str('reason');
    if (strlen($reason) < 5) fail('Please give a reason for the correction (min. 5 characters).');
    $r = q_one('SELECT r.*, m.meter_no, c.connection_type FROM meter_readings r JOIN meters m ON m.id=r.meter_id JOIN consumers c ON c.id=r.consumer_id WHERE r.id=?', [$id]);
    if (!$r) fail('Reading not found.');
    if (q_val('SELECT id FROM meter_readings WHERE meter_id=? AND billing_period > ?', [$r['meter_id'], $r['billing_period']])) fail('Only the latest reading of a meter can be corrected.');
    $bill = q_one('SELECT * FROM bills WHERE reading_id=?', [$id]);
    if ($bill && ((float)$bill['amount_paid'] > 0 || q_val("SELECT id FROM payments WHERE bill_id=? AND status='pending' LIMIT 1", [$bill['id']]))) fail('This reading is already billed and has payments. It cannot be corrected.');
    if ($new < (float)$r['previous_reading']) fail('Corrected reading cannot be lower than the previous reading.');
    $cons = round($new - (float)$r['previous_reading'], 2);
    try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE meter_readings SET current_reading=?, consumption=?, is_high=? WHERE id=?')->execute([$new, $cons, is_high_usage((int)$r['meter_id'], $r['billing_period'], $cons) ? 1 : 0, $id]);
        $pdo->prepare('INSERT INTO reading_corrections (reading_id, old_reading, new_reading, reason, corrected_by) VALUES (?,?,?,?,?)')->execute([$id, $r['current_reading'], $new, $reason, user()['id']]);
        if ($bill) {
            $pdo->prepare('UPDATE bills SET consumption=? WHERE id=?')->execute([$cons, $bill['id']]);
            recalc_bill_totals((int)$bill['id'], calc_water_charge($r['connection_type'], $cons));
        }
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Correction failed: ' . $ex->getMessage()); }
    log_activity('correct_reading', 'meters', "{$r['meter_no']} {$r['billing_period']}: {$r['current_reading']} -> $new ($reason)");
    ok(['message' => 'Reading corrected and logged.' . ($bill ? ' The bill was recalculated.' : '')]);
}

if ($action === 'trends') {
    $mid = (int)($_POST['meter_id'] ?? 0);
    $rows = array_column(q_all('SELECT billing_period p, SUM(consumption) v FROM meter_readings' . ($mid ? ' WHERE meter_id=?' : '') . ' GROUP BY billing_period', $mid ? [$mid] : []), 'v', 'p');
    $labels = []; $data = [];
    for ($i = 11; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i month")); $labels[] = date('M Y', strtotime("$k-01")); $data[] = round((float)($rows[$k] ?? 0), 2); }
    $top = q_all("SELECT c.full_name, m.meter_no, r.consumption, r.billing_period FROM meter_readings r JOIN meters m ON m.id=r.meter_id JOIN consumers c ON c.id=r.consumer_id WHERE r.billing_period=(SELECT MAX(billing_period) FROM meter_readings) ORDER BY r.consumption DESC LIMIT 5");
    ok(['labels' => $labels, 'data' => $data, 'top' => $top]);
}
fail('Unknown action');
