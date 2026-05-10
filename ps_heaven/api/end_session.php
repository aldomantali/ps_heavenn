<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$transaction_id = $input['transaction_id'] ?? null;

if (!$transaction_id) {
    echo json_encode(['success' => false, 'message' => 'ID Transaksi tidak ada']);
    exit;
}

try {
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
    $stmt = $pdo->prepare("UPDATE transactions SET status = 'selesai', selesai_waktu = ? WHERE id = ?");
    $stmt->execute([date('Y-m-d H:i:s'), $transaction_id]);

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
