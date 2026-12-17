<?php
require_once __DIR__ . '/db.php';
$pdo = get_db();

// Staff can print any receipt; public self-order customers can print their just-placed order
$saleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isGuestOrder = !empty($_SESSION['last_self_order_id']) && (int)$_SESSION['last_self_order_id'] === $saleId;
if (empty($_SESSION['rms_user']) && !$isGuestOrder) {
    require_auth();
}

$stmt = $pdo->prepare("SELECT * FROM sales WHERE customer_id = ? LIMIT 1");
$stmt->execute([$saleId]);
$sale = $stmt->fetch();

if (!$sale) {
    http_response_code(404);
    echo 'Receipt not found.';
    exit;
}

$stItems = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id ASC");
$stItems->execute([$saleId]);
$items = $stItems->fetchAll();

$restaurantName = get_setting($pdo, 'restaurant_name', 'Restaurant Management System');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= (int)$sale['customer_id'] ?> — <?= htmlspecialchars($restaurantName) ?></title>
    <style>
        body {
            font-family: "Courier New", Courier, monospace;
            background: #f0f0f0;
            color: #111;
            margin: 0;
            padding: 24px;
        }
        .receipt-sheet {
            max-width: 420px;
            margin: 0 auto;
            background: #fff;
            padding: 24px;
            border: 1px solid #ccc;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        h1 {
            font-size: 18px;
            text-align: center;
            margin: 0 0 6px;
            text-transform: uppercase;
        }
        .meta {
            font-size: 12px;
            border-bottom: 1px dashed #444;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th, td {
            padding: 5px 2px;
            text-align: left;
        }
        th.num, td.num {
            text-align: right;
        }
        .totals {
            border-top: 1px dashed #444;
            margin-top: 10px;
            padding-top: 10px;
            font-size: 13px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }
        .grand {
            font-size: 16px;
            font-weight: bold;
            border-top: 1px solid #111;
            padding-top: 6px;
            margin-top: 6px;
        }
        .no-print {
            text-align: center;
            margin-top: 18px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-family: "Segoe UI", sans-serif;
            font-weight: 600;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-print { background: #f5b915; color: #111; }
        .btn-back { background: #222; color: #fff; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-sheet { border: none; box-shadow: none; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-sheet">
        <h1><?= htmlspecialchars($restaurantName) ?></h1>
        <div class="meta">
            <div>Bill No: <strong>#<?= (int)$sale['customer_id'] ?></strong> (<?= htmlspecialchars($sale['order_source'] ?? 'POS') ?>)</div>
            <div>Customer: <strong><?= htmlspecialchars($sale['customer_name']) ?></strong></div>
            <div>Date: <?= htmlspecialchars($sale['sale_date']) ?></div>
            <?php if (!empty($sale['created_by'])): ?>
                <div>Cashier: <?= htmlspecialchars($sale['created_by']) ?></div>
            <?php endif; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="num">Qty</th>
                    <th class="num">Rate</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['item_name']) ?></td>
                        <td class="num"><?= (int)$item['quantity'] ?></td>
                        <td class="num">₹<?= number_format((float)$item['unit_price'], 2) ?></td>
                        <td class="num">₹<?= number_format((float)$item['line_total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span>Cost of Drinks</span>
                <span><?= format_inr((float)$sale['cost_of_drinks']) ?></span>
            </div>
            <div class="totals-row">
                <span>Cost of Meal</span>
                <span><?= format_inr((float)$sale['cost_of_meal']) ?></span>
            </div>
            <div class="totals-row">
                <span>Sub Total</span>
                <span><?= format_inr((float)$sale['sub_total']) ?></span>
            </div>
            <div class="totals-row">
                <span>Tax (<?= number_format((float)$sale['tax_rate'], 2) ?>%)</span>
                <span><?= format_inr((float)$sale['tax']) ?></span>
            </div>
            <div class="totals-row grand">
                <span>TOTAL</span>
                <span><?= format_inr((float)$sale['total']) ?></span>
            </div>
        </div>

        <p style="text-align:center; font-size:12px; margin-top:16px;">Thank you for dining with us!</p>

        <div class="no-print">
            <button type="button" onclick="window.print()" class="btn btn-print">Print / Save PDF</button>
            <?php if (!empty($_SESSION['rms_user'])): ?>
                <a href="pos.php?id=<?= (int)$sale['customer_id'] ?>" class="btn btn-back">Back to POS</a>
            <?php else: ?>
                <a href="order.php" class="btn btn-back">New Self-Order</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
