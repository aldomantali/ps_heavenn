<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$transaction_id = $input['transaction_id'] ?? $input['trx_id'] ?? null;
$metode_pembayaran = $input['metode_pembayaran'] ?? 'cash';
$nomor_hp = $input['nomor_hp'] ?? null;
$action = $_GET['action'] ?? 'finish';

if (!$transaction_id) {
    echo json_encode(['success' => false, 'message' => 'ID Transaksi tidak ada']);
    exit;
}

try {
    // Migration: Add columns if they don't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM transactions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('nomor_hp', $columns)) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN nomor_hp VARCHAR(20) DEFAULT NULL");
    }
    if (!in_array('metode_pembayaran', $columns)) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN metode_pembayaran ENUM('cash', 'qris') DEFAULT 'cash'");
    }

    if ($action === 'cancel') {
        $pdo->beginTransaction();
        
        // Ambil data transaksi untuk unit ID
        $stmt = $pdo->prepare("SELECT ps_unit_id FROM transactions WHERE id = ?");
        $stmt->execute([$transaction_id]);
        $unit_id = $stmt->fetchColumn();

        if ($unit_id) {
            // Hapus penjualan yang mungkin sudah di link
            $stmt = $pdo->prepare("DELETE FROM sales WHERE transaction_id = ?");
            $stmt->execute([$transaction_id]);

            // Hapus transaksi
            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
            $stmt->execute([$transaction_id]);

            // Set unit jadi available
            $stmt = $pdo->prepare("UPDATE ps_units SET status = 'available' WHERE id = ?");
            $stmt->execute([$unit_id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Sesi berhasil dibatalkan']);
        exit;
    }

    $pdo->beginTransaction();

    // Ambil data transaksi
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
    $stmt->execute([$transaction_id]);
    $trx = $stmt->fetch();

    if (!$trx || $trx['status'] === 'selesai') {
        echo json_encode(['success' => false, 'message' => 'Transaksi tidak valid']);
        exit;
    }

    // Update status transaksi
    $stmt = $pdo->prepare("UPDATE transactions SET status = 'selesai', selesai_waktu = ?, metode_pembayaran = ?, nomor_hp = ? WHERE id = ?");
    $stmt->execute([date('Y-m-d H:i:s'), $metode_pembayaran, $nomor_hp, $transaction_id]);

    // Update status unit
    $stmt = $pdo->prepare("UPDATE ps_units SET status = 'available' WHERE id = ?");
    $stmt->execute([$trx['ps_unit_id']]);

    // Ambil info TV IP untuk IoT trigger
    $stmt = $pdo->prepare("SELECT tv_ip FROM ps_units WHERE id = ?");
    $stmt->execute([$trx['ps_unit_id']]);
    $unit = $stmt->fetch();

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Sesi selesai',
        'data' => [
            'tv_ip' => $unit['tv_ip']
        ]
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
