<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($action === 'update') {
        $id = $input['id'] ?? '';
        $harga = $input['harga'] ?? 0;
        $tv_ip = $input['tv_ip'] ?? '';

        // Get old price for history
        $stmt = $pdo->prepare("SELECT harga_per_jam FROM ps_units WHERE id = ?");
        $stmt->execute([$id]);
        $old_price = $stmt->fetchColumn();

        $stmt = $pdo->prepare("UPDATE ps_units SET harga_per_jam = ?, tv_ip = ? WHERE id = ?");
        $stmt->execute([$harga, $tv_ip, $id]);

        // Record history if price changed
        if ($old_price != $harga) {
            $stmt = $pdo->prepare("INSERT INTO price_history (ps_unit_id, harga_lama, harga_baru, diubah_oleh) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id, $old_price, $harga, $_SESSION['user_id']]);
        }

        echo json_encode(['success' => true, 'message' => 'Unit updated']);
    } elseif ($action === 'add') {
        $nama = $input['nama'] ?? '';
        $nomor = $input['nomor'] ?? '';
        $harga = $input['harga'] ?? 0;
        $tv_ip = $input['tv_ip'] ?? '';

        $stmt = $pdo->prepare("INSERT INTO ps_units (nama, nomor_unit, harga_per_jam, tv_ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama, $nomor, $harga, $tv_ip]);

        echo json_encode(['success' => true, 'message' => 'Unit added']);
    } elseif ($action === 'delete') {
        $id = $input['id'] ?? '';
        if (!$id) throw new Exception("ID unit diperlukan");

        // Check if unit is in use in active transactions
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE ps_unit_id = ? AND status = 'active'");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Unit tidak dapat dihapus karena sedang digunakan dalam sesi aktif.");
        }

        // Delete dependencies first (history)
        $stmt = $pdo->prepare("DELETE FROM price_history WHERE ps_unit_id = ?");
        $stmt->execute([$id]);

        $stmt = $pdo->prepare("DELETE FROM ps_units WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Unit berhasil dihapus']);
    } elseif ($action === 'history') {
        $stmt = $pdo->query("SELECT h.*, u.nama, u.nomor_unit 
                            FROM price_history h 
                            JOIN ps_units u ON h.ps_unit_id = u.id 
                            ORDER BY h.created_at DESC LIMIT 10");
        $history = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $history]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
