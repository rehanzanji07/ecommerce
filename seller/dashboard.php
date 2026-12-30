<?php
$pageTitle = 'Seller Dashboard - MarketHub';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
$seller = require_role(['seller']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete_product') {
        $pdo->prepare('DELETE FROM products WHERE id = ? AND seller_id = ?')
            ->execute([(int)$_POST['product_id'], $seller['id']]);
    } elseif ($action === 'update_item_status') {
        $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        $status = in_array($_POST['item_status'] ?? '', $allowed, true) ? $_POST['item_status'] : 'pending';
        $pdo->prepare('UPDATE order_items SET item_status = ? WHERE id = ? AND seller_id = ?')
            ->execute([$status, (int)$_POST['item_id'], $seller['id']]);
    }
    header('Location: ' . BASE_URL . '/seller/dashboard.php');
    exit;
}

$pStmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.seller_id = ? ORDER BY p.created_at DESC');
$pStmt->execute([$seller['id']]);
$products = $pStmt->fetchAll();

$oStmt = $pdo->prepare(
    'SELECT oi.id, oi.order_id, oi.quantity, oi.unit_price, oi.item_status, p.title, o.shipping_address
     FROM order_items oi JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id
     WHERE oi.seller_id = ? ORDER BY oi.id DESC'
);
$oStmt->execute([$seller['id']]);
$orderItems = $oStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <h1>Seller Dashboard — <?= e($seller['shop_name'] ?: $seller['name']) ?></h1>
  <a class="btn" href="<?= BASE_URL ?>/seller/product_form.php">+ Add Product</a>
</div>

<h2>My Products</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Title</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td><?= e($p['title']) ?></td>
        <td><?= e($p['category_name'] ?? 'General') ?></td>
        <td>₹<?= number_format((float)$p['price'], 2) ?></td>
        <td><?= (int)$p['stock'] ?></td>
        <td><span class="badge"><?= (int)$p['is_active'] ? 'Active' : 'Hidden' ?></span></td>
        <td style="display:flex;gap:6px;">
          <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/seller/product_form.php?id=<?= (int)$p['id'] ?>">Edit</a>
          <form method="post" onsubmit="return confirm('Delete product?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_product">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <button class="btn btn-sm btn-danger">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2 style="margin-top:28px;">Incoming Orders</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Order</th><th>Product</th><th>Qty</th><th>Shipping</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($orderItems as $oi): ?>
      <tr>
        <td>#<?= (int)$oi['order_id'] ?></td>
        <td><?= e($oi['title']) ?></td>
        <td><?= (int)$oi['quantity'] ?></td>
        <td><?= e($oi['shipping_address']) ?></td>
        <td>
          <form method="post" style="display:flex;gap:6px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_item_status">
            <input type="hidden" name="item_id" value="<?= (int)$oi['id'] ?>">
            <select name="item_status" style="width:auto;">
              <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $oi['item_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm">Update</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
