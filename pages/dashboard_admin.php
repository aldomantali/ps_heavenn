<?php
require_once '../includes/header.php';

// Proteksi role
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard_kasir.php');
    exit;
}

require_once '../includes/sidebar.php';
?>

<div class="row g-4 mb-4">
    <!-- Metric Cards -->
    <div class="col-md-3">
        <div class="card p-2">
            <div class="card-body">
                <p class="text-white small fw-bold text-uppercase tracking-wider mb-1">Pendapatan Hari Ini</p>
                <h3 class="fw-bold mb-0 text-white" id="total-pendapatan">Rp 0</h3>
                <div class="mt-2 d-flex align-items-center gap-1 text-success small">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Real-time Update</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-2">
            <div class="card-body">
                <p class="text-white small fw-bold text-uppercase tracking-wider mb-1">Unit PS Aktif</p>
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <h3 class="fw-bold mb-0 text-white" id="unit-aktif">0/4</h3>
                    <span class="text-white-50 small">Target 100%</span>
                </div>
                <div class="w-full bg-light bg-opacity-10 h-1.5 rounded-full overflow-hidden" style="height: 6px;">
                    <div class="bg-primary h-full rounded-full" id="unit-progress" style="width: 0%; transition: width 0.5s;"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-2">
            <div class="card-body">
                <p class="text-white small fw-bold text-uppercase tracking-wider mb-1">Stok Rendah</p>
                <h3 class="fw-bold mb-0 text-white" id="stok-rendah">0</h3>
                <div class="mt-2 text-warning small fw-bold">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span>Inventory Check</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-2">
            <div class="card-body">
                <p class="text-white small fw-bold text-uppercase tracking-wider mb-1">Pengeluaran</p>
                <h3 class="fw-bold mb-0 text-white" id="total-pengeluaran">Rp 0</h3>
                <p class="text-white-50 small mb-0 mt-1">Bulan November</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Main Charts -->
    <div class="col-md-8">
        <div class="card rounded-4">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-white">Statistik Pendapatan Week</h6>
                <select class="form-select border-0 bg-dark text-muted py-1" style="width: auto; font-size: 11px;">
                    <option>Weekly View</option>
                </select>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" style="height: 300px; max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card rounded-4">
            <div class="card-header border-0">
                <h6 class="fw-bold mb-0 text-white">Unit Usage Distribution</h6>
            </div>
            <div class="card-body px-4">
                <canvas id="popularityChart" style="height: 300px; max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="card rounded-4 overflow-hidden">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-white">Transaksi Aktif Real-time</h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-white-50" style="font-size: 10px;">Autorefresh in 30s</span>
                    <span class="badge bg-primary" id="active-badge">0</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-muted border-0">
                                <th class="px-4 py-3">Unit</th>
                                <th class="py-3">Mulai</th>
                                <th class="py-3">Sisa Waktu / Durasi</th>
                                <th class="py-3">Estimated Billing</th>
                                <th class="py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="active-transactions-body">
                            <!-- Data Transaksi Aktif -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/dashboard.js"></script>

<?php require_once '../includes/footer.php'; ?>
