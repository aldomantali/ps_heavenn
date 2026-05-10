<?php
require_once '../includes/header.php';

// Proteksi role admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard_kasir.php');
    exit;
}

require_once '../includes/sidebar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <h5 class="fw-bold mb-0">Laporan Keuangan</h5>
                    <div class="d-flex gap-2">
                        <select class="form-select border-0 bg-light w-auto" id="filter-periode">
                            <option value="hari-ini">Hari Ini</option>
                            <option value="minggu-ini">Minggu Ini</option>
                            <option value="bulan-ini" selected>Bulan Ini</option>
                            <option value="custom">Custom Range</option>
                        </select>
                        <div id="custom-range-inputs" class="d-none d-flex gap-2">
                            <input type="date" class="form-control border-0 bg-light" id="tgl-mulai">
                            <input type="date" class="form-control border-0 bg-light" id="tgl-selesai">
                        </div>
                        <button class="btn btn-primary px-3 rounded-3" onclick="loadReport()">
                            <i class="bi bi-filter"></i> Filter
                        </button>
                        <button class="btn btn-success px-3 rounded-3" onclick="exportExcel()">
                            <i class="bi bi-file-earmark-excel"></i> Export
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Ringkasan Laporan -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 bg-primary text-white">
            <div class="card-body p-4 text-center">
                <p class="small mb-1 text-white-50">Total Pendapatan</p>
                <h3 class="fw-bold mb-0" id="rep-income">Rp 0</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 bg-danger text-white">
            <div class="card-body p-4 text-center">
                <p class="small mb-1 text-white-50">Total Pengeluaran</p>
                <h3 class="fw-bold mb-0" id="rep-expense">Rp 0</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 bg-success text-white">
            <div class="card-body p-4 text-center">
                <p class="small mb-1 text-white-50">Net Profit</p>
                <h3 class="fw-bold mb-0" id="rep-profit">Rp 0</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 bg-info text-white">
            <div class="card-body p-4 text-center">
                <p class="small mb-1 text-white-50">Jumlah Transaksi</p>
                <h3 class="fw-bold mb-0" id="rep-count">0</h3>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3 border-bottom-0">
                <h6 class="fw-bold mb-0">Rincian Transaksi Penyewa</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light small">
                            <tr>
                                <th class="px-3">Waktu</th>
                                <th>Unit</th>
                                <th>Durasi</th>
                                <th>Total</th>
                                <th>Kasir</th>
                            </tr>
                        </thead>
                        <tbody id="report-table-body">
                            <!-- Data dimuat AJAX -->
                        </tbody>
                    </table>
                </div>
                <!-- Pagination -->
                <nav class="p-3">
                    <ul class="pagination pagination-sm justify-content-end mb-0" id="report-pagination"></ul>
                </nav>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Catatan Pengeluaran</h6>
                <button class="btn btn-primary btn-xs" data-bs-toggle="modal" data-bs-target="#expenseModal">
                    <i class="bi bi-plus-lg"></i> Tambah
                </button>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush small" id="expense-list">
                    <!-- List pengeluaran -->
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pengeluaran -->
<div class="modal fade" id="expenseModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Tambah Pengeluaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="expense-form">
                <div class="modal-body p-4 pt-0">
                    <div class="mb-3">
                        <label class="form-label small">Kategori</label>
                        <select class="form-select bg-light border-0" name="kategori" required>
                            <option value="listrik">Listrik</option>
                            <option value="air">Air</option>
                            <option value="stok">Pembelian Stok</option>
                            <option value="lain-lain">Lain-lain</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Jumlah (Nominal)</label>
                        <input type="number" class="form-control bg-light border-0" name="jumlah" placeholder="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Keterangan</label>
                        <textarea class="form-control bg-light border-0" name="keterangan" rows="3" placeholder="Contoh: Bayar listrik bulan Mei"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Tanggal</label>
                        <input type="date" class="form-control bg-light border-0" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">BATAL</button>
                    <button type="submit" class="btn btn-primary px-4">SIMPAN</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('filter-periode').addEventListener('change', function() {
        const customRange = document.getElementById('custom-range-inputs');
        if (this.value === 'custom') {
            customRange.classList.remove('d-none');
        } else {
            customRange.classList.add('d-none');
        }
    });

    // Panggil loadReport() saat halaman dimuat
    window.addEventListener('load', loadReport);
</script>
<script src="../assets/js/dashboard.js"></script>

<?php require_once '../includes/footer.php'; ?>
