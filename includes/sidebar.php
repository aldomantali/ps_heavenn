<div class="sidebar d-flex flex-column flex-shrink-0 p-3 text-white">
    <div class="p-3 mb-3 d-flex align-items-center gap-3">
        <div class="sidebar-logo-container bg-primary d-flex align-items-center justify-content-center rounded-3" style="width: 42px; height: 42px; box-shadow: 0 0 20px rgba(59, 130, 246, 0.4);">
            <i class="bi bi-controller fs-4 text-white"></i>
        </div>
        <span class="fs-5 fw-bold tracking-tight text-white">PS HEAVEN</span>
    </div>
    
    <nav class="flex-1 space-y-1">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="dashboard_admin.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard_admin.php' ? 'active' : ''; ?>">
                <i class="bi bi-grid-fill me-2"></i> Dashboard Admin
            </a>
            <a href="manajemen_kasir.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manajemen_kasir.php' ? 'active' : ''; ?>">
                <i class="bi bi-people-fill me-2"></i> Manajemen Kasir
            </a>
            <a href="stok.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'stok.php' ? 'active' : ''; ?>">
                <i class="bi bi-box-seam-fill me-2"></i> Stok Produk
            </a>
            <a href="laporan.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-bar-graph-fill me-2"></i> Laporan Keuangan
            </a>
            <a href="harga_ps.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'harga_ps.php' ? 'active' : ''; ?>">
                <i class="bi bi-cpu-fill me-2"></i> Harga & Unit PS
            </a>
        <?php else: ?>
            <a href="dashboard_kasir.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard_kasir.php' ? 'active' : ''; ?>">
                <i class="bi bi-house-door-fill me-2"></i> Dashboard Kasir
            </a>
            <a href="transaksi.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'transaksi.php' ? 'active' : ''; ?>">
                <i class="bi bi-cart-fill me-2"></i> Transaksi
            </a>
        <?php endif; ?>
    </nav>

    <div class="mt-auto pt-3 border-top border-secondary border-opacity-25">
        <div class="user-pill d-flex align-items-center gap-3 bg-white bg-opacity-5 p-3 rounded-4">
            <div class="avatar bg-secondary bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center overflow-hidden" style="width: 38px; height: 38px; border: 1px solid rgba(255,255,255,0.1);">
                <?php if (isset($_SESSION['foto']) && $_SESSION['foto']): ?>
                    <img src="../<?php echo $_SESSION['foto']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <i class="bi bi-person-fill text-white-50"></i>
                <?php endif; ?>
            </div>
            <div class="overflow-hidden">
                <p class="small fw-bold text-white mb-0 truncate"><?php echo $_SESSION['nama_lengkap']; ?></p>
                <p class="text-white-50 mb-0 d-flex align-items-center gap-1" style="font-size: 9px; text-transform: uppercase;">
                    <span class="badge bg-primary py-0 px-1" style="font-size: 8px;"><?php echo $_SESSION['role']; ?></span>
                    <?php if (isset($_SESSION['wilayah']) && $_SESSION['wilayah']): ?>
                         | <?php echo $_SESSION['wilayah']; ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div id="page-content-wrapper" class="w-100 d-flex flex-column">
    <nav class="navbar navbar-expand-lg navbar-dark px-4 shadow-none">
        <button class="btn" id="menu-toggle">
            <i class="bi bi-list"></i>
        </button>
        <div class="ms-3 d-none d-md-flex items-center gap-2 text-white-50" style="font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.1em;">
            <span>Pages</span>
            <span>/</span>
            <span class="text-primary"><?php echo str_replace('.php', '', str_replace('_', ' ', basename($_SERVER['PHP_SELF']))); ?></span>
        </div>
        <div class="ms-auto d-flex align-items-center gap-3">
            <div class="iot-status d-flex align-items-center gap-2 bg-success bg-opacity-10 border border-success border-opacity-20 px-3 py-1 rounded-pill">
                <div class="bg-success rounded-circle" style="width: 6px; height: 6px; box-shadow: 0 0 6px #10b981;"></div>
                <span class="text-success" style="font-size: 10px; font-weight: 600;">IoT CONNECTED</span>
            </div>
            <a href="../logout.php" class="text-danger fw-bold text-decoration-none" style="font-size: 11px;">LOGOUT</a>
        </div>
    </nav>
    <div class="container-fluid p-4 overflow-auto">
