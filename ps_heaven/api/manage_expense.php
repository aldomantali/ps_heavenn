<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? 'list';

try {
    if ($action === 'list') {
        $stmt = $pdo->query("SELECT * FROM expenses ORDER BY tanggal DESC, created_at DESC LIMIT 50");
        $expenses = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $expenses]);
    } 
    elseif ($action === 'add') {
        $input = json_decode(file_get_contents('php://input'), true);
        $kategori = $input['kategori'] ?? '';
        $jumlah = $input['jumlah'] ?? 0;
        $keterangan = $input['keterangan'] ?? '';
        $tanggal = $input['tanggal'] ?? date('Y-m-d');

        if (!$kategori || !$jumlah) {
            throw new Exception("Data tidak lengkap");
        }

        $stmt = $pdo->prepare("INSERT INTO expenses (kategori, jumlah, keterangan, tanggal, admin_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$kategori, $jumlah, $keterangan, $tanggal, $_SESSION['user_id']]);

        echo json_encode(['success' => true, 'message' => 'Pengeluaran berhasil disimpan']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
