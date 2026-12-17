<?php
require_once __DIR__ . '/db.php';
$pdo = get_db();

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($usernameInput === '' || $passwordInput === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT username, password, role FROM login WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $stmt->execute([$usernameInput]);
        $user = $stmt->fetch();

        if (!$user) {
            $stmt = $pdo->prepare("SELECT username, password, role FROM register WHERE LOWER(username) = LOWER(?) LIMIT 1");
            $stmt->execute([$usernameInput]);
            $user = $stmt->fetch();
        }

        if ($user && password_verify($passwordInput, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['rms_user'] = $user['username'];
            $_SESSION['rms_role'] = $user['role'] ?? 'cashier';
            header('Location: pos.php');
            exit;
        }

        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Login — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-screen">
    <section class="login-diamond-card">
        <h1>Member Login</h1>
        <p class="login-hint">
            Demo account: <strong>mahesh</strong> (admin) · password: <code>123456</code>
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" autocomplete="off">
            <?= csrf_field() ?>
            <div class="form-row">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($usernameInput) ?>" required autofocus>
            </div>
            <div class="form-row">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="login-actions">
                <a href="index.php" class="btn-green">CANCEL</a>
                <a href="register.php" class="btn-dark">REGISTER NEW</a>
                <button type="submit" class="btn-green">LOG IN</button>
            </div>
        </form>
    </section>
</body>
</html>
