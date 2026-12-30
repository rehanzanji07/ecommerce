<?php
$pageTitle = 'Login - MarketHub';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, shop_name, is_approved FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid email or password.';
    } elseif ((int)$user['is_approved'] !== 1) {
        $error = 'Your account is pending admin approval or suspended.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int)$user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'role'      => $user['role'],
            'shop_name' => $user['shop_name'],
        ];
        $dest = match ($user['role']) {
            'admin'  => '/admin/dashboard.php',
            'seller' => '/seller/dashboard.php',
            default  => '/index.php',
        };
        header('Location: ' . BASE_URL . $dest);
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h1>Login</h1>
<?php if (!empty($_GET['registered'])): ?>
  <div class="alert alert-success">Account created. Sellers may need admin approval before logging in.</div>
<?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card" style="max-width:420px;">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="field"><label>Email</label><input type="email" name="email" required></div>
  <div class="field"><label>Password</label><input type="password" name="password" required></div>
  <button class="btn" type="submit">Sign In</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
