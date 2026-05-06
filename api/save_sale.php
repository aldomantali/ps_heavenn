<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$items = $input['items'] ?? [];
$transaction_id = $input['transaction_id'] ?? null;

if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
    exit;
}

try {
    // Migration: Add columns if they don't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM sales");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('customer_info', $columns)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN customer_info VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('metode_pembayaran', $columns)) {
        $pdo->exec("ALTER TABLE sales ADD COLUMN metode_pembayaran ENUM('cash', 'qris') DEFAULT 'cash'");
    }

    $pdo->beginTransaction();

    foreach ($items as $item) {
        $produk_id = $item['id'];
        $qty = $item['qty'];
        $harga_satuan = $item['harga_jual'];
        $subtotal = $qty * $harga_satuan;
        $customer_info = $input['customer_info'] ?? null;
        $metode_pembayaran = $input['metode_pembayaran'] ?? 'cash';

        // Cek stok
        $stmt = $pdo->prepare("SELECT stok FROM products WHERE id = ?");
        $stmt->execute([$produk_id]);
        $prod = $stmt->fetch();

        if (!$prod || $prod['stok'] < $qty) {
            throw new Exception("Stok tidak mencukupi untuk item " . $item['nama']);
        }

        // Simpan penjualan
        $stmt = $pdo->prepare("INSERT INTO sales (kasir_id, produk_id, qty, harga_satuan, subtotal, transaction_id, customer_info, metode_pembayaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $produk_id, $qty, $harga_satuan, $subtotal, $transaction_id, $customer_info, $metode_pembayaran]);

        // Kurangi stok
        $stmt = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
        $stmt->execute([$qty, $produk_id]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Penjualan berhasil disimpan']);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
