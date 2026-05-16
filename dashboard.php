<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

require_login();

$user = current_user();
$status = $_GET['status'] ?? '';
$allowedStatuses = ['', 'registered', 'in_transit', 'delivered'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = '';
$params = [];

if ($status !== '') {
    $where = 'WHERE s.status = ?';
    $params[] = $status;
}

$stmt = db()->prepare(
    "SELECT s.*, a.name AS admin_name, c.name AS courier_name
     FROM shipments s
     JOIN users a ON a.id = s.admin_id
     LEFT JOIN users c ON c.id = s.courier_id
     $where
     ORDER BY s.created_at DESC"
);
$stmt->execute($params);
$shipments = $stmt->fetchAll();

$summary = db()->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'registered') AS registered,
        SUM(status = 'in_transit') AS in_transit,
        SUM(status = 'delivered') AS delivered,
        COALESCE(SUM(price), 0) AS revenue
     FROM shipments"
)->fetch();

render_header('Dashboard');
?>
<section class="hero">
    <div>
        <p class="eyebrow">Dashboard <?= e(ucfirst($user['role'])) ?></p>
        <h1>Kelola pengiriman dari input paket sampai konfirmasi tiba.</h1>
    </div>
    <?php if ($user['role'] === 'admin'): ?>
        <a class="button" href="shipment_create.php">+ Input Paket Baru</a>
    <?php endif; ?>
</section>

<?php if ($message = flash('success')): ?>
    <div class="alert success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($message = flash('error')): ?>
    <div class="alert danger"><?= e($message) ?></div>
<?php endif; ?>

<section class="stats-grid">
    <article class="stat-card">
        <span>Total Paket</span>
        <strong><?= (int) $summary['total'] ?></strong>
    </article>
    <article class="stat-card">
        <span>Terdaftar</span>
        <strong><?= (int) $summary['registered'] ?></strong>
    </article>
    <article class="stat-card">
        <span>Dalam Pengiriman</span>
        <strong><?= (int) $summary['in_transit'] ?></strong>
    </article>
    <article class="stat-card">
        <span>Sudah Sampai</span>
        <strong><?= (int) $summary['delivered'] ?></strong>
    </article>
    <article class="stat-card">
        <span>Nilai Transaksi</span>
        <strong><?= rupiah((int) $summary['revenue']) ?></strong>
    </article>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Daftar Pengiriman</h2>
        <form class="filter" method="get">
            <select name="status" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="registered" <?= $status === 'registered' ? 'selected' : '' ?>>Terdaftar</option>
                <option value="in_transit" <?= $status === 'in_transit' ? 'selected' : '' ?>>Dalam Pengiriman</option>
                <option value="delivered" <?= $status === 'delivered' ? 'selected' : '' ?>>Sudah Sampai</option>
            </select>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Resi</th>
                    <th>Pengirim</th>
                    <th>Penerima</th>
                    <th>Kendaraan</th>
                    <th>Barang</th>
                    <th>Biaya</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shipments as $shipment): ?>
                    <tr>
                        <td><strong><?= e($shipment['tracking_code']) ?></strong></td>
                        <td><?= e($shipment['sender_name']) ?></td>
                        <td><?= e($shipment['receiver_name']) ?></td>
                        <td><?= e(vehicle_label($shipment['vehicle_type'])) ?></td>
                        <td><?= (int) $shipment['item_count'] ?> barang</td>
                        <td><?= rupiah((int) $shipment['price']) ?></td>
                        <td><span class="badge <?= e($shipment['status']) ?>"><?= e(shipment_status_label($shipment['status'])) ?></span></td>
                        <td><a class="link-action" href="shipment_detail.php?id=<?= (int) $shipment['id'] ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$shipments): ?>
                    <tr>
                        <td colspan="8" class="empty">Belum ada data pengiriman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>
