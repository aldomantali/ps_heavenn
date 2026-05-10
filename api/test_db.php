<?php
require_once '../config/db.php';
try {
    $units = $pdo->query("SELECT COUNT(*) as count FROM ps_units")->fetch();
    $prods = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch();
    echo json_encode(['units' => $units['count'], 'products' => $prods['count']]);
} catch (Exception $e) {
    echo $e->getMessage();
}
