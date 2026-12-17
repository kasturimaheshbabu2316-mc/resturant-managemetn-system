<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_role(['admin', 'manager']);

$flash = '';
$error = '';
$isAdmin = has_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($action === 'save_settings') {
        $restName = trim($_POST['restaurant_name'] ?? '');
        $taxVal = (float)($_POST['food_tax_percent'] ?? DEFAULT_FOOD_TAX_PERCENT);
        if ($restName === '') {
            $error = 'Restaurant name cannot be empty.';
        } elseif ($taxVal < 0 || $taxVal > 100) {
            $error = 'Tax percentage must be between 0 and 100.';
        } else {
            $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute(['restaurant_name', $restName]);
            $stmt->execute(['food_tax_percent', number_format($taxVal, 2, '.', '')]);
            $flash = 'System settings updated.';
        }
    } elseif ($action === 'update_role') {
        if (!$isAdmin) {
            $error = 'Only Admin can change user roles.';
        } else {
            $sourceTable = ($_POST['source_table'] ?? '') === 'register' ? 'register' : 'login';
            $uid = (int)($_POST['user_id'] ?? 0);
            $newRole = $_POST['role'] ?? 'cashier';
            if (!in_array($newRole, ['admin', 'manager', 'cashier'], true)) {
                $error = 'Invalid role selected.';
            } elseif ($uid <= 0) {
                $error = 'Invalid user record.';
            } else {
                $targetStmt = $pdo->prepare("SELECT username, role FROM $sourceTable WHERE id = ?");
                $targetStmt->execute([$uid]);
                $targetUser = $targetStmt->fetch();

                if (!$targetUser) {
                    $error = 'User not found.';
                } elseif (strcasecmp($targetUser['username'], $_SESSION['rms_user']) === 0 && $newRole !== 'admin') {
                    $error = 'You cannot demote your own active admin session.';
                } else {
                    $upd = $pdo->prepare("UPDATE $sourceTable SET role = ? WHERE id = ?");
                    $upd->execute([$newRole, $uid]);
                    $flash = 'Updated role for ' . $targetUser['username'] . ' to ' . strtoupper($newRole) . '.';
                }
            }
        }
    }
}

$restaurantName = get_setting($pdo, 'restaurant_name', 'Restaurant Management System');
$taxPercent = get_tax_percent($pdo);

$loginUsers = $pdo->query("SELECT id, username, role, 'login' AS source_table FROM login ORDER BY id ASC")->fetchAll();
$regUsers = $pdo->query("SELECT id, username, role, 'register' AS source_table FROM register ORDER BY id ASC")->fetchAll();
$allUsers = array_merge($loginUsers, $regUsers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings &amp; Roles — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'settings'); ?>

    <main class="customers-card">
        <div class="customers-header">
            <h1 style="margin:0; color:#f5b915; letter-spacing:2px;">SETTINGS &amp; ROLE ACCESS</h1>
            <a href="pos.php" class="btn-red" style="padding:8px 20px; font-size:13px;">Back to POS</a>
        </div>

        <?php if ($flash !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="panel-box">
            <h2 class="pos-section-title">Billing &amp; Tax Configuration</h2>
            <form method="post" action="settings.php" class="filter-bar">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_settings">
                <label style="font-size:13px;">Restaurant Name:
                    <input type="text" name="restaurant_name" class="pos-input-light" style="width:260px;" value="<?= htmlspecialchars($restaurantName) ?>" required>
                </label>
                <label style="font-size:13px;">Food Tax (%):
                    <input type="number" step="0.01" min="0" max="100" name="food_tax_percent" class="pos-input-light" style="width:110px;" value="<?= number_format($taxPercent, 2, '.', '') ?>" required>
                </label>
                <button type="submit" class="btn-primary-amber" style="padding:8px 18px;">Save Settings</button>
            </form>
        </section>

        <h2 class="pos-section-title" style="margin-top:20px;">User Role Management (RBAC)</h2>
        <div style="overflow-x:auto;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>USERNAME</th>
                        <th>SOURCE</th>
                        <th>ROLE</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $u): ?>
                        <tr>
                            <form method="post" action="settings.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_role">
                                <input type="hidden" name="source_table" value="<?= htmlspecialchars($u['source_table']) ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                                <td><?= htmlspecialchars($u['source_table']) ?></td>
                                <td>
                                    <select name="role" class="table-input" <?= !$isAdmin ? 'disabled' : '' ?>>
                                        <?php foreach (['admin', 'manager', 'cashier'] as $r): ?>
                                            <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= strtoupper($r) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <?php if ($isAdmin): ?>
                                        <button type="submit" class="btn-green" style="padding:5px 12px; font-size:12px;">Update Role</button>
                                    <?php else: ?>
                                        <span style="color:#666; font-size:12px;">Admin only</span>
                                    <?php endif; ?>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
