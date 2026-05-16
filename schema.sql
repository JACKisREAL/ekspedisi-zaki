CREATE DATABASE IF NOT EXISTS ekspedisi_zaki
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ekspedisi_zaki;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kurir') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shipments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tracking_code VARCHAR(30) NOT NULL UNIQUE,
    sender_name VARCHAR(120) NOT NULL,
    sender_phone VARCHAR(30) NOT NULL,
    sender_address TEXT NOT NULL,
    receiver_name VARCHAR(120) NOT NULL,
    receiver_phone VARCHAR(30) NOT NULL,
    receiver_address TEXT NOT NULL,
    vehicle_type ENUM('motor', 'mobil', 'laut') NOT NULL,
    item_count INT UNSIGNED NOT NULL,
    total_weight_kg DECIMAL(10,2) NOT NULL,
    total_volume_m3 DECIMAL(10,3) NOT NULL,
    base_price INT UNSIGNED NOT NULL,
    additional_price INT UNSIGNED NOT NULL DEFAULT 0,
    price INT UNSIGNED NOT NULL,
    status ENUM('registered', 'in_transit', 'delivered') NOT NULL DEFAULT 'registered',
    admin_id INT UNSIGNED NOT NULL,
    courier_id INT UNSIGNED NULL,
    delivered_at DATETIME NULL,
    delivery_note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_shipments_admin FOREIGN KEY (admin_id) REFERENCES users(id),
    CONSTRAINT fk_shipments_courier FOREIGN KEY (courier_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shipment_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shipment_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(140) NOT NULL,
    category ENUM('dokumen', 'elektronik', 'pecah_belah', 'makanan', 'umum') NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    length_cm DECIMAL(10,2) NOT NULL,
    width_cm DECIMAL(10,2) NOT NULL,
    height_cm DECIMAL(10,2) NOT NULL,
    weight_kg DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_shipment_items_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE CASCADE
) ENGINE=InnoDB;
