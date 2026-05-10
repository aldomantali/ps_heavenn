<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$search = $_GET['search'] ?? '';
$kategori = $_GET['kategori'] ?? 'semua';

try {
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];

    if ($search) {
        $sql .= " AND nama LIKE ?";
        $params[] = "%$search%";
    }

    if ($kategori !== 'semua') {
        $sql .= " AND kategori = ?";
        $params[] = $kategori;
    }

    $sql .= " ORDER BY nama ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $products]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
