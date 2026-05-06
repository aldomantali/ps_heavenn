<?php
session_start();
require_once 'config/db.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: pages/dashboard_admin.php');
    } else {
        header('Location: pages/dashboard_kasir.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'aktif'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Login sukses
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: pages/dashboard_admin.php');
            } else {
                header('Location: pages/dashboard_kasir.php');
            }
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        $error = 'Silakan isi username dan password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PlayStation Heaven</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #020617;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            margin: 0;
        }
        .login-card {
            background-color: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 32px;
            padding: 48px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .login-logo-container {
            width: 72px;
            height: 72px;
            background: #2563eb;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.3);
        }
        .form-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            font-weight: 700;
            color: #94a3b8;
        }
        .form-control {
            background-color: #020617;
            border: 1px solid #1e293b;
            color: white;
            border-radius: 16px;
            padding: 14px 18px;
            font-size: 0.95rem;
        }
        .form-control:focus {
            background-color: #020617;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            color: white;
        }
        .btn-primary {
            background-color: #3b82f6;
            border: none;
            border-radius: 16px;
            padding: 14px;
            font-weight: 700;
            letter-spacing: 0.05em;
            transition: all 0.3s;
            margin-top: 10px;
        }
        .btn-primary:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(59, 130, 246, 0.4);
        }
        .login-title {
            color: white;
            text-align: center;
            margin-bottom: 8px;
            font-weight: 800;
            font-size: 1.5rem;
            letter-spacing: -0.02em;
        }
        .alert {
            border-radius: 16px;
            background: rgba(244, 63, 94, 0.1);
            border: 1px solid rgba(244, 63, 94, 0.2);
            color: #fb7185;
            padding: 12px;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo-container">
            <i class="bi bi-controller fs-1 text-white"></i>
        </div>
        <h3 class="login-title">PS HEAVEN</h3>
        <p class="text-white-50 text-center small mb-4">Sophisticated Management System</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger text-center mb-4"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="mb-4">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="admin" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 uppercase">SIGN IN</button>
        </form>
    </div>
</body>
</html>
