<?php
$pageTitle = 'Admin Dashboard - MarketHub';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            $pdo->prepare('INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
        }
    } elseif ($action === 'toggle_user') {
        $uid = (int)$_POST['user_id'];
        $approved = (int)$_POST['is_approved'] === 1 ? 1 : 0;
        $pdo->prepare('UPDATE users SET is_approved = ? WHERE id = ? AND role != "admin"')->execute([$approved, $uid]);
    } elseif ($action === 'order_status') {
        $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        $status = in_array($_POST['status'] ?? '', $allowed, true) ? $_POST['status'] : 'pending';
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, (int)$_POST['order_id']]);
    }
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$stats = [
    'users'    => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders'   => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'revenue'  => (float)$pdo->query('SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != "cancelled"')->fetchColumn(),
];

$users = $pdo->query('SELECT id, name, email, role, shop_name, is_approved FROM users ORDER BY id DESC')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$orders = $pdo->query('SELECT o.*, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.customer_id ORDER BY o.id DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1>Admin Dashboard</h1>

<div class="stats">
  <div class="stat-box"><div class="muted">Users</div><div class="stat-value"><?= $stats['users'] ?></div></div>
  <div class="stat-box"><div class="muted">Products</div><div class="stat-value"><?= $stats['products'] ?></div></div>
  <div class="stat-box"><div class="muted">Orders</div><div class="stat-value"><?= $stats['orders'] ?></div></div>
  <div class="stat-box"><div class="muted">Revenue</div><div class="stat-value">₹<?= number_format($stats['revenue'], 2) ?></div></div>
</div>

<h2>Categories</h2>
<form method="post" style="display:flex;gap:10px;max-width:420px;margin-bottom:14px;">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="add_category">
  <input type="text" name="name" placeholder="New category name" required>
  <button class="btn">Add</button>
</form>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;">
  <?php foreach ($categories as $c): ?><span class="badge"><?= e($c['name']) ?></span><?php endforeach; ?>
</div>

<h2>Users &amp; Sellers</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Shop</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= e($u['name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><span class="badge"><?= e($u['role']) ?></span></td>
        <td><?= e($u['shop_name'] ?? '-') ?></td>
        <td><?= (int)$u['is_approved'] ? 'Approved' : 'Pending/Blocked' ?></td>
        <td>
          <?php if ($u['role'] !== 'admin'): ?>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="toggle_user">
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
              <input type="hidden" name="is_approved" value="<?= (int)$u['is_approved'] ? 0 : 1 ?>">
              <button class="btn btn-sm btn-outline"><?= (int)$u['is_approved'] ? 'Suspend' : 'Approve' ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2 style="margin-top:28px;">Orders</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>ID</th><th>Customer</th><th>Total</th><th>Status</th><th>Update</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td>#<?= (int)$o['id'] ?></td>
        <td><?= e($o['customer_name']) ?></td>
        <td>₹<?= number_format((float)$o['total_amount'], 2) ?></td>
        <td><span class="badge"><?= e($o['status']) ?></span></td>
        <td>
          <form method="post" style="display:flex;gap:6px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="order_status">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <select name="status" style="width:auto;">
              <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm">Save</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
