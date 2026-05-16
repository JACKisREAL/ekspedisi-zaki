<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (login_user($username, $password)) {
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Username atau password tidak sesuai.';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Ekspedisi Zaki</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">
    <section class="auth-card">
        <div class="brand-stack">
            <span class="brand-mark">EZ</span>
            <p>Portal Operasional</p>
            <h1>Ekspedisi Zaki</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form">
            <label>
                Username
                <input type="text" name="username" autocomplete="username" required>
            </label>
            <label>
                Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="button full" type="submit">Masuk</button>
        </form>
        <p class="muted center">Akun awal: admin/admin123 atau kurir/kurir123</p>
    </section>
</body>
</html>
