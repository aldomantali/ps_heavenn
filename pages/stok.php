<?php
require_once '../includes/header.php';
if ($_SESSION['role'] !== 'admin') { header('Location: dashboard_kasir.php'); exit; }
require_once '../includes/sidebar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Manajemen Stok Produk</h5>
                <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetForm()">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Produk
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-white py-3 border-bottom-0">
        <div class="row align-items-center">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control bg-light border-0" id="search-stok" placeholder="Cari nama produk..." onkeyup="loadStocks()">
                </div>
            </div>
            <div class="col-md-8 text-end">
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary active" onclick="filterStok('semua')">Semua</button>
                    <button class="btn btn-outline-secondary" onclick="filterStok('snack')">Snack</button>
                    <button class="btn btn-outline-secondary" onclick="filterStok('minuman')">Minuman</button>
                    <button class="btn btn-outline-secondary" onclick="filterStok('makanan')">Makanan</button>
                    <button class="btn btn-outline-secondary" onclick="filterStok('mie')">Mie</button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light small">
                    <tr>
                        <th class="px-3">ID</th>
                        <th>Kategori</th>
                        <th>Nama Produk</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="stock-table-body">
                    <!-- Data dimuat AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Produk -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Tambah Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="product-form" enctype="multipart/form-data">
                <input type="hidden" name="id" id="prod-id">
                <input type="hidden" name="existing_gambar" id="existing-gambar">
                <div class="modal-body p-4 pt-0">
                    <div class="mb-3">
                        <label class="form-label small">Nama Produk</label>
                        <input type="text" class="form-control bg-light border-0" name="nama" id="prod-nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Kategori</label>
                        <select class="form-select bg-light border-0" name="kategori" id="prod-kategori" required>
                            <option value="snack">Snack</option>
                            <option value="minuman">Minuman</option>
                            <option value="makanan">Makanan</option>
                            <option value="mie">Mie</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Foto Produk</label>
                        <input type="file" class="form-control bg-light border-0" name="gambar" id="prod-gambar" accept="image/*">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">Harga Beli</label>
                            <input type="number" class="form-control bg-light border-0" name="harga_beli" id="prod-beli" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">Harga Jual</label>
                            <input type="number" class="form-control bg-light border-0" name="harga_jual" id="prod-jual" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">Stok Awal</label>
                            <input type="number" class="form-control bg-light border-0" name="stok" id="prod-stok" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">Satuan</label>
                            <input type="text" class="form-control bg-light border-0" name="satuan" id="prod-satuan" placeholder="pcs/botol" required>
                        </div>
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

<script src="../assets/js/dashboard.js"></script>
<script>
    window.addEventListener('load', loadStocks);
    
    function resetForm() {
        document.getElementById('product-form').reset();
        document.getElementById('prod-id').value = '';
        document.getElementById('existing-gambar').value = '';
        document.getElementById('modalTitle').innerText = 'Tambah Produk';
    }
</script>

<?php require_once '../includes/footer.php'; ?>
