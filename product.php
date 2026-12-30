<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, u.shop_name, u.name AS seller_name
     FROM products p
     JOIN users u ON u.id = p.seller_id
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}
$pageTitle = $product['title'] . ' - MarketHub';
require_once __DIR__ . '/includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <?php if ($product['image_path']): ?>
      <img class="card-img" style="height:340px;" src="<?= BASE_URL . '/' . e($product['image_path']) ?>" alt="<?= e($product['title']) ?>">
    <?php else: ?>
      <div class="card-img-placeholder" style="height:340px;">No Image</div>
    <?php endif; ?>
  </div>
  <div class="card">
    <span class="badge"><?= e($product['category_name'] ?? 'General') ?></span>
    <h1 style="margin:0;"><?= e($product['title']) ?></h1>
    <div class="muted">Vendor: <?= e($product['shop_name'] ?: $product['seller_name']) ?></div>
    <div class="price" style="font-size:1.6rem;">₹<?= number_format((float)$product['price'], 2) ?></div>
    <p><?= nl2br(e($product['description'])) ?></p>
    <div class="muted">In stock: <?= (int)$product['stock'] ?></div>
    <form method="post" action="<?= BASE_URL ?>/cart.php" data-ajax-cart="1">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <div class="field"><label>Quantity</label><input type="number" name="quantity" min="1" max="<?= max(1, (int)$product['stock']) ?>" value="1"></div>
      <button class="btn" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>Add to Cart</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
