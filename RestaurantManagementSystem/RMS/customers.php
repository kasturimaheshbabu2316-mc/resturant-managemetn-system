<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_auth();

$search = trim($_GET['q'] ?? '');
$dateFilter = trim($_GET['date'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(customer_name LIKE ? OR CAST(customer_id AS TEXT) = ?)";
    $params[] = '%' . $search . '%';
    $params[] = $search;
}
if ($dateFilter !== '') {
    // Match both dd-mm-YYYY and YYYY-mm-dd
    $dmy = date('d-m-Y', strtotime($dateFilter));
    $where[] = "(sale_date LIKE ? OR sale_date LIKE ?)";
    $params[] = $dmy . '%';
    $params[] = $dateFilter . '%';
}

$whereSql = empty($where) ? '' : ('WHERE ' . implode(' AND ', $where));

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM sales $whereSql");
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = $pdo->prepare("
    SELECT customer_id, customer_name, cost_of_drinks, cost_of_meal, tax_rate, tax, total, order_source, sale_date
    FROM sales
    $whereSql
    ORDER BY customer_id DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'customers'); ?>

    <main class="customers-card">
        <div class="customers-header">
            <h1 style="margin:0; color:#f5b915; letter-spacing:2px;">CUSTOMER DETAILS</h1>
            <div>
                <a href="pos.php?new=1" class="btn-primary-amber" style="padding:8px 18px; font-size:13px;">New Sale</a>
                <a href="pos.php" class="btn-red" style="padding:8px 20px; font-size:13px; margin-left:8px;">Close</a>
            </div>
        </div>

        <form method="get" action="customers.php" class="filter-bar">
            <input type="text" name="q" class="pos-input-light" value="<?= htmlspecialchars($search) ?>" placeholder="Search customer name or ID">
            <input type="date" name="date" class="pos-input-light" value="<?= htmlspecialchars($dateFilter) ?>">
            <button type="submit" class="btn-primary-amber" style="padding:8px 16px;">Filter</button>
            <?php if ($search !== '' || $dateFilter !== ''): ?>
                <a href="customers.php" class="btn-dark" style="padding:8px 14px;">Reset</a>
            <?php endif; ?>
        </form>

        <div style="overflow-x:auto;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>CUSTOMER ID</th>
                        <th>CUSTOMER NAME</th>
                        <th>SOURCE</th>
                        <th>COST OF DRINKS</th>
                        <th>COST OF MEAL</th>
                        <th>TAX</th>
                        <th>TOTAL</th>
                        <th>DATE</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="9" style="text-align:center; padding:24px;">No sales records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= (int)$r['customer_id'] ?></td>
                                <td><?= htmlspecialchars($r['customer_name']) ?></td>
                                <td><?= htmlspecialchars($r['order_source'] ?? 'POS') ?></td>
                                <td><?= format_inr((float)$r['cost_of_drinks']) ?></td>
                                <td><?= format_inr((float)$r['cost_of_meal']) ?></td>
                                <td><?= format_inr((float)$r['tax']) ?> (<?= number_format((float)$r['tax_rate'], 2) ?>%)</td>
                                <td><strong><?= format_inr((float)$r['total']) ?></strong></td>
                                <td><?= htmlspecialchars($r['sale_date']) ?></td>
                                <td style="white-space:nowrap;">
                                    <a href="pos.php?id=<?= (int)$r['customer_id'] ?>" class="btn-green" style="padding:5px 10px; font-size:12px;">Open</a>
                                    <a href="receipt.php?id=<?= (int)$r['customer_id'] ?>" target="_blank" class="btn-dark" style="padding:5px 10px; font-size:12px;">Print</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-bar">
                <span>Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> records)</span>
                <div>
                    <?php if ($page > 1): ?>
                        <a href="customers.php?page=<?= $page - 1 ?>&q=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>" class="btn-dark" style="padding:6px 12px;">Prev</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="customers.php?page=<?= $page + 1 ?>&q=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>" class="btn-dark" style="padding:6px 12px;">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
