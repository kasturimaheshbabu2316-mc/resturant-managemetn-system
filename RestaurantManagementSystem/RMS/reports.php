<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_role(['admin', 'manager']);

$sales = $pdo->query("SELECT * FROM sales ORDER BY customer_id DESC")->fetchAll();
$todayPrefix = date('d-m-Y');
$monthNeedle = date('-m-Y');

$totalOrders = count($sales);
$totalRevenue = 0.0;
$todayRevenue = 0.0;
$monthRevenue = 0.0;
$dailyBuckets = [];
$monthlyBuckets = [];

foreach ($sales as $s) {
    $tot = (float)$s['total'];
    $drinks = (float)$s['cost_of_drinks'];
    $meal = (float)$s['cost_of_meal'];
    $tax = (float)$s['tax'];
    $dateStr = (string)$s['sale_date'];
    $dayKey = substr($dateStr, 0, 10);
    $monthKey = substr($dateStr, 3, 7);

    $totalRevenue += $tot;
    if (strpos($dateStr, $todayPrefix) === 0) {
        $todayRevenue += $tot;
    }
    if (strpos($dateStr, $monthNeedle) !== false) {
        $monthRevenue += $tot;
    }

    if (!isset($dailyBuckets[$dayKey])) {
        $dailyBuckets[$dayKey] = ['orders' => 0, 'drinks' => 0.0, 'meal' => 0.0, 'tax' => 0.0, 'total' => 0.0];
    }
    $dailyBuckets[$dayKey]['orders']++;
    $dailyBuckets[$dayKey]['drinks'] += $drinks;
    $dailyBuckets[$dayKey]['meal'] += $meal;
    $dailyBuckets[$dayKey]['tax'] += $tax;
    $dailyBuckets[$dayKey]['total'] += $tot;

    if (!isset($monthlyBuckets[$monthKey])) {
        $monthlyBuckets[$monthKey] = ['orders' => 0, 'drinks' => 0.0, 'meal' => 0.0, 'tax' => 0.0, 'total' => 0.0];
    }
    $monthlyBuckets[$monthKey]['orders']++;
    $monthlyBuckets[$monthKey]['drinks'] += $drinks;
    $monthlyBuckets[$monthKey]['meal'] += $meal;
    $monthlyBuckets[$monthKey]['tax'] += $tax;
    $monthlyBuckets[$monthKey]['total'] += $tot;
}

$avgBill = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0.0;

$topItems = $pdo->query("
    SELECT item_name, category, SUM(quantity) AS total_qty, SUM(line_total) AS total_rev
    FROM sale_items
    GROUP BY item_name, category
    ORDER BY total_qty DESC
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Reports — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'reports'); ?>

    <main class="customers-card">
        <div class="customers-header">
            <h1 style="margin:0; color:#f5b915; letter-spacing:2px;">DAILY &amp; MONTHLY SALES REPORTS</h1>
            <a href="pos.php" class="btn-red" style="padding:8px 20px; font-size:13px;">Back to POS</a>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">TODAY'S REVENUE</div>
                <div class="kpi-val"><?= format_inr($todayRevenue) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">THIS MONTH</div>
                <div class="kpi-val"><?= format_inr($monthRevenue) ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">TOTAL ORDERS</div>
                <div class="kpi-val"><?= $totalOrders ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">AVERAGE BILL</div>
                <div class="kpi-val"><?= format_inr($avgBill) ?></div>
            </div>
        </div>

        <h2 class="pos-section-title" style="margin-top:24px;">Daily Breakdown</h2>
        <div style="overflow-x:auto; margin-bottom:24px;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>ORDERS</th>
                        <th>DRINKS</th>
                        <th>MEALS</th>
                        <th>TAX</th>
                        <th>TOTAL REVENUE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dailyBuckets)): ?>
                        <tr><td colspan="6" style="text-align:center;">No sales data yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dailyBuckets as $day => $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($day) ?></td>
                                <td><?= $b['orders'] ?></td>
                                <td><?= format_inr($b['drinks']) ?></td>
                                <td><?= format_inr($b['meal']) ?></td>
                                <td><?= format_inr($b['tax']) ?></td>
                                <td><strong><?= format_inr($b['total']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2 class="pos-section-title">Monthly Breakdown</h2>
        <div style="overflow-x:auto; margin-bottom:24px;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>MONTH (MM-YYYY)</th>
                        <th>ORDERS</th>
                        <th>DRINKS</th>
                        <th>MEALS</th>
                        <th>TAX</th>
                        <th>TOTAL REVENUE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($monthlyBuckets)): ?>
                        <tr><td colspan="6" style="text-align:center;">No monthly data yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($monthlyBuckets as $m => $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($m) ?></td>
                                <td><?= $b['orders'] ?></td>
                                <td><?= format_inr($b['drinks']) ?></td>
                                <td><?= format_inr($b['meal']) ?></td>
                                <td><?= format_inr($b['tax']) ?></td>
                                <td><strong><?= format_inr($b['total']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2 class="pos-section-title">Top Selling Items</h2>
        <div style="overflow-x:auto;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>ITEM</th>
                        <th>CATEGORY</th>
                        <th>UNITS SOLD</th>
                        <th>REVENUE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topItems)): ?>
                        <tr><td colspan="4" style="text-align:center;">No itemized sales yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topItems as $ti): ?>
                            <tr>
                                <td><?= htmlspecialchars($ti['item_name']) ?></td>
                                <td><?= htmlspecialchars($ti['category']) ?></td>
                                <td><?= (int)$ti['total_qty'] ?></td>
                                <td><strong><?= format_inr((float)$ti['total_rev']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
