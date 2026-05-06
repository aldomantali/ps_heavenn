<?php
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-0">Pengaturan Akun</h5>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-4">Ubah Profil</h6>
                <form id="profile-form">
                    <div class="mb-3">
                        <label class="form-label small">Username</label>
                        <input type="text" class="form-control bg-light border-0" value="<?php echo $_SESSION['username']; ?>" readonly>
                        <small class="text-muted">Username tidak dapat diubah.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Nama Lengkap</label>
                        <input type="text" class="form-control bg-light border-0" name="nama_lengkap" value="<?php echo $_SESSION['nama_lengkap']; ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small">Password Baru</label>
                        <input type="password" class="form-control bg-light border-0" name="password" placeholder="Kosongkan jika tidak ingin mengubah">
                    </div>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        SIMPAN PERUBAHAN
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('profile-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        
        const res = await fetch('../api/manage_kasir.php?action=update_profile', {
            method: 'POST',
            body: JSON.stringify(data),
            headers: {'Content-Type': 'application/json'}
        });
        const result = await res.json();
        if(result.success) {
            alert('Profil berhasil diperbaharui! Silakan reload halaman.');
            location.reload();
        } else {
            alert(result.message);
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>
