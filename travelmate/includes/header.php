<?php
require_once __DIR__ . '/bootstrap.php'; require_once __DIR__ . '/ui.php';
$u = me(); $pageTitle = $title ?? SITE_NAME;
$unread = $u ? (int)q('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']])->fetchColumn() : 0;
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> · <?= SITE_NAME ?></title>
<meta name="base" content="<?= BASE_URL ?>"><meta name="csrf" content="<?= csrf() ?>">
<script>try { if (localStorage.getItem('tm_theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (_) { }</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<?php if (!empty($needMap)): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
<link rel="stylesheet" href="<?= url('assets/style.css?v=category-links-v7') ?>"></head><body>
<nav class="navbar navbar-expand-xl navbar-dark tm-nav sticky-top"><div class="container">
 <a class="navbar-brand fw-bold" href="<?= url() ?>"><i class="fa-solid fa-ship me-1"></i><?= SITE_NAME ?></a>
 <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
 <div class="collapse navbar-collapse" id="nv">
  <ul class="navbar-nav me-auto">
   <?php foreach (['destinations', 'hotels', 'restaurants', 'attractions', 'guides', 'transport', 'packages'] as $k): ?>
    <li class="nav-item"><a class="nav-link" href="<?= url("list.php?type=$k") ?>"><?= e(ents()[$k]['label']) ?></a></li>
   <?php endforeach; ?>
   <li class="nav-item dropdown"><a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">Tools</a><ul class="dropdown-menu">
    <li><a class="dropdown-item" href="<?= url('ai.php') ?>"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Marlin AI</a></li>
    <li><a class="dropdown-item" href="<?= url('planner.php') ?>">Smart Trip Planner</a></li>
    <li><a class="dropdown-item" href="<?= url('budget.php') ?>">Budget Calculator</a></li>
    <li><a class="dropdown-item" href="<?= url('map.php') ?>">Interactive Map</a></li>
    <li><a class="dropdown-item" href="<?= url('emergency.php') ?>">Emergency Info</a></li></ul></li>
  </ul>
  <form class="d-flex me-2" action="<?= url('search.php') ?>"><input class="form-control form-control-sm" name="q" placeholder="Search everything…" required><button class="btn btn-sm btn-light ms-1"><i class="fa-solid fa-magnifying-glass"></i></button></form>
  <button id="theme-toggle" class="btn btn-sm btn-outline-light theme-toggle ms-lg-2 mt-2 mt-lg-0" type="button" aria-label="Switch to dark mode" aria-pressed="false"><i class="fa-solid fa-moon" aria-hidden="true"></i><span class="theme-toggle-label ms-1">Dark</span></button>
  <ul class="navbar-nav">
  <?php if ($u): ?>
   <li class="nav-item dropdown"><a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"><i class="fa-solid fa-user"></i> <?= e(explode(' ', $u['name'])[0]) ?><?= $unread ? ' <span class="badge text-bg-warning">' . $unread . '</span>' : '' ?></a>
    <ul class="dropdown-menu dropdown-menu-end">
     <?php if ($u['role'] === 'admin'): ?><li><a class="dropdown-item" href="<?= url('admin/index.php') ?>">Admin panel</a></li><?php endif; ?>
     <?php if ($u['role'] === 'guide'): ?><li><a class="dropdown-item" href="<?= url('guide/dashboard.php') ?>">Guide dashboard</a></li><?php endif; ?>
     <li><a class="dropdown-item" href="<?= url('dashboard.php') ?>">My dashboard</a></li>
     <li><a class="dropdown-item" href="<?= url('bookings.php') ?>">My bookings</a></li>
     <li><a class="dropdown-item" href="<?= url('payment.php') ?>">Payment history</a></li>
     <li><a class="dropdown-item" href="<?= url('profile.php') ?>">Profile</a></li>
     <li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="<?= url('logout.php') ?>">Log out</a></li></ul></li>
  <?php else: ?>
   <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>">Log in</a></li>
   <li class="nav-item"><a class="btn btn-warning btn-sm mt-1" href="<?= url('register.php') ?>">Register</a></li>
  <?php endif; ?></ul>
 </div></div></nav>
<main class="<?= !empty($isHomePage) ? 'home-main' : 'container py-4' ?>">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?><div class="alert alert-<?= e($t) ?> alert-dismissible fade show"><?= e($m) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endforeach; unset($_SESSION['flash']); ?>
