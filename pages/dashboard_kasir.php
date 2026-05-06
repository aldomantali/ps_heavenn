<?php
require_once '../includes/header.php';

// Proteksi role
if ($_SESSION['role'] !== 'kasir') {
    header('Location: dashboard_admin.php');
    exit;
}

require_once '../includes/sidebar.php';
require_once '../includes/modals.php';
?>

<div class="row g-4">
    <!-- Kolom Kiri: Daftar Unit PS -->
    <div class="col-md-8">
        <h5 class="fw-bold mb-4">Daftar Unit PlayStation</h5>
        <div class="row g-3" id="ps-units-container">
            <!-- Unit PS akan dimuat via AJAX -->
        </div>

        <div class="card border-0 shadow-sm rounded-4 mt-5">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Riwayat Sesi Hari Ini</h5>
                    <span class="badge bg-light text-dark rounded-pill" id="today-session-count">0</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr class="small text-white-50">
                                <th>#ID</th>
                                <th>Unit</th>
                                <th>Waktu</th>
                                <th>Durasi</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="rental-history-body">
                            <!-- Data dimuat via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Panel Kontrol & Transaksi Saya -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header bg-primary text-white py-3">
                <h6 class="fw-bold mb-0">Kontrol Sewa</h6>
            </div>
            <div class="card-body p-4">
                <form id="start-session-form">
                    <div class="mb-3">
                        <label class="form-label small">Pilih Unit PS</label>
                        <select class="form-select border-0 bg-light" id="ps-unit-select" required>
                            <option value="">-- Pilih Unit --</option>
                            <!-- Opsi dimuat via AJAX -->
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small">Durasi (Menit)</label>
                        <div class="input-group">
                            <input type="number" class="form-control border-0 bg-light" id="duration-input" placeholder="0" required>
                            <span class="input-group-text border-0 bg-light">menit</span>
                        </div>
                        <div class="mt-2 d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-xs py-1" onclick="setDuration(60)">1 Jam</button>
                            <button type="button" class="btn btn-outline-secondary btn-xs py-1" onclick="setDuration(120)">2 Jam</button>
                            <button type="button" class="btn btn-outline-secondary btn-xs py-1" onclick="setDuration(180)">3 Jam</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Nomor HP Konsumen (Opsional)</label>
                        <input type="text" class="form-control border-0 bg-light" id="customer-phone" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="d-flex justify-content-between mb-4 border-top pt-3">
                        <span class="text-white-50">Total Bayar:</span>
                        <span class="fw-bold text-primary fs-5" id="total-price-display">Rp 0</span>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-3 fw-bold">
                        <i class="bi bi-play-fill me-1"></i> MULAI SEWA
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Sesi Berjalan</h6>
                <button class="btn btn-sm btn-link text-decoration-none" onclick="loadActiveSessions()">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
            <div class="card-body p-0" id="active-sessions-list" style="max-height: 400px; overflow-y: auto;">
                <!-- Daftar Sesi Berjalan -->
                <div class="p-4 text-center text-white-50">
                    <i class="bi bi-info-circle mb-2 fs-3 d-block"></i>
                    <small>Tidak ada sesi aktif</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Selesaikan Sewa dihapus (sudah ada di includes/modals.php) -->

<script src="../assets/js/transaksi.js"></script>
<script>
    function setDuration(min) {
        document.getElementById('duration-input').value = min;
        updatePrice();
    }
</script>

<?php require_once '../includes/footer.php'; ?>
