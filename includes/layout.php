<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

function render_header(string $title): void
{
    $user = current_user();
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
        <header class="topbar">
            <a class="brand" href="dashboard.php">
                <span class="brand-mark">EZ</span>
                <span><?= e(APP_NAME) ?></span>
            </a>
            <?php if ($user): ?>
                <nav class="nav">
                    <a href="dashboard.php">Dashboard</a>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="shipment_create.php">Input Paket</a>
                    <?php endif; ?>
                    <span class="user-chip"><?= e($user['name']) ?> · <?= e(ucfirst($user['role'])) ?></span>
                    <a class="button secondary" href="logout.php">Keluar</a>
                </nav>
            <?php endif; ?>
        </header>
        <main class="page">
    <?php
}

function render_footer(): void
{
    ?>
        </main>
    </body>
    </html>
    <?php
}
