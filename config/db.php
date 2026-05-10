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
    
    // Auto migration (Safe way to handle existing columns)
    $migrations = [
        "ALTER TABLE users ADD COLUMN foto VARCHAR(255) DEFAULT NULL AFTER status",
        "ALTER TABLE users ADD COLUMN wilayah VARCHAR(100) DEFAULT NULL AFTER foto",
        "ALTER TABLE products ADD COLUMN gambar VARCHAR(255) DEFAULT NULL AFTER satuan"
    ];

    foreach ($migrations as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Ignore error if column already exists (Error 1060 in MySQL)
            if ($e->getCode() != '42S21' && strpos($e->getMessage(), 'Duplicate column name') === false) {
                // For other errors, we might want to know, but let's not die here
            }
        }
    }
    
    // Try to update kategori enum
    try {
        $pdo->exec("ALTER TABLE products MODIFY COLUMN kategori ENUM('snack', 'minuman', 'makanan', 'mie') NOT NULL");
    } catch(Exception $ex) {}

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
