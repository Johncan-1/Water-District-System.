<?php
require_once __DIR__ . '/functions.php';
$u = user(); $logo = logo_url();
$pnav = ['overview' => ['Overview', 'fa-house', 'portal.php'], 'bills' => ['My Bills', 'fa-file-invoice-dollar', 'portal_bills.php'],
  'payments' => ['Pay &amp; Payments', 'fa-wallet', 'portal_payments.php'], 'complaints' => ['Complaints', 'fa-triangle-exclamation', 'portal_complaints.php'],
  'account' => ['My Account', 'fa-user-gear', 'portal_account.php']];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="base" content="<?= e(BASE_URL) ?>">
<title><?= e($pageTitle ?? 'My Account') ?> · <?= e(setting('district_name', 'Water District')) ?></title>
<?php if ($logo): ?><link rel="icon" href="<?= e($logo) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=IBM+Plex+Mono:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="portal" data-role="consumer" data-page="<?= e($portalActive ?? '') ?>">
<header class="ptop">
  <div class="ptop-in">
    <a class="pbrand" href="<?= BASE_URL ?>portal.php"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php else: ?><span class="drop"><i class="fa-solid fa-droplet"></i></span><?php endif; ?><span><b><?= e(setting('district_name', 'Water District')) ?></b><small>Consumer Portal</small></span></a>
    <nav class="pnav" aria-label="Main">
      <?php foreach ($pnav as $k => [$l, $ic, $href]): ?><a href="<?= BASE_URL . $href ?>" class="<?= ($portalActive ?? '') === $k ? 'active' : '' ?>"><i class="fa-solid <?= $ic ?>"></i><span><?= $l ?></span></a><?php endforeach; ?>
    </nav>
    <div class="dropdown ms-auto">
      <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="fa-solid fa-circle-user"></i> <span class="d-none d-sm-inline"><?= e($u['full_name']) ?></span></button>
      <ul class="dropdown-menu dropdown-menu-end"><li><a class="dropdown-item" href="<?= BASE_URL ?>portal_account.php"><i class="fa-solid fa-user-gear me-2"></i>My account</a></li>
        <li><a class="dropdown-item" href="<?= BASE_URL ?>logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Log out</a></li></ul>
    </div>
  </div>
</header>
<main class="pwrap">
