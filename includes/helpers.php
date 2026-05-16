<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(int $value): string
{
    return 'Rp ' . number_format($value, 0, ',', '.');
}

function shipment_status_label(string $status): string
{
    return match ($status) {
        'registered' => 'Terdaftar',
        'in_transit' => 'Dalam Pengiriman',
        'delivered' => 'Sudah Sampai',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function package_price(string $category): int
{
    return match ($category) {
        'dokumen' => 5000,
        'elektronik' => 12000,
        'pecah_belah' => 15000,
        'makanan' => 8000,
        'umum' => 7000,
        default => 0,
    };
}

function vehicle_options(): array
{
    return [
        'motor' => [
            'label' => 'Motor',
            'base_price' => 15000,
            'max_items' => 5,
            'max_weight_kg' => 25,
            'max_volume_m3' => 0.18,
            'max_length_cm' => 80,
            'max_width_cm' => 50,
            'max_height_cm' => 50,
        ],
        'mobil' => [
            'label' => 'Mobil',
            'base_price' => 75000,
            'max_items' => 30,
            'max_weight_kg' => 600,
            'max_volume_m3' => 6,
            'max_length_cm' => 250,
            'max_width_cm' => 160,
            'max_height_cm' => 160,
        ],
        'laut' => [
            'label' => 'Laut',
            'base_price' => 250000,
            'max_items' => 200,
            'max_weight_kg' => 5000,
            'max_volume_m3' => 50,
            'max_length_cm' => 600,
            'max_width_cm' => 240,
            'max_height_cm' => 240,
        ],
    ];
}

function vehicle_label(string $vehicleType): string
{
    return vehicle_options()[$vehicleType]['label'] ?? ucfirst($vehicleType);
}

function item_category_label(string $category): string
{
    return match ($category) {
        'dokumen' => 'Dokumen',
        'elektronik' => 'Elektronik',
        'pecah_belah' => 'Pecah Belah',
        'makanan' => 'Makanan',
        'umum' => 'Barang Umum',
        default => ucfirst(str_replace('_', ' ', $category)),
    };
}

function calculate_shipment_price(string $vehicleType, array $items): int
{
    $vehicle = vehicle_options()[$vehicleType] ?? null;

    if (!$vehicle) {
        return 0;
    }

    $price = $vehicle['base_price'];

    foreach ($items as $item) {
        $qty = max(1, (int) $item['quantity']);
        $volumeM3 = ((float) $item['length_cm'] * (float) $item['width_cm'] * (float) $item['height_cm'] / 1000000) * $qty;
        $weightKg = (float) $item['weight_kg'] * $qty;

        $price += package_price($item['category']) * $qty;
        $price += (int) ceil($volumeM3 * 20000);
        $price += (int) ceil($weightKg * 1200);
    }

    return max($price, $vehicle['base_price']);
}

function shipment_capacity_summary(array $items): array
{
    $summary = [
        'item_count' => 0,
        'total_weight_kg' => 0.0,
        'total_volume_m3' => 0.0,
    ];

    foreach ($items as $item) {
        $qty = max(1, (int) $item['quantity']);
        $summary['item_count'] += $qty;
        $summary['total_weight_kg'] += (float) $item['weight_kg'] * $qty;
        $summary['total_volume_m3'] += ((float) $item['length_cm'] * (float) $item['width_cm'] * (float) $item['height_cm'] / 1000000) * $qty;
    }

    return $summary;
}

function validate_vehicle_capacity(string $vehicleType, array $items): array
{
    $vehicle = vehicle_options()[$vehicleType] ?? null;

    if (!$vehicle) {
        return ['Kendaraan tidak valid.'];
    }

    $errors = [];
    $summary = shipment_capacity_summary($items);

    if ($summary['item_count'] > $vehicle['max_items']) {
        $errors[] = 'Jumlah barang melebihi kapasitas ' . $vehicle['label'] . '. Maksimal ' . $vehicle['max_items'] . ' barang.';
    }

    if ($summary['total_weight_kg'] > $vehicle['max_weight_kg']) {
        $errors[] = 'Total berat melebihi kapasitas ' . $vehicle['label'] . '. Maksimal ' . $vehicle['max_weight_kg'] . ' kg.';
    }

    if ($summary['total_volume_m3'] > $vehicle['max_volume_m3']) {
        $errors[] = 'Total volume melebihi kapasitas ' . $vehicle['label'] . '. Maksimal ' . $vehicle['max_volume_m3'] . ' m3.';
    }

    foreach ($items as $index => $item) {
        $row = $index + 1;
        if ((float) $item['length_cm'] > $vehicle['max_length_cm']) {
            $errors[] = "Panjang barang baris $row melebihi kapasitas " . $vehicle['label'] . '.';
        }
        if ((float) $item['width_cm'] > $vehicle['max_width_cm']) {
            $errors[] = "Lebar barang baris $row melebihi kapasitas " . $vehicle['label'] . '.';
        }
        if ((float) $item['height_cm'] > $vehicle['max_height_cm']) {
            $errors[] = "Tinggi barang baris $row melebihi kapasitas " . $vehicle['label'] . '.';
        }
    }

    return $errors;
}

function redirect_with(string $path, string $key, string $message): void
{
    $_SESSION[$key] = $message;
    header('Location: ' . $path);
    exit;
}

function flash(string $key): ?string
{
    if (!isset($_SESSION[$key])) {
        return null;
    }

    $message = $_SESSION[$key];
    unset($_SESSION[$key]);

    return $message;
}
