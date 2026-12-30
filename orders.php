<?php
$pageTitle = 'Order History - MarketHub';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$user = require_login();
$stmt = $pdo->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$itemStmt = $pdo->prepare(
    'SELECT oi.*, p.title, u.shop_name FROM order_items oi
     JOIN products p ON p.id = oi.product_id
     JOIN users u ON u.id = oi.seller_id
     WHERE oi.order_id = ?'
);

require_once __DIR__ . '/includes/header.php';
?>
<h1>Order History</h1>
<?php if (!empty($_GET['placed'])): ?>
  <div class="alert alert-success">Order placed successfully!</div>
<?php endif; ?>
<?php foreach ($orders as $o): ?>
  <?php $itemStmt->execute([$o['id']]); $lines = $itemStmt->fetchAll(); ?>
  <div class="card" style="margin-bottom:16px;">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
      <strong>Order #<?= (int)$o['id'] ?></strong>
      <span class="badge"><?= e($o['status']) ?></span>
      <strong>₹<?= number_format((float)$o['total_amount'], 2) ?></strong>
    </div>
    <div class="muted"><?= e($o['created_at']) ?> &bull; <?= e($o['payment_method']) ?></div>
    <div class="muted">Ship to: <?= e($o['shipping_address']) ?></div>
    <ul>
      <?php foreach ($lines as $l): ?>
        <li><?= e($l['title']) ?> (<?= e($l['shop_name'] ?? 'Seller') ?>) &times; <?= (int)$l['quantity'] ?> — <span class="badge"><?= e($l['item_status']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
