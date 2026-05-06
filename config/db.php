<?php
/**
 * Configuration for Database Connection
 */

$host = 'localhost';
$db   = 'ps_heaven';
$user = 'root';
$pass = ''; // Ubah sesuai konfigurasi MySQL Anda
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Di lingkungan produksi, jangan tampilkan pesan error detail
    // throw new \PDOException($e->getMessage(), (int)$e->getCode());
    die("Koneksi Database Gagal: " . $e->getMessage());
}

/**
 * Fungsi helper untuk sanitasi output
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?>
