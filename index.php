<?php
session_start();

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: pages/dashboard_admin.php');
    } else {
        header('Location: pages/dashboard_kasir.php');
    }
} else {
    header('Location: login.php');
}
exit;
?>
