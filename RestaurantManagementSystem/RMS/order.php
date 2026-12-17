<?php
require_once __DIR__ . '/db.php';
$pdo = get_db();

$products = get_products($pdo, true);
$productsById = [];
foreach ($products as $p) {
    $productsById[(int)$p['product_id']] = $p;
}
$taxPercent = get_tax_percent($pdo);
$restaurantName = get_setting($pdo, 'restaurant_name', 'Restaurant Management System');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $customerName = trim($_POST['customer_name'] ?? '');
        $postedQty = [];
        foreach (($_POST['qty'] ?? []) as $pid => $val) {
            $postedQty[(int)$pid] = max(0, min(MAX_ITEM_QTY, (int)$val));
        }

        $bill = calculate_dynamic_bill($products, $postedQty, $taxPercent);

        if ($customerName === '') {
            $error = 'Please enter your name.';
        } elseif ($bill['sub_total'] <= 0) {
            $error = 'Please select at least one item to order.';
        } else {
            foreach ($bill['lines'] as $line) {
                $avail = (int)$productsById[$line['product_id']]['stock_qty'];
                if ($line['quantity'] > $avail) {
                    $error = 'Sorry, only ' . $avail . ' left for ' . $line['item_name'] . '.';
                    break;
                }
            }

            if ($error === '') {
                $legacyCols = [
                    'fish' => 0, 'cheese_burger' => 0, 'ham_burger' => 0, 'filet_meal' => 0,
                    'burger_meal' => 0, 'chicken_burger' => 0, 'chicken_legend' => 0, 'chicken_nuggets' => 0,
                    'tea' => 0, 'coffee' => 0, 'orange' => 0, 'cola' => 0, 'ice_tea' => 0,
                ];
                foreach ($bill['lines'] as $line) {
                    if (!empty($line['slug']) && array_key_exists($line['slug'], $legacyCols)) {
                        $legacyCols[$line['slug']] = $line['quantity'];
                    }
                }

                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO sales (
                            customer_name, fish, cheese_burger, ham_burger, filet_meal, burger_meal,
                            chicken_burger, chicken_legend, chicken_nuggets,
                            tea, coffee, orange, cola, ice_tea,
                            cost_of_drinks, cost_of_meal, sub_total, tax_rate, tax, total,
                            order_source, created_by, sale_date
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Online', 'Self-Order', ?)
                    ");
                    $stmt->execute([
                        $customerName,
                        $legacyCols['fish'], $legacyCols['cheese_burger'], $legacyCols['ham_burger'],
                        $legacyCols['filet_meal'], $legacyCols['burger_meal'], $legacyCols['chicken_burger'],
                        $legacyCols['chicken_legend'], $legacyCols['chicken_nuggets'],
                        $legacyCols['tea'], $legacyCols['coffee'], $legacyCols['orange'],
                        $legacyCols['cola'], $legacyCols['ice_tea'],
                        $bill['cost_of_drinks'], $bill['cost_of_meal'], $bill['sub_total'],
                        $bill['tax_rate'], $bill['tax'], $bill['total'],
                        date('d-m-Y H:i:s'),
                    ]);
                    $saleId = (int)$pdo->lastInsertId();

                    $insItem = $pdo->prepare("
                        INSERT INTO sale_items (sale_id, product_id, item_name, category, quantity, unit_price, line_total)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stDeduct = $pdo->prepare("UPDATE products SET stock_qty = MAX(0, stock_qty - ?) WHERE product_id = ?");
                    foreach ($bill['lines'] as $line) {
                        $insItem->execute([
                            $saleId, $line['product_id'], $line['item_name'], $line['category'],
                            $line['quantity'], $line['unit_price'], $line['line_total'],
                        ]);
                        $stDeduct->execute([$line['quantity'], $line['product_id']]);
                    }

                    $pdo->commit();
                    $_SESSION['last_self_order_id'] = $saleId;
                    header('Location: receipt.php?id=' . $saleId);
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Order placement failed. Please try again.';
                }
            }
        }
    }
}

$foodProducts = array_values(array_filter($products, fn($p) => $p['category'] === 'Food' && (int)$p['stock_qty'] > 0));
$drinkProducts = array_values(array_filter($products, fn($p) => $p['category'] === 'Drinks' && (int)$p['stock_qty'] > 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Self-Order Menu — <?= htmlspecialchars($restaurantName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <main class="customers-card">
        <div class="customers-header">
            <div>
                <h1 style="margin:0; color:#f5b915; letter-spacing:2px;"><?= htmlspecialchars($restaurantName) ?></h1>
                <p style="margin:4px 0 0; color:#d7ccb8; font-size:13px;">Customer Self-Ordering Portal (Tax: <?= number_format($taxPercent, 2) ?>%)</p>
            </div>
            <a href="index.php" class="btn-dark" style="padding:8px 16px;">Back to Welcome</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="order.php">
            <?= csrf_field() ?>
            <div class="filter-bar" style="margin-bottom:20px;">
                <label style="font-weight:700;">Your Name:
                    <input type="text" name="customer_name" class="pos-input-light" style="width:260px; margin-left:8px;"
                           value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>" placeholder="Enter your name" required>
                </label>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:20px;">
                <div>
                    <h2 class="pos-section-title">Food Menu</h2>
                    <?php foreach ($foodProducts as $p): ?>
                        <?php $pid = (int)$p['product_id']; ?>
                        <div class="pos-item-row">
                            <label class="pos-item-label" for="ord_<?= $pid ?>">
                                <span><?= htmlspecialchars($p['name']) ?></span>
                                <span class="pos-item-price">₹<?= number_format((float)$p['unit_price'], 2) ?></span>
                            </label>
                            <input type="number" min="0" max="<?= (int)$p['stock_qty'] ?>" id="ord_<?= $pid ?>"
                                   name="qty[<?= $pid ?>]" class="pos-qty-input"
                                   value="<?= (int)($_POST['qty'][$pid] ?? 0) ?: '' ?>" placeholder="0">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div>
                    <h2 class="pos-section-title">Drinks Menu</h2>
                    <?php foreach ($drinkProducts as $p): ?>
                        <?php $pid = (int)$p['product_id']; ?>
                        <div class="pos-item-row">
                            <label class="pos-item-label" for="ord_<?= $pid ?>">
                                <span><?= htmlspecialchars($p['name']) ?></span>
                                <span class="pos-item-price">₹<?= number_format((float)$p['unit_price'], 2) ?></span>
                            </label>
                            <input type="number" min="0" max="<?= (int)$p['stock_qty'] ?>" id="ord_<?= $pid ?>"
                                   name="qty[<?= $pid ?>]" class="pos-qty-input"
                                   value="<?= (int)($_POST['qty'][$pid] ?? 0) ?: '' ?>" placeholder="0">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pos-footer-actions" style="margin-top:24px;">
                <button type="submit" class="btn-primary-amber" style="padding:12px 28px; font-size:15px;">Place Order &amp; View Receipt</button>
            </div>
        </form>
    </main>
</body>
</html>
