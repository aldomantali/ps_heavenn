<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? 'save';

try {
    if ($action === 'save') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? null;
        $nama = $input['nama'] ?? '';
        $kategori = $input['kategori'] ?? '';
        $harga_beli = $input['harga_beli'] ?? 0;
        $harga_jual = $input['harga_jual'] ?? 0;
        $stok = $input['stok'] ?? 0;
        $satuan = $input['satuan'] ?? 'pcs';

        if ($id) {
            $stmt = $pdo->prepare("UPDATE products SET nama=?, kategori=?, harga_beli=?, harga_jual=?, stok=?, satuan=? WHERE id=?");
            $stmt->execute([$nama, $kategori, $harga_beli, $harga_jual, $stok, $satuan, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (nama, kategori, harga_beli, harga_jual, stok, satuan) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $kategori, $harga_beli, $harga_jual, $stok, $satuan]);
        }
        echo json_encode(['success' => true, 'message' => 'Data produk berhasil disimpan']);
    }
    elseif ($action === 'delete') {
        $id = $_GET['id'] ?? null;
        if($id) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Produk berhasil dihapus']);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
