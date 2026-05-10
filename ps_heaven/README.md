# PlayStation Heaven Management System

Sistem manajemen penyewaan PlayStation modern dengan kontrol IoT (ESP32), manajemen stok, dan laporan keuangan.

## Fitur Utama
- **Dashboard Admin**: Metrik real-time, grafik pendapatan (Chart.js), dan pantauan transaksi.
- **Dashboard Kasir**: Kontrol unit PS, timer real-time, dan sistem billing otomatis.
- **Manajemen Stok**: Inventaris produk (snack/minuman) dengan peringatan stok rendah.
- **Kontrol IoT**: Otomatisasi on/off TV via ESP32 (REST API).
- **Laporan Keuangan**: Filter periode dan export ke Excel (.xlsx).
- **Role-based Access**: Admin & Kasir.

## Persyaratan Sistem
- PHP 8.0+
- MySQL 8.0+
- Composer (untuk export Excel)
- Web Server (Apache/Nginx/XAMPP)

## Setup & Instalasi

1. **Database**:
   - Import file `database.sql` ke MySQL Anda.
   - Konfigurasi koneksi di `config/db.php`.

2. **Dependencies**:
   - Jalankan `composer install` di root folder untuk menginstal PhpSpreadsheet.

3. **IoT (Optional)**:
   - Pastikan ESP32 terhubung ke jaringan yang sama.
   - Masukkan IP address ESP32 pada menu **Harga PS** di Dashboard Admin.
   - ESP32 harus memiliki endpoint: `GET /tv?action=on` dan `GET /tv?action=off`.

4. **Akses Login (Default)**:
   - **Username**: `admin`
   - **Password**: `admin123`

## Struktur Folder
- `api/`: Endpoint AJAX (return JSON).
- `assets/`: File statis (CSS, JS, Images).
- `config/`: Konfigurasi database.
- `export/`: Script export Excel.
- `includes/`: Layout modular (header, sidebar, footer).
- `pages/`: Halaman aplikasi utama.

## Keamanan
- Password di-hash menggunakan `bcrypt`.
- Prepared Statements (PDO) untuk mencegah SQL Injection.
- Sanitasi input dan output (XSS protection).
- Kontrol akses berbasis session dan role.

---
Dikembangkan oleh Senior Full-Stack Developer.
