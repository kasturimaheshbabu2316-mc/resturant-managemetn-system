<?php
require_once __DIR__ . '/db.php';
$pdo = get_db();

$error = '';
$success = '';
$form = [
    'full_name' => '',
    'username' => '',
    'email' => '',
    'phone' => '',
    'reg_date' => date('d-m-Y H:i:s'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['username'] = trim($_POST['username'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['reg_date'] = date('d-m-Y H:i:s');

    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($form['full_name'] === '' || $form['username'] === '' || $form['email'] === '' || trim($password) === '' || $form['phone'] === '') {
        $error = 'All fields are required and password cannot be blank.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $form['phone'])) {
        $error = 'Phone must be 10 to 15 digits (optional leading +).';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $check1 = $pdo->prepare("SELECT COUNT(*) FROM login WHERE LOWER(username) = LOWER(?)");
        $check1->execute([$form['username']]);
        $check2 = $pdo->prepare("SELECT COUNT(*) FROM register WHERE LOWER(username) = LOWER(?)");
        $check2->execute([$form['username']]);

        if ((int)$check1->fetchColumn() > 0 || (int)$check2->fetchColumn() > 0) {
            $error = 'Username is already taken (case-insensitive).';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO register (full_name, username, password, phone, email, role, reg_date)
                VALUES (?, ?, ?, ?, ?, 'cashier', ?)
            ");
            $stmt->execute([
                $form['full_name'],
                $form['username'],
                password_hash($password, PASSWORD_DEFAULT),
                $form['phone'],
                $form['email'],
                $form['reg_date'],
            ]);
            $success = 'Registration successful! You can now sign in.';
            $form['full_name'] = '';
            $form['username'] = '';
            $form['email'] = '';
            $form['phone'] = '';
            $form['reg_date'] = date('d-m-Y H:i:s');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="register-screen">
    <div class="register-shell">
        <aside class="register-visual">
            <h2>Restaurant Management System</h2>
            <p>Create your member account to access billing, reservations, calculator tools, and customer receipts.</p>
        </aside>

        <section class="register-form-pane">
            <span class="register-badge">REGISTRATION</span>

            <?php if ($error !== ''): ?>
                <div class="alert-err"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert-ok" style="color:#1b5e20; background:#e8f5e9;"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="post" action="register.php" autocomplete="off">
                <?= csrf_field() ?>
                <div class="form-row">
                    <label for="full_name">FullName</label>
                    <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($form['full_name']) ?>" required>
                </div>
                <div class="form-row">
                    <label for="username">UserName</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($form['username']) ?>" required>
                </div>
                <div class="form-row">
                    <label for="email">EMAIL</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($form['email']) ?>" required>
                </div>
                <div class="form-row">
                    <label for="password">PASSWORD (min 8 chars)</label>
                    <input type="password" id="password" name="password" minlength="8" required>
                </div>
                <div class="form-row">
                    <label for="phone">PHONE (10-15 digits)</label>
                    <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($form['phone']) ?>" required>
                </div>
                <div class="form-row">
                    <label for="reg_date">REG_DATE</label>
                    <input type="text" id="reg_date" name="reg_date" value="<?= htmlspecialchars($form['reg_date']) ?>" readonly>
                </div>

                <div class="login-actions">
                    <button type="submit" class="btn-green">Register</button>
                    <a href="login.php" class="btn-red">Cancel</a>
                </div>
                <p style="margin-top:16px; font-size:13px; color:#555;">
                    Already Sign in? -- <a href="login.php" class="btn-green" style="padding:5px 12px; font-size:12px;">Sign In</a>
                </p>
            </form>
        </section>
    </div>
</body>
</html>
