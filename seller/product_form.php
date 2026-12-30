<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
$seller = require_role(['seller']);

$id = (int)($_GET['id'] ?? 0);
$product = ['title' => '', 'description' => '', 'price' => '', 'stock' => '10', 'category_id' => '', 'image_path' => null, 'is_active' => 1];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND seller_id = ?');
    $stmt->execute([$id, $seller['id']]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Product not found.');
    }
    $product = $found;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = max(0, (int)($_POST['stock'] ?? 0));
    $catId = (int)($_POST['category_id'] ?? 0) ?: null;
    $active = isset($_POST['is_active']) ? 1 : 0;
    $imgPath = $product['image_path'];

    if ($title === '' || $price <= 0) {
        $error = 'Title and a positive price are required.';
    }

    if (!$error && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowed, true) || $_FILES['image']['size'] > 2 * 1024 * 1024) {
            $error = 'Upload JPG, PNG, or WEBP under 2MB.';
        } else {
            $dir = __DIR__ . '/../uploads/products';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $filename = uniqid('prod_', true) . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $dir . '/' . $filename);
            $imgPath = 'uploads/products/' . $filename;
        }
    }

    if (!$error) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE products SET category_id=?, title=?, description=?, price=?, stock=?, image_path=?, is_active=? WHERE id=? AND seller_id=?');
            $stmt->execute([$catId, $title, $desc, $price, $stock, $imgPath, $active, $id, $seller['id']]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (seller_id, category_id, title, description, price, stock, image_path, is_active) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->execute([$seller['id'], $catId, $title, $desc, $price, $stock, $imgPath, $active]);
        }
        header('Location: ' . BASE_URL . '/seller/dashboard.php');
        exit;
    }
}

$pageTitle = ($id ? 'Edit' : 'Add') . ' Product - Seller';
require_once __DIR__ . '/../includes/header.php';
?>
<h1><?= $id ? 'Edit Product' : 'Add Product' ?></h1>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card" style="max-width:600px;">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="field"><label>Title</label><input type="text" name="title" required value="<?= e($product['title']) ?>"></div>
  <div class="field">
    <label>Category</label>
    <select name="category_id">
      <option value="">Uncategorized</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field"><label>Description</label><textarea name="description" rows="4" required><?= e($product['description']) ?></textarea></div>
  <div class="grid-2">
    <div class="field"><label>Price (₹)</label><input type="number" step="0.01" min="0.01" name="price" required value="<?= e((string)$product['price']) ?>"></div>
    <div class="field"><label>Stock</label><input type="number" min="0" name="stock" required value="<?= e((string)$product['stock']) ?>"></div>
  </div>
  <div class="field"><label>Product Image</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></div>
  <div class="field"><label><input type="checkbox" name="is_active" value="1" <?= (int)$product['is_active'] === 1 ? 'checked' : '' ?> style="width:auto;"> Active in storefront</label></div>
  <button class="btn" type="submit">Save Product</button>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
