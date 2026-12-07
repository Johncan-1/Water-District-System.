<?php
require_once __DIR__ . '/functions.php';
$u = user();
$isStaff = in_array($u['role'] ?? '', ['admin', 'cashier'], true);
$newCmp = $isStaff ? new_complaints_count() : 0;
$bellInit = $isStaff ? $newCmp + (int)q_val("SELECT COUNT(*) FROM payments WHERE status='pending'") : 0;
$nav = [
  'dashboard' => ['Dashboard', 'fa-gauge-high', 'index.php', ['admin','cashier','meter_reader']],
  'consumers' => ['Consumers', 'fa-users', 'consumers.php', ['admin','cashier']],
  'meters'    => ['Meters & Readings', 'fa-gauge', 'meters.php', ['admin','meter_reader']],
  'complaints'=> ['Complaints', 'fa-triangle-exclamation', 'complaints.php', ['admin','cashier']],
  'billing'   => ['Billing', 'fa-file-invoice-dollar', 'billing.php', ['admin','cashier']],
  'payments'  => ['Payments', 'fa-money-bill-wave', 'payments.php', ['admin','cashier']],
  'reports'   => ['Reports', 'fa-chart-column', 'reports.php', ['admin','cashier']],
  'settings'  => ['Settings', 'fa-sliders', 'settings.php', ['admin']],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="base" content="<?= e(BASE_URL) ?>">
<title><?= e($pageTitle ?? 'Dashboard') ?> · <?= e(setting('district_name', 'Water District')) ?></title>
<?php $logo = logo_url(); if ($logo): ?><link rel="icon" href="<?= e($logo) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body data-role="<?= e($u['role']) ?>" data-page="<?= e($active ?? '') ?>">
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><?php if ($logo): ?><img src="<?= e($logo) ?>" class="brand-logo" alt=""><?php else: ?><span class="drop"><i class="fa-solid fa-droplet"></i></span><?php endif; ?>
      <div><b><?= e(setting('district_name', 'Water District')) ?></b><small>Monitoring &amp; Payments</small></div></div>
    <nav>
      <?php foreach ($nav as $k => [$label, $icon, $href, $roles]): if (!in_array($u['role'], $roles, true)) continue; ?>
        <a href="<?= BASE_URL . $href ?>" class="<?= ($active ?? '') === $k ? 'active' : '' ?>"><i class="fa-solid <?= $icon ?>"></i><span><?= $label ?></span><?php if ($k === 'complaints' && $newCmp): ?><b class="nav-badge"><?= $newCmp ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot"><i class="fa-solid fa-user-shield"></i> <?= e(ucwords(str_replace('_', ' ', $u['role']))) ?></div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="btn btn-light d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="fa-solid fa-bars"></i></button>
      <h1><?= e($pageTitle ?? '') ?></h1>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-muted small d-none d-md-inline"><i class="fa-regular fa-calendar"></i> <?= date('D, M j, Y') ?></span>
        <?php if ($isStaff): ?>
        <div class="dropdown">
          <button class="btn btn-light position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications"><i class="fa-solid fa-bell"></i><span class="bell-dot" id="bellCount" <?= $bellInit ? '' : 'hidden' ?>><?= $bellInit ?></span></button>
          <div class="dropdown-menu dropdown-menu-end p-0 bell-menu" id="bellMenu"><div class="p-3 small text-muted">Loading…</div></div>
        </div>
        <?php endif; ?>
        <div class="dropdown">
          <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="fa-solid fa-circle-user"></i> <?= e($u['full_name']) ?></button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Log out</a></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="content">
