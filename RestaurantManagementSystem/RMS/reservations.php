<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_auth();

$flash = '';
$error = '';
$canDelete = has_role(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($action === 'add') {
        $name = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $tableNo = max(1, (int)($_POST['table_number'] ?? 1));
        $partySize = max(1, (int)($_POST['party_size'] ?? 2));
        $bookingDate = trim($_POST['booking_date'] ?? date('Y-m-d'));
        $expectedDate = trim($_POST['expected_date'] ?? '');

        if ($name === '' || $phone === '' || $expectedDate === '') {
            $error = 'Customer name, phone, and expected visit date are required.';
        } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
            $error = 'Phone must be 10 to 15 digits.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO reservations (customer_name, phone, table_number, party_size, booking_date, expected_date, status, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, ?)
            ");
            $stmt->execute([$name, $phone, $tableNo, $partySize, $bookingDate, $expectedDate, $_SESSION['rms_user'], date('d-m-Y H:i:s')]);
            $flash = "Table #$tableNo reserved for $name.";
        }
    } elseif ($action === 'status') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $status = $_POST['status'] ?? 'Pending';
        if (in_array($status, ['Pending', 'Confirmed', 'Seated', 'Cancelled'], true) && $resId > 0) {
            $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE reservation_id = ?");
            $stmt->execute([$status, $resId]);
            $flash = "Reservation #$resId status updated to $status.";
        }
    } elseif ($action === 'delete') {
        if (!$canDelete) {
            $error = 'Only Admin or Manager roles can delete reservations.';
        } else {
            $resId = (int)($_POST['reservation_id'] ?? 0);
            $pdo->prepare("DELETE FROM reservations WHERE reservation_id = ?")->execute([$resId]);
            $flash = "Reservation #$resId deleted.";
        }
    }
}

$reservations = $pdo->query("SELECT * FROM reservations ORDER BY reservation_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Reservations — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'reservations'); ?>

    <main class="customers-card">
        <div class="customers-header">
            <h1 style="margin:0; color:#f5b915; letter-spacing:2px;">TABLE RESERVATIONS</h1>
            <a href="pos.php" class="btn-red" style="padding:8px 20px; font-size:13px;">Back to POS</a>
        </div>

        <?php if ($flash !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="panel-box">
            <h2 class="pos-section-title">Book a Table</h2>
            <form method="post" action="reservations.php" class="filter-bar">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="text" name="customer_name" class="pos-input-light" placeholder="Guest Name" required>
                <input type="text" name="phone" class="pos-input-light" placeholder="Phone (10-15 digits)" required>
                <input type="number" name="table_number" min="1" max="50" class="pos-input-light" style="width:100px;" placeholder="Table #" required>
                <input type="number" name="party_size" min="1" max="20" class="pos-input-light" style="width:100px;" value="2" placeholder="Guests" required>
                <input type="date" name="booking_date" class="pos-input-light" value="<?= date('Y-m-d') ?>" required>
                <input type="date" name="expected_date" class="pos-input-light" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                <button type="submit" class="btn-primary-amber" style="padding:8px 18px;">Reserve</button>
            </form>
        </section>

        <div style="overflow-x:auto;">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>GUEST</th>
                        <th>PHONE</th>
                        <th>TABLE</th>
                        <th>GUESTS</th>
                        <th>BOOKED ON</th>
                        <th>EXPECTED VISIT</th>
                        <th>STATUS</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="9" style="text-align:center; padding:24px;">No reservations yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td><?= (int)$res['reservation_id'] ?></td>
                                <td><?= htmlspecialchars($res['customer_name']) ?></td>
                                <td><?= htmlspecialchars($res['phone']) ?></td>
                                <td>Table #<?= (int)$res['table_number'] ?></td>
                                <td><?= (int)$res['party_size'] ?></td>
                                <td><?= htmlspecialchars($res['booking_date']) ?></td>
                                <td><?= htmlspecialchars($res['expected_date']) ?></td>
                                <td>
                                    <form method="post" action="reservations.php" style="display:flex; gap:6px; align-items:center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="reservation_id" value="<?= (int)$res['reservation_id'] ?>">
                                        <select name="status" class="table-input">
                                            <?php foreach (['Pending', 'Confirmed', 'Seated', 'Cancelled'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $res['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn-green" style="padding:4px 8px; font-size:11px;">Set</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if ($canDelete): ?>
                                        <form method="post" action="reservations.php" onsubmit="return confirm('Delete reservation?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$res['reservation_id'] ?>">
                                            <button type="submit" class="btn-red" style="padding:5px 10px; font-size:11px;">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#777; font-size:12px;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
