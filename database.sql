-- Database: ps_heaven

CREATE DATABASE IF NOT EXISTS ps_heaven;
USE ps_heaven;

-- 1. users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. ps_units
CREATE TABLE IF NOT EXISTS ps_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(50) NOT NULL, -- PS3/PS4/PS5
    nomor_unit INT NOT NULL,
    harga_per_jam DECIMAL(10,2) NOT NULL,
    status ENUM('available', 'playing', 'maintenance') DEFAULT 'available',
    tv_ip VARCHAR(15) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. transactions
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ps_unit_id INT NOT NULL,
    kasir_id INT NOT NULL,
    mulai_waktu DATETIME NOT NULL,
    selesai_waktu DATETIME DEFAULT NULL,
    durasi_menit INT DEFAULT NULL,
    total_harga DECIMAL(10,2) DEFAULT 0,
    status ENUM('active', 'selesai') DEFAULT 'active',
    catatan TEXT,
    FOREIGN KEY (ps_unit_id) REFERENCES ps_units(id),
    FOREIGN KEY (kasir_id) REFERENCES users(id)
);

-- 4. products
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    kategori ENUM('snack', 'minuman', 'mie') NOT NULL,
    harga_beli DECIMAL(10,2) NOT NULL,
    harga_jual DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    satuan VARCHAR(20) DEFAULT 'pcs',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. sales
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NULL,
    kasir_id INT NOT NULL,
    produk_id INT NOT NULL,
    qty INT NOT NULL,
    harga_satuan DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id),
    FOREIGN KEY (kasir_id) REFERENCES users(id),
    FOREIGN KEY (produk_id) REFERENCES products(id)
);

-- 6. expenses
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori ENUM('listrik', 'air', 'stok', 'lain-lain') NOT NULL,
    jumlah DECIMAL(10,2) NOT NULL,
    keterangan TEXT,
    tanggal DATE NOT NULL,
    admin_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id)
);

-- 7. price_history
CREATE TABLE IF NOT EXISTS price_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ps_unit_id INT NOT NULL,
    harga_lama DECIMAL(10,2) NOT NULL,
    harga_baru DECIMAL(10,2) NOT NULL,
    diubah_oleh INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ps_unit_id) REFERENCES ps_units(id),
    FOREIGN KEY (diubah_oleh) REFERENCES users(id)
);

-- Default Data
-- Password: password (verified hash)
INSERT INTO users (username, password, role, nama_lengkap) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Super Admin');

-- Insert Unit PS Lengkap (Sesuai Permintaan)
INSERT INTO ps_units (nama, nomor_unit, harga_per_jam, tv_ip) VALUES
('PS3', 1, 3000, '192.168.1.51'),
('PS3', 2, 3000, '192.168.1.52'),
('PS4', 1, 5000, '192.168.1.101'),
('PS4', 2, 5000, '192.168.1.102'),
('PS4', 3, 5000, '192.168.1.103'),
('PS4', 4, 5000, '192.168.1.104'),
('PS5', 1, 10000, '192.168.1.105'),
('PS5', 2, 10000, '192.168.1.106');

-- Password Kasir: kasir123
INSERT INTO users (username, password, role, nama_lengkap, status) 
VALUES ('kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 'Kasir Pertama', 'aktif');

INSERT INTO products (nama, kategori, harga_beli, harga_jual, stok, satuan) VALUES
('Taro Net', 'snack', 1500, 2500, 20, 'pcs'),
('Coca Cola 250ml', 'minuman', 3500, 5000, 15, 'botol'),
('Indomie Goreng', 'mie', 2500, 5000, 30, 'porsi');
