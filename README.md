# Ekspedisi Zaki

Aplikasi web sederhana tanpa framework untuk jasa ekspedisi. Role yang tersedia:

- Admin: mendaftarkan pengiriman, data pengirim, data penerima, kendaraan, daftar barang, dimensi, berat, dan biaya.
- Kurir: memulai pengiriman dan mengonfirmasi barang sudah sampai.

## Fitur

- Login admin dan kurir.
- Kendaraan pengiriman: motor, mobil, laut.
- Satu pengiriman dapat berisi beberapa barang.
- Validasi kapasitas kendaraan berdasarkan jumlah barang, berat, volume, dan dimensi maksimal.
- Tarif otomatis dari kendaraan, kategori barang, berat, dan volume.
- Harga penyesuaian manual untuk jarak jauh, akses sulit, tol, penyeberangan, atau kondisi khusus.
- Dashboard status pengiriman.

## Teknologi

- PHP native
- MySQL
- Docker Compose
- HTML/CSS tanpa framework

## Cara Running Dengan Docker

Pastikan Docker Desktop sudah aktif, lalu jalankan dari folder project:

```bash
docker compose up -d --build
```

Buka aplikasi:

```text
http://localhost:8080
```

Siapkan akun awal dengan membuka:

```text
http://localhost:8080/install.php
```

Lalu login di:

```text
http://localhost:8080/login.php
```

## Akun Awal

- Admin: `admin` / `admin123`
- Kurir: `kurir` / `kurir123`

## Database

MySQL berjalan di container `db`:

- Host dari aplikasi: `db`
- Host dari komputer lokal: `localhost`
- Port: `3306`
- Database: `ekspedisi_zaki`
- User: `root`
- Password: `password`

File schema otomatis dijalankan saat container database pertama kali dibuat:

```text
schema.sql
```

Jika sebelumnya sudah pernah menjalankan Docker dan ingin memakai schema terbaru, reset volume database:

```bash
docker compose down -v
docker compose up -d --build
```

## Kapasitas Kendaraan

- Motor: maksimal 5 barang, 25 kg, 0.18 m3.
- Mobil: maksimal 30 barang, 600 kg, 6 m3.
- Laut: maksimal 200 barang, 5000 kg, 50 m3.

Kapasitas dan tarif dapat diubah di `includes/helpers.php`.

## Perintah Docker Berguna

```bash
docker compose ps
docker compose logs -f web
docker compose logs -f db
docker compose down
```
