<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
$user = current_user();
$cartCount = cart_count($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'MultiVendor Market') ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav-row">
    <a class="brand" href="<?= BASE_URL ?>/index.php">MarketHub</a>
    <button class="nav-toggle" type="button" aria-label="Toggle navigation" onclick="toggleNav()">&#9776;</button>
    <nav class="nav-links" id="navLinks">
      <a href="<?= BASE_URL ?>/index.php">Shop</a>
      <?php if ($user): ?>
        <a href="<?= BASE_URL ?>/cart.php">Cart (<span id="cartCount"><?= $cartCount ?></span>)</a>
        <a href="<?= BASE_URL ?>/orders.php">My Orders</a>
        <?php if ($user['role'] === 'seller'): ?>
          <a href="<?= BASE_URL ?>/seller/dashboard.php">Seller Dashboard</a>
        <?php endif; ?>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= BASE_URL ?>/admin/dashboard.php">Admin Dashboard</a>
        <?php endif; ?>
        <span class="nav-user">Hi, <?= e($user['name']) ?></span>
        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php">Login</a>
        <a class="btn btn-sm" href="<?= BASE_URL ?>/register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container page-main">
