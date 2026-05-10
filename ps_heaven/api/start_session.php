<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$unit_id = $input['unit_id'] ?? null;
$duration = $input['duration'] ?? null; // dalam menit

if (!$unit_id || !$duration) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Cek status unit
    $stmt = $pdo->prepare("SELECT * FROM ps_units WHERE id = ?");
    $stmt->execute([$unit_id]);
    $unit = $stmt->fetch();

    if (!$unit || $unit['status'] !== 'available') {
        echo json_encode(['success' => false, 'message' => 'Unit tidak tersedia']);
        exit;
    }

    $harga_per_menit = $unit['harga_per_jam'] / 60;
    $total_harga = $harga_per_menit * $duration;
    $mulai_waktu = date('Y-m-d H:i:s');
    $selesai_waktu = date('Y-m-d H:i:s', strtotime("+$duration minutes"));

    // Simpan transaksi
    $stmt = $pdo->prepare("INSERT INTO transactions (ps_unit_id, kasir_id, mulai_waktu, selesai_waktu, durasi_menit, total_harga, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$unit_id, $_SESSION['user_id'], $mulai_waktu, $selesai_waktu, $duration, $total_harga]);
    
    // Update status unit
    $stmt = $pdo->prepare("UPDATE ps_units SET status = 'playing' WHERE id = ?");
    $stmt->execute([$unit_id]);

    $pdo->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Sesi dimulai',
        'data' => [
            'unit_id' => $unit_id,
            'tv_ip' => $unit['tv_ip']
        ]
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
