<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

require_role('kurir');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$note = trim($_POST['delivery_note'] ?? '');

$stmt = db()->prepare("SELECT id, status FROM shipments WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$shipment = $stmt->fetch();

if (!$shipment) {
    redirect_with('dashboard.php', 'error', 'Data pengiriman tidak ditemukan.');
}

if ($shipment['status'] === 'delivered') {
    redirect_with('shipment_detail.php?id=' . $id, 'error', 'Paket ini sudah dikonfirmasi sampai.');
}

if ($action === 'pickup') {
    if ($shipment['status'] !== 'registered') {
        redirect_with('shipment_detail.php?id=' . $id, 'error', 'Paket ini sudah dalam proses pengiriman.');
    }

    $stmt = db()->prepare("UPDATE shipments SET status = 'in_transit', courier_id = ? WHERE id = ?");
    $stmt->execute([current_user()['id'], $id]);

    redirect_with('shipment_detail.php?id=' . $id, 'success', 'Paket ditandai dalam pengiriman.');
}

if ($action === 'deliver') {
    if ($shipment['status'] !== 'in_transit') {
        redirect_with('shipment_detail.php?id=' . $id, 'error', 'Paket harus dimulai pengirimannya terlebih dahulu.');
    }

    $stmt = db()->prepare(
        "UPDATE shipments
         SET status = 'delivered', courier_id = ?, delivered_at = NOW(), delivery_note = ?
         WHERE id = ?"
    );
    $stmt->execute([current_user()['id'], $note, $id]);

    redirect_with('shipment_detail.php?id=' . $id, 'success', 'Paket berhasil dikonfirmasi sudah sampai.');
}

redirect_with('shipment_detail.php?id=' . $id, 'error', 'Aksi pengiriman tidak valid.');
