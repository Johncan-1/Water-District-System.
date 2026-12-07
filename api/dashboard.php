<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'cashier', 'meter_reader']);
if ($action !== 'stats') fail('Unknown action');

$c = q_one("SELECT COUNT(*) total, COALESCE(SUM(status='active'),0) active, COALESCE(SUM(status='inactive'),0) inactive FROM consumers");
$lastP = q_one("SELECT billing_period, SUM(consumption) m3 FROM meter_readings GROUP BY billing_period ORDER BY billing_period DESC LIMIT 1");
$paid = q_one("SELECT COUNT(*) n, COALESCE(SUM(total_amount),0) amt FROM bills WHERE status='paid'");
$unpaid = q_one("SELECT COUNT(*) n, COALESCE(SUM(balance),0) amt FROM bills WHERE status IN ('unpaid','partial')");
$pend = q_one("SELECT COUNT(*) n, COALESCE(SUM(amount),0) amt FROM payments WHERE status='pending'");
$rev = q_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='verified' AND DATE_FORMAT(payment_date,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')");
$totM3 = q_val("SELECT COALESCE(SUM(consumption),0) FROM meter_readings");

$cm = null;
if (in_array($_SESSION['user']['role'], ['admin', 'cashier'], true)) {
    ensure_complaints_table();
    $cm = q_one("SELECT COUNT(*) total, COALESCE(SUM(status='new'),0) new_n, COALESCE(SUM(status='in_progress'),0) prog, COALESCE(SUM(status='resolved'),0) res FROM complaints");
    $cm = array_map('intval', $cm);
}

// 12-month series
$labels = []; $cons = []; $revs = [];
$cm = array_column(q_all("SELECT billing_period p, SUM(consumption) v FROM meter_readings GROUP BY billing_period"), 'v', 'p');
$rm = array_column(q_all("SELECT DATE_FORMAT(payment_date,'%Y-%m') p, SUM(amount) v FROM payments WHERE status='verified' GROUP BY p"), 'v', 'p');
for ($i = 11; $i >= 0; $i--) {
    $k = date('Y-m', strtotime("first day of -$i month"));
    $labels[] = date('M Y', strtotime($k . '-01'));
    $cons[] = round((float)($cm[$k] ?? 0), 2);
    $revs[] = round((float)($rm[$k] ?? 0), 2);
}

ok([
  'cards' => [
    'consumers' => (int)$c['total'], 'active' => (int)$c['active'], 'inactive' => (int)$c['inactive'],
    'consumption' => (float)$totM3, 'last_period' => $lastP['billing_period'] ?? null, 'last_period_m3' => (float)($lastP['m3'] ?? 0),
    'paid_n' => (int)$paid['n'], 'paid_amt' => (float)$paid['amt'],
    'unpaid_n' => (int)$unpaid['n'], 'unpaid_amt' => (float)$unpaid['amt'],
    'pending_n' => (int)$pend['n'], 'pending_amt' => (float)$pend['amt'],
    'revenue' => (float)$rev,
  ],
  'complaints' => $cm,
  'chart' => ['labels' => $labels, 'consumption' => $cons, 'revenue' => $revs],
  'payments' => q_all("SELECT p.reference_no, p.amount, p.method, p.status, p.payment_date, c.full_name FROM payments p JOIN consumers c ON c.id=p.consumer_id ORDER BY p.id DESC LIMIT 7"),
  'consumers' => q_all("SELECT account_no, full_name, connection_type, created_at FROM consumers ORDER BY id DESC LIMIT 6"),
  'readings' => q_all("SELECT r.billing_period, r.consumption, r.is_high, m.meter_no, c.full_name FROM meter_readings r JOIN meters m ON m.id=r.meter_id JOIN consumers c ON c.id=r.consumer_id ORDER BY r.id DESC LIMIT 7"),
  'overdue_count' => (int)q_val("SELECT COUNT(*) FROM bills WHERE status IN ('unpaid','partial') AND due_date < CURDATE()"),
  'overdue' => q_all("SELECT b.bill_no, b.balance, b.due_date, DATEDIFF(CURDATE(), b.due_date) days, c.full_name, c.account_no FROM bills b JOIN consumers c ON c.id=b.consumer_id WHERE b.status IN ('unpaid','partial') AND b.due_date < CURDATE() ORDER BY b.due_date ASC LIMIT 6"),
  'announcements' => q_all("SELECT title, body, created_at FROM announcements WHERE is_active=1 ORDER BY id DESC LIMIT 4"),
]);
