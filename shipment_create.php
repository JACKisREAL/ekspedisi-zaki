<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

require_role('admin');

$errors = [];
$vehicles = vehicle_options();
$selectedVehicle = $_POST['vehicle_type'] ?? 'motor';
$selectedVehicleBasePrice = $vehicles[$selectedVehicle]['base_price'] ?? $vehicles['motor']['base_price'];
$values = [
    'sender_name' => '',
    'sender_phone' => '',
    'sender_address' => '',
    'receiver_name' => '',
    'receiver_phone' => '',
    'receiver_address' => '',
    'vehicle_type' => 'motor',
    'additional_price' => '0',
];
$items = [
    [
        'item_name' => '',
        'category' => 'umum',
        'quantity' => 1,
        'length_cm' => '',
        'width_cm' => '',
        'height_cm' => '',
        'weight_kg' => '',
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        $values[$key] = trim($_POST[$key] ?? $default);
    }

    $postedItems = $_POST['items'] ?? [];
    $items = [];

    foreach ($postedItems as $item) {
        $normalized = [
            'item_name' => trim($item['item_name'] ?? ''),
            'category' => trim($item['category'] ?? 'umum'),
            'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
            'length_cm' => (float) ($item['length_cm'] ?? 0),
            'width_cm' => (float) ($item['width_cm'] ?? 0),
            'height_cm' => (float) ($item['height_cm'] ?? 0),
            'weight_kg' => (float) ($item['weight_kg'] ?? 0),
        ];

        $hasAnyValue = $normalized['item_name'] !== ''
            || $normalized['length_cm'] > 0
            || $normalized['width_cm'] > 0
            || $normalized['height_cm'] > 0
            || $normalized['weight_kg'] > 0;

        if ($hasAnyValue) {
            $items[] = $normalized;
        }
    }

    foreach (['sender_name', 'sender_phone', 'sender_address', 'receiver_name', 'receiver_phone', 'receiver_address'] as $field) {
        if ($values[$field] === '') {
            $errors[] = 'Semua data pengirim dan penerima wajib diisi.';
            break;
        }
    }

    if (!isset($vehicles[$values['vehicle_type']])) {
        $errors[] = 'Jenis kendaraan tidak valid.';
    }

    $additionalPrice = max(0, (int) preg_replace('/\D+/', '', $values['additional_price']));

    if (!$items) {
        $errors[] = 'Minimal harus ada satu barang.';
    }

    foreach ($items as $index => $item) {
        $row = $index + 1;
        if ($item['item_name'] === '') {
            $errors[] = "Nama barang baris $row wajib diisi.";
        }
        if (!in_array($item['category'], ['dokumen', 'elektronik', 'pecah_belah', 'makanan', 'umum'], true)) {
            $errors[] = "Kategori barang baris $row tidak valid.";
        }
        if ($item['length_cm'] <= 0 || $item['width_cm'] <= 0 || $item['height_cm'] <= 0 || $item['weight_kg'] <= 0) {
            $errors[] = "Dimensi dan berat barang baris $row wajib lebih dari 0.";
        }
    }

    if (!$errors) {
        $errors = array_merge($errors, validate_vehicle_capacity($values['vehicle_type'], $items));
    }

    if (!$errors) {
        $trackingCode = 'EZ' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $summary = shipment_capacity_summary($items);
        $basePrice = calculate_shipment_price($values['vehicle_type'], $items);
        $price = $basePrice + $additionalPrice;
        $pdo = db();

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO shipments (
                    tracking_code, sender_name, sender_phone, sender_address,
                    receiver_name, receiver_phone, receiver_address,
                    vehicle_type, item_count, total_weight_kg, total_volume_m3,
                    base_price, additional_price, price, admin_id
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $trackingCode,
                $values['sender_name'],
                $values['sender_phone'],
                $values['sender_address'],
                $values['receiver_name'],
                $values['receiver_phone'],
                $values['receiver_address'],
                $values['vehicle_type'],
                $summary['item_count'],
                $summary['total_weight_kg'],
                $summary['total_volume_m3'],
                $basePrice,
                $additionalPrice,
                $price,
                current_user()['id'],
            ]);

            $shipmentId = (int) $pdo->lastInsertId();
            $itemStmt = $pdo->prepare(
                'INSERT INTO shipment_items (
                    shipment_id, item_name, category, quantity,
                    length_cm, width_cm, height_cm, weight_kg
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($items as $item) {
                $itemStmt->execute([
                    $shipmentId,
                    $item['item_name'],
                    $item['category'],
                    $item['quantity'],
                    $item['length_cm'],
                    $item['width_cm'],
                    $item['height_cm'],
                    $item['weight_kg'],
                ]);
            }

            $pdo->commit();
            redirect_with('dashboard.php', 'success', 'Pengiriman berhasil didaftarkan dengan nomor resi ' . $trackingCode . '.');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            $errors[] = 'Data gagal disimpan: ' . $exception->getMessage();
        }
    }
}

render_header('Input Paket');
?>
<section class="hero compact">
    <div>
        <p class="eyebrow">Registrasi Barang</p>
        <h1>Input pengirim, tujuan, kendaraan, dan beberapa barang sekaligus.</h1>
    </div>
</section>

<?php foreach ($errors as $error): ?>
    <div class="alert danger"><?= e($error) ?></div>
<?php endforeach; ?>

<form method="post" class="panel form-grid" id="shipmentForm">
    <section>
        <h2>Data Pengirim</h2>
        <label>
            Nama Pengirim
            <input type="text" name="sender_name" value="<?= e($values['sender_name']) ?>" required>
        </label>
        <label>
            No. Telepon Pengirim
            <input type="text" name="sender_phone" value="<?= e($values['sender_phone']) ?>" required>
        </label>
        <label>
            Alamat Pengirim
            <textarea name="sender_address" rows="4" required><?= e($values['sender_address']) ?></textarea>
        </label>
    </section>

    <section>
        <h2>Data Penerima</h2>
        <label>
            Nama Penerima
            <input type="text" name="receiver_name" value="<?= e($values['receiver_name']) ?>" required>
        </label>
        <label>
            No. Telepon Penerima
            <input type="text" name="receiver_phone" value="<?= e($values['receiver_phone']) ?>" required>
        </label>
        <label>
            Alamat Tujuan
            <textarea name="receiver_address" rows="4" required><?= e($values['receiver_address']) ?></textarea>
        </label>
    </section>

    <section class="full-row">
        <h2>Kendaraan</h2>
        <div class="pricing-options">
            <?php foreach ($vehicles as $key => $vehicle): ?>
                <label class="price-card">
                    <input type="radio" name="vehicle_type" value="<?= e($key) ?>" data-base-price="<?= (int) $vehicle['base_price'] ?>" <?= $values['vehicle_type'] === $key ? 'checked' : '' ?>>
                    <span><?= e($vehicle['label']) ?></span>
                    <strong><?= rupiah((int) $vehicle['base_price']) ?></strong>
                    <small>Maks <?= e((string) $vehicle['max_items']) ?> barang, <?= e((string) $vehicle['max_weight_kg']) ?> kg, <?= e((string) $vehicle['max_volume_m3']) ?> m3</small>
                </label>
            <?php endforeach; ?>
        </div>

    </section>

    <section class="full-row price-section">
        <h2>Harga Pengiriman</h2>
        <div class="price-adjustment prominent">
            <label>
                Base Harga Kendaraan
                <input type="text" id="vehicleBasePrice" value="<?= e(rupiah((int) $selectedVehicleBasePrice)) ?>" readonly>
            </label>
            <label>
                Harga Penyesuaian
                <input type="number" name="additional_price" min="0" step="1000" value="<?= e((string) $values['additional_price']) ?>" placeholder="0">
            </label>
            <p class="muted">Harga penyesuaian diinput manual oleh admin untuk jarak jauh, akses sulit, tol, penyeberangan, atau kondisi khusus.</p>
        </div>
    </section>

    <section class="full-row">
        <div class="panel-head inline-head">
            <h2>Daftar Barang</h2>
            <button class="button secondary" type="button" id="addItem">+ Tambah Barang</button>
        </div>

        <div class="item-list" id="itemList">
            <?php foreach ($items as $index => $item): ?>
                <div class="item-row">
                    <label>
                        Nama Barang
                        <input type="text" name="items[<?= $index ?>][item_name]" value="<?= e((string) $item['item_name']) ?>" required>
                    </label>
                    <label>
                        Kategori
                        <select name="items[<?= $index ?>][category]" required>
                            <?php foreach (['umum', 'dokumen', 'elektronik', 'pecah_belah', 'makanan'] as $category): ?>
                                <option value="<?= e($category) ?>" <?= $item['category'] === $category ? 'selected' : '' ?>><?= e(item_category_label($category)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Qty
                        <input type="number" name="items[<?= $index ?>][quantity]" min="1" value="<?= e((string) $item['quantity']) ?>" required>
                    </label>
                    <label>
                        P x L x T (cm)
                        <div class="dimension-inputs">
                            <input type="number" step="0.01" min="0.01" name="items[<?= $index ?>][length_cm]" value="<?= e((string) $item['length_cm']) ?>" placeholder="P" required>
                            <input type="number" step="0.01" min="0.01" name="items[<?= $index ?>][width_cm]" value="<?= e((string) $item['width_cm']) ?>" placeholder="L" required>
                            <input type="number" step="0.01" min="0.01" name="items[<?= $index ?>][height_cm]" value="<?= e((string) $item['height_cm']) ?>" placeholder="T" required>
                        </div>
                    </label>
                    <label>
                        Berat / pcs (kg)
                        <input type="number" step="0.01" min="0.01" name="items[<?= $index ?>][weight_kg]" value="<?= e((string) $item['weight_kg']) ?>" required>
                    </label>
                    <button class="icon-button remove-item" type="button" aria-label="Hapus barang">x</button>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="actions">
            <a class="button secondary" href="dashboard.php">Batal</a>
            <button class="button" type="submit">Simpan Pengiriman</button>
        </div>
    </section>
</form>

<script>
const itemList = document.querySelector('#itemList');
const addButton = document.querySelector('#addItem');
const vehicleBasePrice = document.querySelector('#vehicleBasePrice');

function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(value).replace(/\s/g, ' ');
}

function refreshVehicleBasePrice() {
    const selectedVehicle = document.querySelector('input[name="vehicle_type"]:checked');
    vehicleBasePrice.value = formatRupiah(Number(selectedVehicle.dataset.basePrice || 0));
}

function refreshRemoveButtons() {
    document.querySelectorAll('.remove-item').forEach((button) => {
        button.disabled = document.querySelectorAll('.item-row').length <= 1;
    });
}

addButton.addEventListener('click', () => {
    const index = document.querySelectorAll('.item-row').length;
    const row = document.querySelector('.item-row').cloneNode(true);

    row.querySelectorAll('input, select').forEach((field) => {
        field.name = field.name.replace(/items\[\d+\]/, `items[${index}]`);
        if (field.tagName === 'SELECT') {
            field.value = 'umum';
        } else if (field.type === 'number' && field.name.includes('[quantity]')) {
            field.value = '1';
        } else {
            field.value = '';
        }
    });

    itemList.appendChild(row);
    refreshRemoveButtons();
});

itemList.addEventListener('click', (event) => {
    if (!event.target.classList.contains('remove-item')) {
        return;
    }

    if (document.querySelectorAll('.item-row').length > 1) {
        event.target.closest('.item-row').remove();
        refreshRemoveButtons();
    }
});

refreshRemoveButtons();
document.querySelectorAll('input[name="vehicle_type"]').forEach((input) => {
    input.addEventListener('change', refreshVehicleBasePrice);
});
refreshVehicleBasePrice();
</script>
<?php render_footer(); ?>
