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
        $stmt = $pdo->query("SELECT id, username, role, nama_lengkap, status, foto, wilayah, created_at FROM users WHERE role = 'kasir' ORDER BY created_at DESC");
        $kasirs = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $kasirs]);
    } 
    elseif ($action === 'save') {
        if($_SESSION['role'] !== 'admin') throw new Exception("Unauthorized");
        
        // Handle multipart/form-data for file upload
        $id = $_POST['id'] ?? null;
        $username = $_POST['username'] ?? '';
        $nama_lengkap = $_POST['nama_lengkap'] ?? '';
        $password = $_POST['password'] ?? '';
        $status = $_POST['status'] ?? 'aktif';
        $wilayah = $_POST['wilayah'] ?? '';
        $foto = $_POST['existing_foto'] ?? null;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_dir = '../assets/img/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $filename)) {
                $foto = 'assets/img/profiles/' . $filename;
            }
        }

        if ($id) {
            if ($password) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET username=?, nama_lengkap=?, password=?, status=?, foto=?, wilayah=? WHERE id=?");
                $stmt->execute([$username, $nama_lengkap, $hash, $status, $foto, $wilayah, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username=?, nama_lengkap=?, status=?, foto=?, wilayah=? WHERE id=?");
                $stmt->execute([$username, $nama_lengkap, $status, $foto, $wilayah, $id]);
            }
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, nama_lengkap, password, role, status, foto, wilayah) VALUES (?, ?, ?, 'kasir', 'aktif', ?, ?)");
            $stmt->execute([$username, $nama_lengkap, $hash, $foto, $wilayah]);
        }
        echo json_encode(['success' => true, 'message' => 'Data kasir berhasil disimpan']);
    }
    elseif ($action === 'update_profile') {
        $id = $_SESSION['user_id'];
        $nama_lengkap = $_POST['nama_lengkap'] ?? '';
        $password = $_POST['password'] ?? '';
        $wilayah = $_POST['wilayah'] ?? '';
        $foto = $_POST['existing_foto'] ?? null;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_dir = '../assets/img/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $filename)) {
                $foto = 'assets/img/profiles/' . $filename;
            }
        }

        if ($password) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET nama_lengkap=?, password=?, wilayah=?, foto=? WHERE id=?");
            $stmt->execute([$nama_lengkap, $hash, $wilayah, $foto, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nama_lengkap=?, wilayah=?, foto=? WHERE id=?");
            $stmt->execute([$nama_lengkap, $wilayah, $foto, $id]);
        }
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        $_SESSION['foto'] = $foto;
        echo json_encode(['success' => true, 'message' => 'Profil berhasil diupdate']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
