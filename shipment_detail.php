<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT s.*, a.name AS admin_name, c.name AS courier_name
     FROM shipments s
     JOIN users a ON a.id = s.admin_id
     LEFT JOIN users c ON c.id = s.courier_id
     WHERE s.id = ?'
);
$stmt->execute([$id]);
$shipment = $stmt->fetch();

if (!$shipment) {
    http_response_code(404);
    render_header('Data Tidak Ditemukan');
    echo '<div class="panel empty">Data pengiriman tidak ditemukan.</div>';
    render_footer();
    exit;
}

$itemStmt = db()->prepare('SELECT * FROM shipment_items WHERE shipment_id = ? ORDER BY id ASC');
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

render_header('Detail Pengiriman');
?>
<section class="hero compact">
    <div>
        <p class="eyebrow">Nomor Resi</p>
        <h1><?= e($shipment['tracking_code']) ?></h1>
    </div>
    <span class="badge large <?= e($shipment['status']) ?>"><?= e(shipment_status_label($shipment['status'])) ?></span>
</section>

<?php if ($message = flash('success')): ?>
    <div class="alert success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($message = flash('error')): ?>
    <div class="alert danger"><?= e($message) ?></div>
<?php endif; ?>

<section class="detail-grid">
    <article class="panel">
        <h2>Pengirim</h2>
        <dl class="info-list">
            <dt>Nama</dt>
            <dd><?= e($shipment['sender_name']) ?></dd>
            <dt>Telepon</dt>
            <dd><?= e($shipment['sender_phone']) ?></dd>
            <dt>Alamat</dt>
            <dd><?= nl2br(e($shipment['sender_address'])) ?></dd>
        </dl>
    </article>

    <article class="panel">
        <h2>Penerima</h2>
        <dl class="info-list">
            <dt>Nama</dt>
            <dd><?= e($shipment['receiver_name']) ?></dd>
            <dt>Telepon</dt>
            <dd><?= e($shipment['receiver_phone']) ?></dd>
            <dt>Alamat Tujuan</dt>
            <dd><?= nl2br(e($shipment['receiver_address'])) ?></dd>
        </dl>
    </article>

    <article class="panel">
        <h2>Pengiriman</h2>
        <dl class="info-list">
            <dt>Kendaraan</dt>
            <dd><?= e(vehicle_label($shipment['vehicle_type'])) ?></dd>
            <dt>Total Barang</dt>
            <dd><?= (int) $shipment['item_count'] ?> barang</dd>
            <dt>Total Berat</dt>
            <dd><?= e((string) $shipment['total_weight_kg']) ?> kg</dd>
            <dt>Total Volume</dt>
            <dd><?= e((string) $shipment['total_volume_m3']) ?> m3</dd>
            <dt>Biaya Dasar</dt>
            <dd><?= rupiah((int) ($shipment['base_price'] ?? $shipment['price'])) ?></dd>
            <dt>Harga Penyesuaian</dt>
            <dd><?= rupiah((int) ($shipment['additional_price'] ?? 0)) ?></dd>
            <dt>Total Biaya</dt>
            <dd><?= rupiah((int) $shipment['price']) ?></dd>
            <dt>Admin</dt>
            <dd><?= e($shipment['admin_name']) ?></dd>
            <dt>Kurir</dt>
            <dd><?= e($shipment['courier_name'] ?? '-') ?></dd>
            <dt>Tanggal Sampai</dt>
            <dd><?= e($shipment['delivered_at'] ?? '-') ?></dd>
        </dl>
    </article>

    <article class="panel">
        <h2>Aksi Kurir</h2>
        <?php if (current_user()['role'] === 'kurir' && $shipment['status'] === 'registered'): ?>
            <form method="post" action="shipment_update_status.php" class="form">
                <input type="hidden" name="id" value="<?= (int) $shipment['id'] ?>">
                <input type="hidden" name="action" value="pickup">
                <button class="button full" type="submit">Mulai Pengiriman</button>
            </form>
        <?php elseif (current_user()['role'] === 'kurir' && $shipment['status'] === 'in_transit'): ?>
            <form method="post" action="shipment_update_status.php" class="form">
                <input type="hidden" name="id" value="<?= (int) $shipment['id'] ?>">
                <input type="hidden" name="action" value="deliver">
                <label>
                    Catatan Pengantaran
                    <textarea name="delivery_note" rows="5" placeholder="Contoh: Diterima oleh Bapak/Ibu penerima."><?= e($shipment['delivery_note'] ?? '') ?></textarea>
                </label>
                <button class="button full" type="submit">Konfirmasi Sudah Sampai</button>
            </form>
        <?php elseif ($shipment['status'] === 'delivered'): ?>
            <p class="muted">Paket sudah dikonfirmasi sampai.</p>
            <?php if ($shipment['delivery_note']): ?>
                <p class="note"><?= nl2br(e($shipment['delivery_note'])) ?></p>
            <?php endif; ?>
        <?php else: ?>
            <p class="muted">Masuk sebagai kurir untuk mengonfirmasi pengiriman sampai tujuan.</p>
        <?php endif; ?>
    </article>
</section>

<section class="panel item-panel">
    <h2>Rincian Barang</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Qty</th>
                    <th>Dimensi / pcs</th>
                    <th>Berat / pcs</th>
                    <th>Volume Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $volume = ((float) $item['length_cm'] * (float) $item['width_cm'] * (float) $item['height_cm'] / 1000000) * (int) $item['quantity']; ?>
                    <tr>
                        <td><strong><?= e($item['item_name']) ?></strong></td>
                        <td><?= e(item_category_label($item['category'])) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= e((string) $item['length_cm']) ?> x <?= e((string) $item['width_cm']) ?> x <?= e((string) $item['height_cm']) ?> cm</td>
                        <td><?= e((string) $item['weight_kg']) ?> kg</td>
                        <td><?= e(number_format($volume, 3, ',', '.')) ?> m3</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>
