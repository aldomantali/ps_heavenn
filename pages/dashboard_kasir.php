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
    <!-- Kolom Kiri: Daftar Unit PS & Penjualan Cepat -->
    <div class="col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">Daftar Unit PlayStation</h5>
            <div class="badge bg-light text-dark rounded-pill py-2 px-3 border">
                <i class="bi bi-clock-history me-1"></i>
                <span id="real-time-clock">00:00:00</span>
            </div>
        </div>
        
        <div class="row g-3 mb-5" id="ps-units-container">
            <!-- Unit PS akan dimuat via AJAX -->
        </div>

        <div class="row g-4">
            <!-- Katalog Produk -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">Katalog Cepat (Snack & Minuman)</h6>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-secondary active btn-xs" onclick="filterCategory('semua')">Semua</button>
                            <button class="btn btn-outline-secondary btn-xs" onclick="filterCategory('snack')">Snack</button>
                            <button class="btn btn-outline-secondary btn-xs" onclick="filterCategory('minuman')">Minuman</button>
                            <button class="btn btn-outline-secondary btn-xs" onclick="filterCategory('makanan')">Makanan</button>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2" id="products-catalog-container">
                            <!-- Produk dimuat via AJAX -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">Riwayat Sesi Hari Ini</h5>
                            <span class="badge bg-light text-dark rounded-pill border" id="today-session-count">0</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr class="small text-muted">
                                        <th>#ID</th>
                                        <th>Unit</th>
                                        <th>Waktu</th>
                                        <th>Durasi</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="rental-history-body" class="small">
                                    <!-- Data dimuat via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Panel Kontrol & Keranjang Belanja -->
    <div class="col-md-4">
        <!-- Kontrol Sewa -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header bg-primary text-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-play-circle me-2"></i>Kontrol Sewa</h6>
            </div>
            <div class="card-body p-4">
                <form id="start-session-form">
                    <div class="mb-3">
                        <label class="form-label extra-small text-muted text-uppercase fw-bold">Pilih Unit PS</label>
                        <select class="form-select border-0 bg-light" id="ps-unit-select" required>
                            <option value="">-- Pilih Unit --</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label extra-small text-muted text-uppercase fw-bold">Durasi (Menit)</label>
                        <div class="input-group">
                            <input type="number" class="form-control border-0 bg-light" id="duration-input" placeholder="0" required>
                            <span class="input-group-text border-0 bg-light">menit</span>
                        </div>
                        <div class="mt-2 d-flex gap-1 overflow-auto pb-1">
                            <button type="button" class="btn btn-light btn-xs text-nowrap" onclick="setDuration(60)">1 Jam</button>
                            <button type="button" class="btn btn-light btn-xs text-nowrap" onclick="setDuration(120)">2 Jam</button>
                            <button type="button" class="btn btn-light btn-xs text-nowrap" onclick="setDuration(180)">3 Jam</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label extra-small text-muted text-uppercase fw-bold">Nomor HP (Opsional)</label>
                        <input type="text" class="form-control border-0 bg-light" id="customer-phone" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="d-flex justify-content-between mb-4 border-top pt-3">
                        <span class="text-muted small">Total Estimasi:</span>
                        <span class="fw-bold text-primary fs-5" id="total-price-display">Rp 0</span>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-3 fw-bold shadow-sm">
                        <i class="bi bi-lightning-charge-fill me-1"></i> MULAI SEWA
                    </button>
                </form>
            </div>
        </div>

        <!-- Keranjang Produk -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" id="cashier-cart-card">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-cart3 me-2"></i>Keranjang</h6>
                <span class="badge bg-primary" id="cart-count">0</span>
            </div>
            <div class="card-body p-3">
                <div class="mb-3">
                    <select class="form-select form-select-sm border-0 bg-light small" id="product-link-session">
                        <option value="">-- Jual Langsung --</option>
                    </select>
                </div>
                
                <div class="table-responsive" style="max-height: 200px;">
                    <table class="table table-sm table-borderless align-middle mb-0" id="cart-table">
                        <tbody class="extra-small">
                            <!-- Items -->
                        </tbody>
                    </table>
                    <div id="cart-empty" class="text-center py-4 text-muted extra-small">
                        Keranjang masih kosong
                    </div>
                </div>

                <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
                    <span class="small fw-bold">Total:</span>
                    <span class="fw-bold text-primary" id="cart-total-price">Rp 0</span>
                </div>
                
                <div id="direct-sale-info" class="mt-3">
                    <input type="text" class="form-control form-control-sm border-0 bg-light mb-2 extra-small" id="product-customer-info" placeholder="Nama/HP (Opsional)">
                    <select class="form-select form-select-sm border-0 bg-light extra-small" id="prod-payment-method">
                        <option value="cash">Cash</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>

                <button id="checkout-btn" class="btn btn-success w-100 mt-3 py-2 fw-bold extra-small rounded-3" disabled>
                    PROSES BAYAR
                </button>
            </div>
        </div>

        <!-- Sesi Berjalan -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Sesi Berjalan</h6>
                <button class="btn btn-sm btn-link text-decoration-none" onclick="loadActiveSessions()">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
            <div class="card-body p-0" id="active-sessions-list" style="max-height: 350px; overflow-y: auto;">
                <!-- Daftar Sesi Berjalan -->
            </div>
        </div>
    </div>
</div>

<!-- Modal Selesaikan Sewa dihapus (sudah ada di includes/modals.php) -->

<script src="../assets/js/transaksi.js"></script>
<script>
    // Initialization
    document.addEventListener('DOMContentLoaded', function() {
        console.log("Initializing Dashboard Kasir...");
        if (typeof loadUnits === 'function') loadUnits();
        if (typeof loadActiveSessions === 'function') loadActiveSessions();
        if (typeof loadCatalog === 'function') loadCatalog();
        if (typeof loadRentalHistory === 'function') loadRentalHistory();
    });

    function setDuration(min) {
        document.getElementById('duration-input').value = min;
        if (typeof updatePrice === 'function') updatePrice();
    }

    function filterCategory(cat) {
        // Toggle active class on buttons
        document.querySelectorAll('.btn-group .btn').forEach(btn => {
            btn.classList.remove('active');
            if (btn.innerText.toLowerCase() === cat.toLowerCase() || (cat === 'semua' && btn.innerText === 'Semua')) {
                btn.classList.add('active');
            }
        });
        loadCatalog(cat);
    }

    // Real-time clock for convenience
    function updateClock() {
        const el = document.getElementById('real-time-clock');
        if (el) {
            const now = new Date();
            el.innerText = now.toLocaleTimeString('id-ID');
        }
    }
    setInterval(updateClock, 1000);
    updateClock();
</script>

<?php require_once '../includes/footer.php'; ?>
