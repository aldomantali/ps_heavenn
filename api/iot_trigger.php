<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? ''; // 'on' atau 'off'
$tv_ip = $input['tv_ip'] ?? '';

if (!$action || !$tv_ip) {
    echo json_encode(['success' => false, 'message' => 'Data IoT tidak lengkap']);
    exit;
}

$url = "http://{$tv_ip}/tv?action={$action}";

// Simulasi atau eksekusi trigger IoT
// Gunakan cURL dengan timeout pendek agar tidak memblock proses utama
try {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3); // Timeout 3 detik
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Tetap return success:true meskipun ESP32 gagal merespons agar transaksi tidak gantung
    // Catat log jika perlu
    echo json_encode([
        'success' => true,
        'message' => ($http_code == 200) ? "IoT Trigger Success" : "IoT Trigger Sent (No Response from ESP32)",
        'iot_status' => $http_code
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => true, 'message' => 'IoT Error (Skipped): ' . $e->getMessage()]);
}
?>
