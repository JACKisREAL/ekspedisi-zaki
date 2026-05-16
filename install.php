<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/helpers.php';

$message = null;
$error = null;

try {
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $courierHash = password_hash('kurir123', PASSWORD_DEFAULT);

    $stmt = db()->prepare(
        'INSERT INTO users (name, username, password_hash, role) VALUES
            (?, ?, ?, ?),
            (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), role = VALUES(role)'
    );
    $stmt->execute([
        'Admin Ekspedisi', 'admin', $adminHash, 'admin',
        'Kurir Lapangan', 'kurir', $courierHash, 'kurir',
    ]);

    $message = 'Akun awal berhasil disiapkan. Gunakan admin/admin123 atau kurir/kurir123.';
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install - Ekspedisi Zaki</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">
    <section class="auth-card">
        <div class="brand-stack">
            <span class="brand-mark">EZ</span>
            <h1>Setup Akun</h1>
        </div>
        <?php if ($message): ?>
            <div class="alert success"><?= e($message) ?></div>
            <a class="button full" href="login.php">Masuk ke Aplikasi</a>
        <?php else: ?>
            <div class="alert danger">Setup gagal: <?= e($error) ?></div>
            <p class="muted">Pastikan database sudah dibuat dari file schema.sql dan konfigurasi database sudah benar.</p>
        <?php endif; ?>
    </section>
</body>
</html>
