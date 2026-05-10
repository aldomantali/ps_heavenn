<?php
require_once '../includes/header.php';
if ($_SESSION['role'] !== 'admin') { header('Location: dashboard_kasir.php'); exit; }
require_once '../includes/sidebar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Manajemen Kasir</h5>
                <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#kasirModal" onclick="resetKasirForm()">
                    <i class="bi bi-person-plus me-1"></i> Tambah Kasir
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light small">
                    <tr>
                        <th class="px-3">ID</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Status</th>
                        <th>Dibuat Pada</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="kasir-table-body">
                    <!-- Data dimuat AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Kasir -->
<div class="modal fade" id="kasirModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="kasirModalTitle">Tambah Kasir</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="kasir-form" enctype="multipart/form-data">
                <input type="hidden" name="id" id="kasir-id">
                <input type="hidden" name="existing_foto" id="existing-foto">
                <div class="modal-body p-4 pt-0">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">Nama Lengkap</label>
                            <input type="text" class="form-control bg-light border-0" name="nama_lengkap" id="kasir-nama" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small">Username</label>
                            <input type="text" class="form-control bg-light border-0" name="username" id="kasir-username" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Wilayah/Daerah</label>
                        <input type="text" class="form-control bg-light border-0" name="wilayah" id="kasir-wilayah" placeholder="Contoh: Jakarta Selatan">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Foto Profil</label>
                        <input type="file" class="form-control bg-light border-0" name="foto" id="kasir-foto" accept="image/*">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Password</label>
                        <input type="password" class="form-control bg-light border-0" name="password" id="kasir-password" placeholder="Min. 6 karakter">
                        <small class="text-muted extra-small" id="pass-hint" style="display:none;">Kosongkan jika tidak ingin mengubah password.</small>
                    </div>
                    <div class="mb-3" id="status-div" style="display:none;">
                        <label class="form-label small">Status Akun</label>
                        <select class="form-select bg-light border-0" name="status" id="kasir-status">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Non-aktif</option>
                        </select>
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
    window.addEventListener('load', loadKasirs);
    function resetKasirForm() {
        document.getElementById('kasir-form').reset();
        document.getElementById('kasir-id').value = '';
        document.getElementById('existing-foto').value = '';
        document.getElementById('kasirModalTitle').innerText = 'Tambah Kasir';
        document.getElementById('status-div').style.display = 'none';
        document.getElementById('pass-hint').style.display = 'none';
        document.getElementById('kasir-password').required = true;
    }
</script>

<?php require_once '../includes/footer.php'; ?>
