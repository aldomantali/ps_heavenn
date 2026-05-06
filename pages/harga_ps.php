<?php
require_once '../includes/header.php';
if ($_SESSION['role'] !== 'admin') { header('Location: dashboard_kasir.php'); exit; }
require_once '../includes/sidebar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Manajemen Harga Sewa PS</h5>
                <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#priceModal" onclick="resetPriceForm()">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Unit
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light small">
                            <tr>
                                <th class="px-3">Unit</th>
                                <th>No. Unit</th>
                                <th>Harga / Jam</th>
                                <th>IP TV</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="price-table-body">
                            <!-- Data dimuat AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3 border-bottom-0">
                <h6 class="fw-bold mb-0">Riwayat Perubahan Harga</h6>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush small" id="price-history-list">
                    <!-- History dimuat AJAX -->
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Harga -->
<div class="modal fade" id="priceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="priceModalTitle">Update Harga & IP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="price-form">
                <input type="hidden" name="id" id="edit-ps-id">
                <div class="modal-body p-4 pt-0">
                    <div class="mb-3">
                        <label class="form-label small">Nama Unit (PS3/4/5)</label>
                        <select class="form-select bg-light border-0" name="nama" id="edit-ps-nama" required>
                            <option value="PS3">PS3</option>
                            <option value="PS4">PS4</option>
                            <option value="PS5">PS5</option>
                        </select>
                    </div>
                    <div class="mb-3" id="nomor-unit-div">
                        <label class="form-label small">Nomor Unit</label>
                        <input type="number" class="form-control bg-light border-0" name="nomor" id="edit-ps-nomor" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Harga Per Jam (Rp)</label>
                        <input type="number" class="form-control bg-light border-0" name="harga" id="edit-ps-harga" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">IP Address TV (ESP32)</label>
                        <input type="text" class="form-control bg-light border-0" name="tv_ip" id="edit-ps-ip" placeholder="192.168.x.x">
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">BATAL</button>
                    <button type="submit" class="btn btn-primary px-4">UPDATE</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../assets/js/dashboard.js"></script>
<script>
    window.addEventListener('load', loadPrices);
    function resetPriceForm() {
        document.getElementById('price-form').reset();
        document.getElementById('edit-ps-id').value = '';
        document.getElementById('priceModalTitle').innerText = 'Tambah Unit PS';
        document.getElementById('edit-ps-nama').readOnly = false;
        document.getElementById('nomor-unit-div').style.display = 'block';
    }
</script>

<?php require_once '../includes/footer.php'; ?>
