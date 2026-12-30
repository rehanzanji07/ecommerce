<?php
$pageTitle = 'Checkout - MarketHub';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$user = require_login();

$stmt = $pdo->prepare(
    'SELECT ci.product_id, ci.quantity, p.price, p.stock, p.seller_id, p.title
     FROM cart_items ci JOIN products p ON p.id = ci.product_id WHERE ci.user_id = ?'
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

if (!$items) {
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $address = trim($_POST['shipping_address'] ?? '');
    $payment = in_array($_POST['payment_method'] ?? '', ['COD', 'Card', 'UPI'], true) ? $_POST['payment_method'] : 'COD';

    if ($address === '') {
        $error = 'Shipping address is required.';
    } else {
        try {
            $pdo->beginTransaction();
            $total = 0;
            foreach ($items as $it) {
                if ((int)$it['stock'] < (int)$it['quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . $it['title']);
                }
                $total += (float)$it['price'] * (int)$it['quantity'];
            }

            $insOrder = $pdo->prepare('INSERT INTO orders (customer_id, total_amount, shipping_address, payment_method) VALUES (?, ?, ?, ?)');
            $insOrder->execute([$user['id'], $total, $address, $payment]);
            $orderId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, seller_id, quantity, unit_price) VALUES (?, ?, ?, ?, ?)');
            $decStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

            foreach ($items as $it) {
                $insItem->execute([$orderId, $it['product_id'], $it['seller_id'], $it['quantity'], $it['price']]);
                $decStock->execute([$it['quantity'], $it['product_id']]);
            }

            $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$user['id']]);
            $pdo->commit();

            header('Location: ' . BASE_URL . '/orders.php?placed=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h1>Checkout</h1>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card" style="max-width:540px;">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="field"><label>Shipping Address</label><textarea name="shipping_address" rows="4" required></textarea></div>
  <div class="field">
    <label>Payment Method</label>
    <select name="payment_method">
      <option value="COD">Cash on Delivery</option>
      <option value="UPI">UPI</option>
      <option value="Card">Card</option>
    </select>
  </div>
  <button class="btn" type="submit">Place Order</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
