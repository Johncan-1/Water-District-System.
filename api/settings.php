<?php
require_once __DIR__ . '/../includes/functions.php';
$action = api_boot(['admin']);
$pdo = db();
ensure_portal_schema();

if ($action === 'get_all') {
    ok([
      'rates' => q_all('SELECT * FROM water_rates ORDER BY connection_type, tier_from'),
      'mins' => q_all('SELECT * FROM minimum_charges ORDER BY connection_type'),
      'settings' => $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR),
      'logo_url' => logo_url(),
      'users' => q_all('SELECT u.id, u.username, u.full_name, u.role, u.status, u.last_login, c.account_no FROM users u LEFT JOIN consumers c ON c.id=u.consumer_id ORDER BY u.id'),
      'announcements' => q_all('SELECT * FROM announcements ORDER BY id DESC LIMIT 30'),
    ]);
}
if ($action === 'save_rate') {
    $id = (int)($_POST['id'] ?? 0); $type = $_POST['connection_type'] ?? '';
    $from = post_num('tier_from'); $to = ($_POST['tier_to'] ?? '') === '' ? null : post_num('tier_to'); $rate = post_num('rate_per_m3');
    if (!in_array($type, CONN_TYPES, true)) fail('Select a connection type.');
    if ($from < 0 || $rate <= 0) fail('Tier start must be 0 or more and the rate must be greater than zero.');
    if ($to !== null && $to <= $from) fail('Tier end must be greater than the tier start (leave blank for "and above").');
    foreach (q_all('SELECT tier_from, tier_to FROM water_rates WHERE connection_type=? AND id<>?', [$type, $id]) as $o) {
        $oTo = $o['tier_to'] === null ? INF : (float)$o['tier_to']; $nTo = $to === null ? INF : $to;
        if ($from < $oTo && (float)$o['tier_from'] < $nTo) fail('This tier overlaps an existing tier for ' . $type . '.');
    }
    if ($id) $pdo->prepare('UPDATE water_rates SET connection_type=?, tier_from=?, tier_to=?, rate_per_m3=? WHERE id=?')->execute([$type, $from, $to, $rate, $id]);
    else $pdo->prepare('INSERT INTO water_rates (connection_type, tier_from, tier_to, rate_per_m3) VALUES (?,?,?,?)')->execute([$type, $from, $to, $rate]);
    log_activity('save_rate', 'settings', "$type $from-" . ($to ?? '∞') . " @ $rate");
    ok(['message' => 'Rate tier saved. It applies to bills generated from now on.']);
}
if ($action === 'delete_rate') {
    $pdo->prepare('DELETE FROM water_rates WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
    log_activity('delete_rate', 'settings', 'id ' . (int)$_POST['id']);
    ok(['message' => 'Rate tier deleted.']);
}
if ($action === 'save_min') {
    $type = $_POST['connection_type'] ?? ''; $v = post_num('min_charge');
    if (!in_array($type, CONN_TYPES, true) || $v < 0) fail('Invalid minimum charge.');
    $pdo->prepare('REPLACE INTO minimum_charges (connection_type, min_charge) VALUES (?,?)')->execute([$type, $v]);
    log_activity('save_min_charge', 'settings', "$type = $v");
    ok(['message' => 'Minimum charge saved.']);
}
if ($action === 'save_profile') {
    $err = save_district_profile();
    if ($err) fail($err);
    ok(['message' => 'District profile saved.']);
}
if ($action === 'save_settings') {
    $allowed = ['district_name' => 120, 'district_address' => 200, 'district_contact' => 120, 'penalty_percent' => 6, 'penalty_grace_days' => 4, 'due_days' => 4, 'high_usage_percent' => 6, 'high_usage_min_m3' => 8, 'payment_instructions' => 600];
    $numeric = ['penalty_percent', 'penalty_grace_days', 'due_days', 'high_usage_percent', 'high_usage_min_m3'];
    foreach ($allowed as $k => $max) {
        if (!isset($_POST[$k])) continue;
        $v = post_str($k, $max);
        if (in_array($k, $numeric, true) && (!is_numeric($v) || (float)$v < 0)) fail("Invalid value for $k.");
        if ($v === '' && !in_array($k, $numeric, true) && $k !== 'payment_instructions') fail('District details cannot be empty.');
        $pdo->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?,?)')->execute([$k, $v]);
    }
    log_activity('save_settings', 'settings', 'General/billing settings updated');
    ok(['message' => 'Settings saved.']);
}
if ($action === 'user_save') {
    $id = (int)($_POST['id'] ?? 0); $un = post_str('username', 50); $fn = post_str('full_name', 120); $role = $_POST['role'] ?? ''; $st = $_POST['status'] ?? 'active'; $pw = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $un)) fail('Username: 3-50 letters, numbers, dot or underscore.');
    if ($fn === '') fail('Full name is required.');
    $okRoles = $id && q_val('SELECT role FROM users WHERE id=?', [$id]) === 'consumer' ? ['consumer'] : ['admin', 'cashier', 'meter_reader'];
    if (!in_array($role, $okRoles, true)) fail('Select a role.');
    if (!in_array($st, ['active', 'inactive'], true)) $st = 'active';
    if (q_val('SELECT id FROM users WHERE username=? AND id<>?', [$un, $id])) fail('Username already taken.');
    if (!$id && strlen($pw) < 8) fail('Password must be at least 8 characters.');
    if ($id && $pw !== '' && strlen($pw) < 8) fail('Password must be at least 8 characters.');
    if ($id === (int)user()['id'] && ($st !== 'active' || $role !== 'admin')) fail('You cannot deactivate or demote your own account.');
    if ($id) {
        $pdo->prepare('UPDATE users SET username=?, full_name=?, role=?, status=? WHERE id=?')->execute([$un, $fn, $role, $st, $id]);
        if ($pw !== '') $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    } else $pdo->prepare('INSERT INTO users (username, password, full_name, role, status) VALUES (?,?,?,?,?)')->execute([$un, password_hash($pw, PASSWORD_DEFAULT), $fn, $role, $st]);
    log_activity($id ? 'update_user' : 'create_user', 'settings', "$un ($role)");
    ok(['message' => 'User saved.']);
}
if ($action === 'announcement_save') {
    $t = post_str('title', 150); $b = post_str('body', 1000);
    if ($t === '' || $b === '') fail('Title and message are required.');
    $pdo->prepare('INSERT INTO announcements (title, body, created_by) VALUES (?,?,?)')->execute([$t, $b, user()['id']]);
    log_activity('announce', 'settings', $t);
    ok(['message' => 'Announcement posted.']);
}
if ($action === 'announcement_toggle') { $pdo->prepare('UPDATE announcements SET is_active = 1 - is_active WHERE id=?')->execute([(int)$_POST['id']]); ok(['message' => 'Announcement updated.']); }
if ($action === 'announcement_delete') { $pdo->prepare('DELETE FROM announcements WHERE id=?')->execute([(int)$_POST['id']]); ok(['message' => 'Announcement deleted.']); }
if ($action === 'logs') {
    $p = []; $w = '1=1';
    if ($m = post_str('module', 40)) { $w = 'module=?'; $p[] = $m; }
    ok(['rows' => q_all("SELECT * FROM activity_logs WHERE $w ORDER BY id DESC LIMIT 100", $p)]);
}
fail('Unknown action');
