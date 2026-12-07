<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin', 'cashier']);
if ($action !== 'summary') fail('Unknown action');
ensure_complaints_table();
$pend = q_one("SELECT COUNT(*) n, COALESCE(SUM(amount),0) amt FROM payments WHERE status='pending'");
$cmp = (int)q_val("SELECT COUNT(*) FROM complaints WHERE status='new'");
ok([
  'total' => (int)$pend['n'] + $cmp,
  'pending_payments' => ['count' => (int)$pend['n'], 'amount' => (float)$pend['amt'],
    'items' => q_all("SELECT p.id, p.reference_no, p.amount, p.method, c.full_name FROM payments p JOIN consumers c ON c.id=p.consumer_id WHERE p.status='pending' ORDER BY p.id DESC LIMIT 4")],
  'complaints' => ['count' => $cmp,
    'items' => q_all("SELECT id, ticket_no, full_name, category, created_at FROM complaints WHERE status='new' ORDER BY id DESC LIMIT 4")],
]);
