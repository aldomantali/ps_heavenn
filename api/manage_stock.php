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
        $id = $_POST['id'] ?? null;
        $nama = $_POST['nama'] ?? '';
        $kategori = $_POST['kategori'] ?? '';
        $harga_beli = $_POST['harga_beli'] ?? 0;
        $harga_jual = $_POST['harga_jual'] ?? 0;
        $stok = $_POST['stok'] ?? 0;
        $satuan = $_POST['satuan'] ?? 'pcs';
        $gambar = $_POST['existing_gambar'] ?? null;

        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
            $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
            $filename = 'prod_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_dir = '../assets/img/products/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $filename)) {
                $gambar = 'assets/img/products/' . $filename;
            }
        }

        if ($id) {
            $stmt = $pdo->prepare("UPDATE products SET nama=?, kategori=?, harga_beli=?, harga_jual=?, stok=?, satuan=?, gambar=? WHERE id=?");
            $stmt->execute([$nama, $kategori, $harga_beli, $harga_jual, $stok, $satuan, $gambar, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (nama, kategori, harga_beli, harga_jual, stok, satuan, gambar) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $kategori, $harga_beli, $harga_jual, $stok, $satuan, $gambar]);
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
