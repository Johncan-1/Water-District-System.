<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'cashier']);
if ($action !== 'run') fail('Unknown action');

$type = $_POST['type'] ?? '';
$from = valid_date(post_str('from', 10)) ? $_POST['from'] : date('Y-01-01');
$to = valid_date(post_str('to', 10)) ? $_POST['to'] : date('Y-m-d');
if ($to < $from) fail('The end date must not be before the start date.');
$pf = substr($from, 0, 7); $pt = substr($to, 0, 7);
$M = 'money'; $N = 'num'; $I = 'int'; $T = 'text';

switch ($type) {
  case 'revenue_monthly':
    $title = 'Monthly Revenue (verified payments)';
    $cols = [['k' => 'month', 'l' => 'Month', 't' => $T], ['k' => 'n', 'l' => 'Payments', 't' => $I, 'sum' => 1], ['k' => 'total', 'l' => 'Revenue', 't' => $M, 'sum' => 1]];
    $rows = q_all("SELECT DATE_FORMAT(payment_date,'%Y-%m') month, COUNT(*) n, SUM(amount) total FROM payments WHERE status='verified' AND payment_date BETWEEN ? AND ? GROUP BY month ORDER BY month", [$from, $to]);
    $chart = 'total'; break;
  case 'revenue_method':
    $title = 'Collections by Payment Method';
    $cols = [['k' => 'method', 'l' => 'Method', 't' => $T], ['k' => 'n', 'l' => 'Payments', 't' => $I, 'sum' => 1], ['k' => 'total', 'l' => 'Amount', 't' => $M, 'sum' => 1]];
    $rows = q_all("SELECT method, COUNT(*) n, SUM(amount) total FROM payments WHERE status='verified' AND payment_date BETWEEN ? AND ? GROUP BY method ORDER BY total DESC", [$from, $to]);
    $chart = 'total'; break;
  case 'collections_daily':
    $title = 'Daily Collection Report';
    $cols = [['k' => 'd', 'l' => 'Date', 't' => $T], ['k' => 'n', 'l' => 'Payments', 't' => $I, 'sum' => 1], ['k' => 'cash', 'l' => 'Cash', 't' => $M, 'sum' => 1], ['k' => 'online', 'l' => 'Online', 't' => $M, 'sum' => 1], ['k' => 'total', 'l' => 'Total', 't' => $M, 'sum' => 1]];
    $rows = q_all("SELECT payment_date d, COUNT(*) n, SUM(CASE WHEN method='Cash' THEN amount ELSE 0 END) cash, SUM(CASE WHEN method<>'Cash' THEN amount ELSE 0 END) online, SUM(amount) total FROM payments WHERE status='verified' AND payment_date BETWEEN ? AND ? GROUP BY payment_date ORDER BY payment_date", [$from, $to]);
    $chart = 'total'; break;
  case 'consumption':
    $title = 'Water Consumption Summary (m³)';
    $cols = [['k' => 'p', 'l' => 'Billing Period', 't' => $T], ['k' => 'n', 'l' => 'Readings', 't' => $I, 'sum' => 1], ['k' => 'total', 'l' => 'Total m³', 't' => $N, 'sum' => 1], ['k' => 'avg', 'l' => 'Avg m³ / Meter', 't' => $N], ['k' => 'high', 'l' => 'High-Usage Flags', 't' => $I, 'sum' => 1]];
    $rows = q_all("SELECT billing_period p, COUNT(*) n, SUM(consumption) total, AVG(consumption) avg, SUM(is_high) high FROM meter_readings WHERE billing_period BETWEEN ? AND ? GROUP BY billing_period ORDER BY billing_period", [$pf, $pt]);
    $chart = 'total'; break;
  case 'billing_summary':
    $title = 'Billing & Collection Summary';
    $cols = [['k' => 'p', 'l' => 'Period', 't' => $T], ['k' => 'n', 'l' => 'Bills', 't' => $I, 'sum' => 1], ['k' => 'billed', 'l' => 'Billed (current charges)', 't' => $M, 'sum' => 1], ['k' => 'collected', 'l' => 'Collected', 't' => $M, 'sum' => 1], ['k' => 'outstanding', 'l' => 'Outstanding', 't' => $M, 'sum' => 1]];
    $rows = q_all("SELECT billing_period p, COUNT(*) n, SUM(water_charge + penalty - adjustment) billed, SUM(amount_paid) collected, SUM(balance) outstanding FROM bills WHERE billing_period BETWEEN ? AND ? GROUP BY billing_period ORDER BY billing_period", [$pf, $pt]);
    $chart = 'billed'; break;
  case 'delinquent':
    $title = 'Overdue Accounts (as of today)';
    $cols = [['k' => 'account_no', 'l' => 'Account', 't' => $T], ['k' => 'full_name', 'l' => 'Consumer', 't' => $T], ['k' => 'contact_no', 'l' => 'Contact', 't' => $T], ['k' => 'bills', 'l' => 'Open Bills', 't' => $I, 'sum' => 1], ['k' => 'balance', 'l' => 'Balance', 't' => $M, 'sum' => 1], ['k' => 'oldest', 'l' => 'Oldest Due', 't' => $T], ['k' => 'days', 'l' => 'Days Overdue', 't' => $I]];
    $rows = q_all("SELECT c.account_no, c.full_name, c.contact_no, COUNT(*) bills, SUM(b.balance) balance, MIN(b.due_date) oldest, DATEDIFF(CURDATE(), MIN(b.due_date)) days FROM bills b JOIN consumers c ON c.id=b.consumer_id WHERE b.status IN ('unpaid','partial') AND b.due_date < CURDATE() GROUP BY c.id ORDER BY balance DESC");
    $chart = null; break;
  case 'high_usage':
    $title = 'Unusually High Consumption';
    $cols = [['k' => 'billing_period', 'l' => 'Period', 't' => $T], ['k' => 'account_no', 'l' => 'Account', 't' => $T], ['k' => 'full_name', 'l' => 'Consumer', 't' => $T], ['k' => 'meter_no', 'l' => 'Meter', 't' => $T], ['k' => 'consumption', 'l' => 'm³', 't' => $N, 'sum' => 1]];
    $rows = q_all("SELECT r.billing_period, c.account_no, c.full_name, m.meter_no, r.consumption FROM meter_readings r JOIN meters m ON m.id=r.meter_id JOIN consumers c ON c.id=r.consumer_id WHERE r.is_high=1 AND r.billing_period BETWEEN ? AND ? ORDER BY r.billing_period DESC, r.consumption DESC", [$pf, $pt]);
    $chart = null; break;
  default: fail('Choose a report type.');
}
$out = ['title' => $title, 'cols' => $cols, 'rows' => $rows, 'from' => $from, 'to' => $to, 'chart' => null];
if ($chart) $out['chart'] = ['labels' => array_column($rows, $cols[0]['k']), 'data' => array_map('floatval', array_column($rows, $chart)), 'label' => array_values(array_filter($cols, fn($c) => $c['k'] === $chart))[0]['l']];
ok($out);
