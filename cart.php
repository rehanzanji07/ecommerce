<?php
$pageTitle = 'Shopping Cart - MarketHub';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'add';
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    if ($action === 'add') {
        $pStmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1');
        $pStmt->execute([$productId]);
        $stock = (int)$pStmt->fetchColumn();
        if ($stock > 0) {
            $qty = min($qty, $stock);
            $stmt = $pdo->prepare(
                'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ?)'
            );
            $stmt->execute([$user['id'], $productId, $qty, $stock]);
        }
    } elseif ($action === 'update') {
        $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$qty, $user['id'], $productId]);
    } elseif ($action === 'remove') {
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$user['id'], $productId]);
    }

    if (!empty($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'cart_count' => cart_count($pdo)]);
        exit;
    }
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT ci.product_id, ci.quantity, p.title, p.price, p.stock, u.shop_name
     FROM cart_items ci
     JOIN products p ON p.id = ci.product_id
     JOIN users u ON u.id = p.seller_id
     WHERE ci.user_id = ?'
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$subtotal = 0;
foreach ($items as $it) {
    $subtotal += (float)$it['price'] * (int)$it['quantity'];
}

require_once __DIR__ . '/includes/header.php';
?>
<h1>Shopping Cart</h1>
<?php if (!$items): ?>
  <p class="muted">Your cart is empty. <a href="<?= BASE_URL ?>/index.php">Continue shopping</a>.</p>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Seller</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['title']) ?></td>
          <td><?= e($it['shop_name'] ?? 'Seller') ?></td>
          <td>₹<?= number_format((float)$it['price'], 2) ?></td>
          <td>
            <form method="post" style="display:flex;gap:6px;">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>">
              <input type="number" name="quantity" min="1" max="<?= (int)$it['stock'] ?>" value="<?= (int)$it['quantity'] ?>" style="width:72px;">
              <button class="btn btn-sm btn-outline">Save</button>
            </form>
          </td>
          <td>₹<?= number_format((float)$it['price'] * (int)$it['quantity'], 2) ?></td>
          <td>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>">
              <button class="btn btn-sm btn-danger">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card" style="margin-top:18px;max-width:360px;margin-left:auto;">
    <div>Subtotal: <strong>₹<?= number_format($subtotal, 2) ?></strong></div>
    <a class="btn" href="<?= BASE_URL ?>/checkout.php">Proceed to Checkout</a>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
