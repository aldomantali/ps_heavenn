<?php
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/modals.php';
?>

<div class="row">
    <div class="col-12 mb-4">
        <ul class="nav nav-pills bg-white p-2 rounded-3 shadow-sm d-inline-flex gap-2" id="transaksiTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active py-2 px-4 rounded-3" id="sewa-tab" data-bs-toggle="pill" data-bs-target="#sewa" type="button">
                    <i class="bi bi-controller me-2"></i>Penyewaan PS
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link py-2 px-4 rounded-3 d-flex align-items-center" id="jual-tab" data-bs-toggle="pill" data-bs-target="#jual" type="button">
                    <i class="bi bi-cart4 me-2"></i>Penjualan Produk
                    <span class="badge bg-primary ms-2" id="cart-count">0</span>
                </button>
            </li>
        </ul>
    </div>
</div>

<div class="tab-content" id="transaksiTabContent">
    <!-- TAB 1: PENYEWAAN -->
    <div class="tab-pane fade show active" id="sewa">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4">Riwayat Penyewaan Hari Ini</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th>#ID</th>
                                <th>Unit</th>
                                <th>Waktu</th>
                                <th>Durasi</th>
                                <th>Total</th>
                                <th>Kasir</th>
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

    <!-- TAB 2: PENJUALAN -->
    <div class="tab-pane fade" id="jual">
        <div class="row g-4">
            <!-- Form Penjualan -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Tambah Penjualan</h5>
                        <div class="mb-3">
                            <label class="form-label small">Cari Produk</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control bg-light border-0" id="product-search" placeholder="Nama produk...">
                            </div>
                            <div id="search-results" class="list-group mt-2 border-0 shadow-sm" style="display:none; position:absolute; z-index:100; width:90%;"></div>
                        </div>
                        
                        <div class="card bg-light border-0 mb-4">
                            <div class="card-body p-3">
                                <h6 class="fw-bold mb-3 d-flex align-items-center">
                                    <i class="bi bi-person-badge me-2 text-primary"></i>
                                    Informasi Pelanggan
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label small text-muted">Tautkan ke Sesi PS (Opsional)</label>
                                    <select class="form-select border-0 shadow-sm" id="product-link-session">
                                        <option value="">-- Jual Langsung (Tanpa Sesi) --</option>
                                    </select>
                                    <div class="form-text extra-small mt-1">Gunakan ini jika pelanggan sedang bermain PS.</div>
                                </div>
                                
                                <div id="direct-sale-info">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small text-muted">Nama / HP</label>
                                            <input type="text" class="form-control border-0 shadow-sm" id="product-customer-info" placeholder="Info Konsumen...">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small text-muted">Metode Bayar</label>
                                            <select class="form-select border-0 shadow-sm" id="prod-payment-method">
                                                <option value="cash">Cash</option>
                                                <option value="qris">QRIS</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle" id="cart-table">
                                <thead>
                                    <tr class="small text-muted">
                                        <th>Produk</th>
                                        <th width="80">Qty</th>
                                        <th>Subtotal</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Item keranjang -->
                                </tbody>
                            </table>
                            <div id="cart-empty" class="text-center py-3 text-muted small">Keranjang kosong</div>
                        </div>

                        <div class="border-top pt-3 d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold">Total Akhir:</span>
                            <span class="fs-4 fw-bold text-primary" id="cart-total-price">Rp 0</span>
                        </div>

                        <button id="checkout-btn" class="btn btn-primary w-100 py-2 rounded-3 fw-bold" disabled>
                            <i class="bi bi-check2-circle me-1"></i> SIMPAN TRANSAKSI
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stok Tersedia (Filter Cepat) -->
            <div class="col-md-7">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">Katalog Produk</h5>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-secondary active" onclick="filterCategory('semua')">Semua</button>
                                <button class="btn btn-outline-secondary" onclick="filterCategory('snack')">Snack</button>
                                <button class="btn btn-outline-secondary" onclick="filterCategory('minuman')">Minuman</button>
                                <button class="btn btn-outline-secondary" onclick="filterCategory('mie')">Mie</button>
                            </div>
                        </div>
                        <div class="row g-3" id="products-catalog-container">
                            <!-- Produk dimuat via AJAX -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/transaksi.js"></script>

<?php require_once '../includes/footer.php'; ?>
