<?php
require_once __DIR__ . '/db.php';
$pdo = get_db();
$restaurantName = get_setting($pdo, 'restaurant_name', 'Restaurant Billing & Management System');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome — <?= htmlspecialchars($restaurantName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="welcome-screen">
    <main class="welcome-card">
        <p class="welcome-quote">FOOD IS LIKE A LANGUAGE, IT COMMUNICATES SO MUCH.</p>
        <h1 class="welcome-title">WELCOME</h1>
        <p class="welcome-subtitle"><?= htmlspecialchars($restaurantName) ?></p>

        <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
            <?php if (!empty($_SESSION['rms_user'])): ?>
                <a href="pos.php" class="btn-primary-amber">Open Billing System</a>
                <a href="order.php" class="btn-outline-light" style="margin-left:0;">Customer Self-Order</a>
                <a href="logout.php" class="btn-outline-light" style="margin-left:0;">Logout (<?= htmlspecialchars($_SESSION['rms_user']) ?>)</a>
            <?php else: ?>
                <a href="login.php" class="btn-primary-amber">Member Login</a>
                <a href="register.php" class="btn-outline-light" style="margin-left:0;">Register New</a>
                <a href="order.php" class="btn-outline-light" style="margin-left:0;">Customer Self-Order</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
