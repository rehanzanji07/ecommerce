<?php
$pageTitle = 'Register - MarketHub';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = ($_POST['role'] ?? 'customer') === 'seller' ? 'seller' : 'customer';
    $shopName = trim($_POST['shop_name'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $errors[] = 'Provide a valid name, email, and password (8+ chars).';
    }
    if ($role === 'seller' && $shopName === '') {
        $errors[] = 'Shop name is required for seller accounts.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $approved = $role === 'seller' ? 0 : 1;
            $ins = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, shop_name, is_approved) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$name, $email, $hash, $role, $role === 'seller' ? $shopName : null, $approved]);
            header('Location: ' . BASE_URL . '/login.php?registered=1');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h1>Create Account</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="card" style="max-width:480px;">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="field"><label>Full Name</label><input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></div>
  <div class="field"><label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
  <div class="field"><label>Password (min 8 chars)</label><input type="password" name="password" required minlength="8"></div>
  <div class="field">
    <label>Account Type</label>
    <select name="role" id="roleSelect" onchange="toggleShopField()">
      <option value="customer">Customer</option>
      <option value="seller">Seller (Vendor)</option>
    </select>
  </div>
  <div class="field" id="shopField" style="display:none;">
    <label>Shop Name</label><input type="text" name="shop_name" value="<?= e($_POST['shop_name'] ?? '') ?>">
  </div>
  <button class="btn" type="submit">Register</button>
</form>
<script>
function toggleShopField() {
  const role = document.getElementById('roleSelect').value;
  document.getElementById('shopField').style.display = role === 'seller' ? 'block' : 'none';
}
toggleShopField();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
