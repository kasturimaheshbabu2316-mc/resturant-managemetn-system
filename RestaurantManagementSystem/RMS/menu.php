<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_role(['admin', 'manager']);

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($action === 'add') {
        $name = strtoupper(trim($_POST['name'] ?? ''));
        $category = ($_POST['category'] ?? 'Food') === 'Drinks' ? 'Drinks' : 'Food';
        $price = round((float)($_POST['unit_price'] ?? 0), 2);
        $stock = max(0, (int)($_POST['stock_qty'] ?? 0));
        $threshold = max(0, (int)($_POST['low_stock_threshold'] ?? 15));

        if ($name === '' || $price <= 0) {
            $error = 'Item name and positive price are required.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO products (slug, name, category, unit_price, stock_qty, low_stock_threshold, is_active, updated_at)
                VALUES (NULL, ?, ?, ?, ?, ?, 1, ?)
            ");
            $stmt->execute([$name, $category, $price, $stock, $threshold, date('d-m-Y H:i:s')]);
            $flash = "Added menu item: $name.";
        }
    } elseif ($action === 'update') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $name = strtoupper(trim($_POST['name'] ?? ''));
        $category = ($_POST['category'] ?? 'Food') === 'Drinks' ? 'Drinks' : 'Food';
        $price = round((float)($_POST['unit_price'] ?? 0), 2);
        $stock = max(0, (int)($_POST['stock_qty'] ?? 0));
        $threshold = max(0, (int)($_POST['low_stock_threshold'] ?? 15));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($pid <= 0 || $name === '' || $price <= 0) {
            $error = 'Valid product ID, name, and positive price are required.';
        } else {
            $stmt = $pdo->prepare("
                UPDATE products
                SET name = ?, category = ?, unit_price = ?, stock_qty = ?, low_stock_threshold = ?, is_active = ?, updated_at = ?
                WHERE product_id = ?
            ");
            $stmt->execute([$name, $category, $price, $stock, $threshold, $isActive, date('d-m-Y H:i:s'), $pid]);
            $flash = "Updated $name.";
        }
    }
}

$allProducts = get_products($pdo, false);
$lowStock = array_values(array_filter($allProducts, fn($p) => (int)$p['is_active'] === 1 && (int)$p['stock_qty'] <= (int)$p['low_stock_threshold']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu &amp; Inventory — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'menu'); ?>

    <main class="customers-card">
        <div class="customers-header">
            <h1 style="margin:0; color:#f5b915; letter-spacing:2px;">MENU &amp; INVENTORY</h1>
            <a href="pos.php" class="btn-red" style="padding:8px 20px; font-size:13px;">Back to POS</a>
        </div>

        <?php if (!empty($lowStock)): ?>
            <div class="alert-warn">
                Low Stock Items (<?= count($lowStock) ?>):
                <?= htmlspecialchars(implode(', ', array_map(fn($i) => $i['name'] . ' (' . $i['stock_qty'] . ')', $lowStock))) ?>
            </div>
        <?php endif; ?>

        <?php if ($flash !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="panel-box">
            <h2 class="pos-section-title">Add New Menu Item</h2>
            <form method="post" action="menu.php" class="filter-bar">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="text" name="name" class="pos-input-light" placeholder="Item Name (e.g. PANEER TIKKA)" required>
                <select name="category" class="pos-input-light">
                    <option value="Food">Food</option>
                    <option value="Drinks">Drinks</option>
                </select>
                <input type="number" step="0.01" min="1" name="unit_price" class="pos-input-light" style="width:120px;" placeholder="Price ₹" required>
                <input type="number" min="0" name="stock_qty" class="pos-input-light" style="width:110px;" value="100" placeholder="Stock" required>
                <input type="number" min="0" name="low_stock_threshold" class="pos-input-light" style="width:120px;" value="15" placeholder="Alert At" required>
                <button type="submit" class="btn-primary-amber" style="padding:8px 18px;">Add Item</button>
            </form>
        </section>

        <div style="overflow-x:auto;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>NAME</th>
                        <th>CATEGORY</th>
                        <th>PRICE (₹)</th>
                        <th>STOCK</th>
                        <th>LOW ALERT</th>
                        <th>ACTIVE</th>
                        <th>SAVE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allProducts as $p): ?>
                        <?php $isLow = (int)$p['stock_qty'] <= (int)$p['low_stock_threshold']; ?>
                        <tr>
                            <form method="post" action="menu.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                <td><?= (int)$p['product_id'] ?></td>
                                <td><input type="text" name="name" class="table-input" value="<?= htmlspecialchars($p['name']) ?>" required></td>
                                <td>
                                    <select name="category" class="table-input">
                                        <option value="Food" <?= $p['category'] === 'Food' ? 'selected' : '' ?>>Food</option>
                                        <option value="Drinks" <?= $p['category'] === 'Drinks' ? 'selected' : '' ?>>Drinks</option>
                                    </select>
                                </td>
                                <td><input type="number" step="0.01" min="1" name="unit_price" class="table-input" style="width:90px;" value="<?= number_format((float)$p['unit_price'], 2, '.', '') ?>" required></td>
                                <td>
                                    <input type="number" min="0" name="stock_qty" class="table-input" style="width:80px; <?= $isLow ? 'border-color:#d32f2f; background:#ffebee;' : '' ?>" value="<?= (int)$p['stock_qty'] ?>" required>
                                </td>
                                <td><input type="number" min="0" name="low_stock_threshold" class="table-input" style="width:75px;" value="<?= (int)$p['low_stock_threshold'] ?>" required></td>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="is_active" value="1" <?= (int)$p['is_active'] === 1 ? 'checked' : '' ?>>
                                </td>
                                <td><button type="submit" class="btn-green" style="padding:5px 12px; font-size:12px;">Update</button></td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
