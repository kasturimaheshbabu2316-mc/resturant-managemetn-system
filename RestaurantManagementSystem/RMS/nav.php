<?php
/**
 * Shared top navigation ribbon for authenticated POS/Admin screens.
 */
function render_pos_ribbon(PDO $pdo, string $activePage = ''): void
{
    $restaurantName = get_setting($pdo, 'restaurant_name', 'Restaurant Management System');
    $user = $_SESSION['rms_user'] ?? '';
    $role = current_user_role();
    $isPrivileged = has_role(['admin', 'manager']);
    ?>
    <header id="topRibbon" class="pos-ribbon">
        <span class="pos-brand"><?= htmlspecialchars($restaurantName) ?></span>
        <nav class="pos-nav">
            <span class="role-badge">
                <?= htmlspecialchars($user) ?> (<?= htmlspecialchars(strtoupper($role)) ?>)
            </span>
            <a href="pos.php" class="<?= $activePage === 'pos' ? 'active-nav' : '' ?>">POS Billing</a>
            <a href="customers.php" class="<?= $activePage === 'customers' ? 'active-nav' : '' ?>">Customer Details</a>
            <a href="reservations.php" class="<?= $activePage === 'reservations' ? 'active-nav' : '' ?>">Reservations</a>
            <a href="calculator.php" class="<?= $activePage === 'calculator' ? 'active-nav' : '' ?>">Calculator</a>
            <?php if ($isPrivileged): ?>
                <a href="menu.php" class="<?= $activePage === 'menu' ? 'active-nav' : '' ?>">Menu &amp; Stock</a>
                <a href="reports.php" class="<?= $activePage === 'reports' ? 'active-nav' : '' ?>">Reports</a>
                <a href="settings.php" class="<?= $activePage === 'settings' ? 'active-nav' : '' ?>">Settings</a>
            <?php endif; ?>
            <a href="order.php" target="_blank">Self-Order</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>
    <script>
        (function () {
            const ribbon = document.getElementById('topRibbon');
            if (ribbon && sessionStorage.getItem('rms_ribbon_hidden') === '1') {
                ribbon.classList.add('hidden');
            }
        })();
    </script>
    <?php
}
?>
