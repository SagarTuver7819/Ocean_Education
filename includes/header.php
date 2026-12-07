<?php
/** Expects $pageTitle and $active to be set by the page. */
$pageTitle = $pageTitle ?? 'Dashboard';
$active = $active ?? '';
$co = company();
$menu = [
    'Main' => [
        ['dashboard', 'index.php', 'bi-grid-1x2', 'Dashboard'],
    ],
    'Masters' => [
        ['standards', 'standards.php', 'bi-diagram-3', 'Standards'],
        ['fee_heads', 'fee_heads.php', 'bi-tags', 'Fee Heads'],
        ['fee_structure', 'fee_structure.php', 'bi-cash-stack', 'Standard Fees'],
    ],
    'Students' => [
        ['students', 'students.php', 'bi-people', 'All Students'],
        ['student_add', 'student_form.php', 'bi-person-plus', 'Add Student'],
    ],
    'Fees' => [
        ['fee_collect', 'fee_collect.php', 'bi-wallet2', 'Collect Fees'],
        ['payments', 'payments.php', 'bi-receipt', 'Collection Report'],
        ['dues', 'dues.php', 'bi-hourglass-split', 'Pending Dues'],
    ],
    'Company' => [
        ['settings', 'settings.php', 'bi-building', 'Company Profile'],
        ['letterhead', 'letterhead.php', 'bi-file-earmark-richtext', 'Letterhead'],
        ['profile', 'profile.php', 'bi-shield-lock', 'Change Password'],
    ],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e($co['name']) ?></title>
<link rel="icon" href="<?= e(logo_url()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/utilities.css">
</head>
<body>
<script>if(localStorage.getItem("sb")==="1"&&innerWidth>860)document.body.classList.add("sb-collapsed");</script>
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="index.php">
      <img src="<?= e(logo_url()) ?>" alt="logo">
      <div><strong><?= e($co['name']) ?></strong><small>Education ERP</small></div>
    </a>
    <nav>
      <?php foreach ($menu as $group => $items): ?>
        <div class="nav-group"><?= e($group) ?></div>
        <?php foreach ($items as [$key, $href, $icon, $label]): ?>
          <a href="<?= $href ?>" class="nav-link <?= $active === $key ? 'active' : '' ?>" title="<?= $label ?>"><i class="bi <?= $icon ?>"></i><span><?= $label ?></span></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <button class="sb-close" onclick="document.body.classList.remove('nav-open')" aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
    <div class="sidebar-foot">Designed &amp; Developed by<br><strong>Ocean Infotech</strong></div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-toggle" id="sbToggle" title="Toggle sidebar" aria-label="Toggle sidebar"><i class="bi bi-text-indent-right"></i></button>
      <div class="topbar-title">
        <h1><?= e($pageTitle) ?></h1>
        <span class="crumb"><?= e($co['name']) ?> · AY <?= e($co['academic_year'] ?? '') ?></span>
      </div>
      <div class="topbar-right">
        <a href="fee_collect.php" class="btn btn-primary btn-sm hide-sm"><i class="bi bi-lightning-charge"></i> Quick Collect</a>
        <div class="user-chip">
          <span class="avatar"><?= e(strtoupper(substr($_SESSION['uname'] ?? 'A', 0, 1))) ?></span>
          <div class="hide-sm"><strong><?= e($_SESSION['uname'] ?? '') ?></strong><small>Administrator</small></div>
          <a href="logout.php" class="icon-btn" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </div>
    </header>
    <main class="content">
      <?= flashes() ?>
