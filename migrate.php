<?php
require_once __DIR__ . '/config/db.php';

try {
    // Add columns to users table
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS foto VARCHAR(255) DEFAULT NULL AFTER status");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS wilayah VARCHAR(100) DEFAULT NULL AFTER foto");

    // Add column to products table
    $pdo->exec("ALTER TABLE products ADD COLUMN IF NOT EXISTS gambar VARCHAR(255) DEFAULT NULL AFTER satuan");
    
    // Update ENUM for kategori in products
    // Note: SQLite doesn't support ALTER TABLE MODIFY, but if using MySQL/MariaDB:
    try {
        $pdo->exec("ALTER TABLE products MODIFY COLUMN kategori ENUM('snack', 'minuman', 'makanan', 'mie') NOT NULL");
    } catch (Exception $e) {
        // Fallback for different DB versions or if it fails
        echo "Note: Could not modify ENUM (might be SQLite or already updated): " . $e->getMessage() . "\n";
    }

    echo "Database migration successful!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
unlink(__FILE__); // Self-delete after run
