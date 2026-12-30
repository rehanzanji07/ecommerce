<?php
$pageTitle = 'Marketplace - MarketHub';
require_once __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$catId = (int)($_GET['category'] ?? 0);

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$sql = 'SELECT p.*, c.name AS category_name, u.shop_name, u.name AS seller_name
        FROM products p
        JOIN users u ON u.id = p.seller_id AND u.is_approved = 1
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (p.title LIKE ? OR p.description LIKE ? OR u.shop_name LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($catId > 0) {
    $sql .= ' AND p.category_id = ?';
    $params[] = $catId;
}
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<h1>Multi-Vendor Marketplace</h1>

<form method="get" class="search-bar">
  <input type="text" name="q" placeholder="Search products or shops..." value="<?= e($q) ?>">
  <select name="category">
    <option value="0">All Categories</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= (int)$cat['id'] ?>" <?= $catId === (int)$cat['id'] ? 'selected' : '' ?>>
        <?= e($cat['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Search</button>
</form>

<div class="grid">
  <?php foreach ($products as $p): ?>
    <article class="card">
      <?php if ($p['image_path']): ?>
        <img class="card-img" src="<?= BASE_URL . '/' . e($p['image_path']) ?>" alt="<?= e($p['title']) ?>">
      <?php else: ?>
        <div class="card-img-placeholder">No Image</div>
      <?php endif; ?>
      <span class="badge"><?= e($p['category_name'] ?? 'General') ?></span>
      <h3 style="margin:0;"><a href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['id'] ?>" style="text-decoration:none;color:inherit;"><?= e($p['title']) ?></a></h3>
      <div class="muted">Sold by <?= e($p['shop_name'] ?: $p['seller_name']) ?></div>
      <div class="price">₹<?= number_format((float)$p['price'], 2) ?></div>
      <form method="post" action="<?= BASE_URL ?>/cart.php" data-ajax-cart="1" style="margin-top:auto;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <button class="btn btn-sm" style="width:100%;" <?= (int)$p['stock'] < 1 ? 'disabled' : '' ?>>
          <?= (int)$p['stock'] > 0 ? 'Add to Cart' : 'Out of Stock' ?>
        </button>
      </form>
    </article>
  <?php endforeach; ?>
  <?php if (!$products): ?>
    <p class="muted">No products match your search.</p>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
