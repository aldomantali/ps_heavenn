<?php
header('Content-Type: application/json');
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? 'list';

try {
    if ($action === 'list') {
        if($_SESSION['role'] !== 'admin') throw new Exception("Unauthorized");
        $stmt = $pdo->query("SELECT id, username, role, nama_lengkap, status, created_at FROM users WHERE role = 'kasir' ORDER BY created_at DESC");
        $kasirs = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $kasirs]);
    } 
    elseif ($action === 'save') {
        if($_SESSION['role'] !== 'admin') throw new Exception("Unauthorized");
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? null;
        $username = $input['username'] ?? '';
        $nama_lengkap = $input['nama_lengkap'] ?? '';
        $password = $input['password'] ?? '';
        $status = $input['status'] ?? 'aktif';

        if ($id) {
            if ($password) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET username=?, nama_lengkap=?, password=?, status=? WHERE id=?");
                $stmt->execute([$username, $nama_lengkap, $hash, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username=?, nama_lengkap=?, status=? WHERE id=?");
                $stmt->execute([$username, $nama_lengkap, $status, $id]);
            }
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, nama_lengkap, password, role, status) VALUES (?, ?, ?, 'kasir', 'aktif')");
            $stmt->execute([$username, $nama_lengkap, $hash]);
        }
        echo json_encode(['success' => true, 'message' => 'Data kasir berhasil disimpan']);
    }
    elseif ($action === 'update_profile') {
        $input = json_decode(file_get_contents('php://input'), true);
        $nama_lengkap = $input['nama_lengkap'] ?? '';
        $password = $input['password'] ?? '';

        if ($password) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET nama_lengkap=?, password=? WHERE id=?");
            $stmt->execute([$nama_lengkap, $hash, $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nama_lengkap=? WHERE id=?");
            $stmt->execute([$nama_lengkap, $_SESSION['user_id']]);
        }
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        echo json_encode(['success' => true, 'message' => 'Profil berhasil diupdate']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
