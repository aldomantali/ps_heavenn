// Helper fetch
async function fetchData(endpoint, options = {}) {
    try {
        const res = await fetch(`../api/${endpoint}`, options);
        return await res.json();
    } catch (e) {
        console.error("Fetch Error:", e);
        return { success: false, message: "Koneksi gagal" };
    }
}

// Load Summary Report for Admin Dashboard
async function loadSummary() {
    const res = await fetchData('get_report.php?action=summary');
    if (res.success) {
        const totalUnits = res.data.total_units || 4;
        document.getElementById('total-pendapatan').innerText = 'Rp ' + Number(res.data.income_today).toLocaleString('id-ID');
        document.getElementById('unit-aktif').innerText = res.data.active_units + '/' + totalUnits;
        
        // Update progress bar
        const progress = (res.data.active_units / totalUnits) * 100;
        const progressBar = document.getElementById('unit-progress');
        if (progressBar) progressBar.style.width = progress + '%';

        document.getElementById('stok-rendah').innerText = res.data.low_stock;
        document.getElementById('total-pengeluaran').innerText = 'Rp ' + Number(res.data.expense_month).toLocaleString('id-ID');
    }
}

// Global Chart Defaults for Sophisticated Dark
Chart.defaults.color = '#e2e8f0';
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.font.size = 11;

// Load Charts
async function loadCharts() {
    const res = await fetchData('get_report.php?action=charts');
    if (res.success) {
        // Revenue Chart
        const revCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revCtx, {
            type: 'line',
            data: {
                labels: res.data.history.map(h => h.date),
                datasets: [{
                    label: 'Pendapatan',
                    data: res.data.history.map(h => h.total),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#3b82f6',
                    pointBorderColor: '#0f172a',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: 'rgba(30, 41, 59, 0.5)', borderDash: [5, 5] }, ticks: { padding: 10 } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Popularity Chart
        const popCtx = document.getElementById('popularityChart').getContext('2d');
        new Chart(popCtx, {
            type: 'doughnut',
            data: {
                labels: res.data.popularity.map(p => p.nama + ' #' + p.nomor_unit),
                datasets: [{
                    data: res.data.popularity.map(p => p.count),
                    backgroundColor: ['#3b82f6', '#8b5cf6', '#10b981', '#f59e0b'],
                    borderWidth: 4,
                    borderColor: '#0f172a'
                }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false,
                cutout: '75%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true, font: { size: 10 } } }
                }
            }
        });
    }
}

// Load Active Transactions
async function loadActiveTransactions() {
    const res = await fetchData('get_report.php?action=full_report&periode=hari-ini');
    if (res.success) {
        const body = document.getElementById('active-transactions-body');
        if (body) {
            body.innerHTML = '';
            res.data.rentals.forEach(trx => {
                body.innerHTML += `
                    <tr>
                        <td class="px-3">
                            <div class="fw-bold fs-6">${trx.ps_nama}</div>
                            <small class="text-white-50">Unit #${trx.nomor_unit}</small>
                        </td>
                        <td>${new Date(trx.mulai_waktu).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</td>
                        <td>${trx.durasi_menit}m</td>
                        <td><span class="badge bg-success opacity-75">Rp ${Number(trx.total_harga).toLocaleString('id-ID')}</span></td>
                    </tr>
                `;
            });
            document.getElementById('active-badge').innerText = res.data.rentals.length;
        }
    }
}

// CRUD Stok
async function loadStocks() {
    const q = document.getElementById('search-stok')?.value || '';
    const res = await fetchData(`get_products.php?search=${q}`);
    const body = document.getElementById('stock-table-body');
    if (body && res.success) {
        body.innerHTML = '';
        res.data.forEach(p => {
            const lowStockClass = p.stok < 5 ? 'text-danger fw-bold' : (p.stok < 10 ? 'text-warning' : '');
            const productJson = JSON.stringify(p).replace(/"/g, '&quot;');
            const gambarUrl = p.gambar ? `../${p.gambar}` : '../assets/img/no-image.png';
            body.innerHTML += `
                <tr>
                    <td class="px-3">${p.id}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="${gambarUrl}" class="rounded-3 me-2" style="width: 35px; height: 35px; object-fit: cover; border: 1px solid #ddd;">
                            <span class="badge bg-secondary opacity-75">${p.kategori.toUpperCase()}</span>
                        </div>
                    </td>
                    <td>${p.nama}</td>
                    <td>Rp ${Number(p.harga_beli).toLocaleString('id-ID')}</td>
                    <td class="fw-bold">Rp ${Number(p.harga_jual).toLocaleString('id-ID')}</td>
                    <td class="${lowStockClass}">${p.stok} ${p.satuan}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-light" onclick='editProduct(${productJson})'>
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }
}

// CRUD Kasir
async function loadKasirs() {
    const res = await fetchData('manage_kasir.php?action=list');
    const body = document.getElementById('kasir-table-body');
    if (body && res.success) {
        body.innerHTML = '';
        if (res.data.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="text-center p-4 text-white-50 small">Belum ada data kasir.</td></tr>';
            return;
        }
        res.data.forEach(k => {
            const statusBadge = k.status === 'aktif' ? 'bg-success' : 'bg-danger';
            const kasirJson = JSON.stringify(k).replace(/"/g, '&quot;');
            const fotoUrl = k.foto ? `../${k.foto}` : '../assets/img/default-avatar.png';
            body.innerHTML += `
                <tr class="hover:bg-slate-800/10 transition-colors">
                    <td class="px-3">#${k.id}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="${fotoUrl}" class="rounded-circle me-3 shadow-sm border border-light" style="width: 40px; height: 40px; object-fit: cover;">
                            <div>
                                <div class="fw-bold text-white">${k.username}</div>
                                <div class="extra-small text-white-50">${k.wilayah || 'Umum'}</div>
                            </div>
                        </div>
                    </td>
                    <td>${k.nama_lengkap}</td>
                    <td><span class="badge ${statusBadge}">${k.status.toUpperCase()}</span></td>
                    <td class="small text-white-50">${new Date(k.created_at).toLocaleDateString()}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick='editKasir(${kasirJson})'>
                            <i class="bi bi-pencil-square me-1"></i> Edit
                        </button>
                    </td>
                </tr>
            `;
        });
    }
}

function editKasir(k) {
    document.getElementById('kasir-id').value = k.id;
    document.getElementById('kasir-nama').value = k.nama_lengkap;
    document.getElementById('kasir-username').value = k.username;
    document.getElementById('kasir-wilayah').value = k.wilayah || '';
    document.getElementById('existing-foto').value = k.foto || '';
    document.getElementById('kasir-status').value = k.status;
    document.getElementById('kasir-password').required = false;
    document.getElementById('status-div').style.display = 'block';
    document.getElementById('pass-hint').style.display = 'block';
    document.getElementById('kasirModalTitle').innerText = 'Edit Kasir';
    new bootstrap.Modal(document.getElementById('kasirModal')).show();
}

// Handling Form Kasir (Using FormData for uploads)
document.getElementById('kasir-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    // Validasi sederhana
    if (!formData.get('id') && !formData.get('password')) {
        alert("Password wajib diisi untuk kasir baru!");
        return;
    }

    const res = await fetch('../api/manage_kasir.php?action=save', {
        method: 'POST',
        body: formData
    });
    const result = await res.json();

    if (result.success) {
        showToast('Data kasir berhasil disimpan!');
        const modalEl = document.getElementById('kasirModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.hide();
        loadKasirs();
        this.reset();
    } else {
        showToast(result.message, 'error');
    }
});

// Load Prices for Harga PS Page
async function loadPrices() {
    const res = await fetchData('get_units.php');
    const body = document.getElementById('price-table-body');
    if (body && res.success) {
        body.innerHTML = '';
        res.data.forEach(u => {
            const unitJson = JSON.stringify(u).replace(/"/g, '&quot;');
            body.innerHTML += `
                <tr>
                    <td class="px-3 fw-bold">${u.nama}</td>
                    <td>Unit #${u.nomor_unit}</td>
                    <td class="text-primary fw-bold">Rp ${Number(u.harga_per_jam).toLocaleString('id-ID')}</td>
                    <td class="font-mono small">${u.tv_ip || '-'}</td>
                    <td class="text-center">
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary" onclick='editPrice(${unitJson})' title="Konfigurasi">
                                <i class="bi bi-gear"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick='deleteUnit(${u.id}, "${u.nama} #${u.nomor_unit}")' title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });
    }
}

async function deleteUnit(id, label) {
    if (!confirm(`Apakah Anda yakin ingin menghapus Unit ${label}?\n\nPERHATIAN: Riwayat perubahan harga untuk unit ini juga akan dihapus.`)) return;

    const res = await fetchData(`manage_price.php?action=delete`, {
        method: 'POST',
        body: JSON.stringify({ id: id }),
        headers: { 'Content-Type': 'application/json' }
    });

    if (res.success) {
        showToast('Unit berhasil dihapus!');
        loadPrices();
        loadPriceHistory();
    } else {
        showToast(res.message, 'error');
    }
}

function editPrice(u) {
    document.getElementById('edit-ps-id').value = u.id;
    document.getElementById('edit-ps-nama').value = u.nama;
    document.getElementById('edit-ps-nomor').value = u.nomor_unit;
    document.getElementById('edit-ps-harga').value = u.harga_per_jam;
    document.getElementById('edit-ps-ip').value = u.tv_ip || '';
    document.getElementById('priceModalTitle').innerText = 'Update ' + u.nama + ' #' + u.nomor_unit;
    document.getElementById('nomor-unit-div').style.display = 'none';
    new bootstrap.Modal(document.getElementById('priceModal')).show();
}

document.getElementById('price-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    const action = data.id ? 'update' : 'add';
    
    const res = await fetchData(`manage_price.php?action=${action}`, {
        method: 'POST',
        body: JSON.stringify(data),
        headers: {'Content-Type': 'application/json'}
    });

    if (res.success) {
        showToast('Harga dan IP TV berhasil diperbaharui!');
        const modalEl = document.getElementById('priceModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.hide();
        loadPrices();
    } else {
        showToast(res.message, 'error');
    }
});

async function loadPriceHistory() {
    const res = await fetchData('manage_price.php?action=history');
    const list = document.getElementById('price-history-list');
    if (list && res.success) {
        list.innerHTML = '';
        if (res.data.length === 0) {
            list.innerHTML = '<li class="list-group-item text-center text-white-50 small py-3">Belum ada riwayat perubahan.</li>';
            return;
        }
        res.data.forEach(h => {
            list.innerHTML += `
                <li class="list-group-item px-3 py-2 border-0 bg-transparent">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-white small">${h.nama} #${h.nomor_unit}</span>
                        <span class="text-white-50" style="font-size: 9px;">${new Date(h.created_at).toLocaleDateString()}</span>
                    </div>
                    <div class="small text-white-50">Rp ${Number(h.harga_lama).toLocaleString()} &rarr; <span class="text-primary">Rp ${Number(h.harga_baru).toLocaleString()}</span></div>
                </li>
            `;
        });
    }
}

function filterStok(cat) {
    const buttons = document.querySelectorAll('[onclick^="filterStok"]');
    buttons.forEach(btn => btn.classList.remove('active'));
    if (event && event.currentTarget) event.currentTarget.classList.add('active');
    
    const searchVal = document.getElementById('search-stok')?.value || '';
    loadSpecificStocks(cat, searchVal);
}

async function loadSpecificStocks(cat = 'semua', search = '') {
    const res = await fetchData(`get_products.php?kategori=${cat}&search=${search}`);
    const body = document.getElementById('stock-table-body');
    if (body && res.success) {
        body.innerHTML = '';
        res.data.forEach(p => {
            const lowStockClass = p.stok < 5 ? 'text-danger fw-bold' : (p.stok < 10 ? 'text-warning' : '');
            const productJson = JSON.stringify(p).replace(/"/g, '&quot;');
            body.innerHTML += `
                <tr>
                    <td class="px-3">${p.id}</td>
                    <td><span class="badge bg-secondary opacity-75">${p.kategori.toUpperCase()}</span></td>
                    <td>${p.nama}</td>
                    <td>Rp ${Number(p.harga_beli).toLocaleString('id-ID')}</td>
                    <td class="fw-bold">Rp ${Number(p.harga_jual).toLocaleString('id-ID')}</td>
                    <td class="${lowStockClass}">${p.stok} ${p.satuan}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-light" onclick='editProduct(${productJson})'>
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }
}

function editProduct(p) {
    document.getElementById('prod-id').value = p.id;
    document.getElementById('prod-nama').value = p.nama;
    document.getElementById('prod-kategori').value = p.kategori;
    document.getElementById('prod-beli').value = p.harga_beli;
    document.getElementById('prod-jual').value = p.harga_jual;
    document.getElementById('prod-stok').value = p.stok;
    document.getElementById('prod-satuan').value = p.satuan;
    document.getElementById('existing-gambar').value = p.gambar || '';
    document.getElementById('modalTitle').innerText = 'Edit Produk';
    new bootstrap.Modal(document.getElementById('productModal')).show();
}

document.getElementById('product-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    const res = await fetch('../api/manage_stock.php?action=save', {
        method: 'POST',
        body: formData
    });
    const result = await res.json();

    if (result.success) {
        showToast('Produk berhasil disimpan!');
        const modalEl = document.getElementById('productModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.hide();
        loadStocks();
        if(typeof loadSummary === 'function') loadSummary();
    } else {
        showToast(result.message, 'error');
    }
});

// CRUD Laporan & Pengeluaran
async function loadReport() {
    const periode = document.getElementById('filter-periode')?.value || 'bulan-ini';
    const tglMulai = document.getElementById('tgl-mulai')?.value;
    const tglSelesai = document.getElementById('tgl-selesai')?.value;
    
    let url = `get_report.php?action=full_report&periode=${periode}`;
    if (periode === 'custom' && tglMulai && tglSelesai) {
        url += `&start=${tglMulai}&end=${tglSelesai}`;
    }

    const res = await fetchData(url);
    if (res.success) {
        // Summary
        document.getElementById('rep-income').innerText = 'Rp ' + Number(res.data.summary.income).toLocaleString('id-ID');
        document.getElementById('rep-expense').innerText = 'Rp ' + Number(res.data.summary.expense).toLocaleString('id-ID');
        document.getElementById('rep-profit').innerText = 'Rp ' + Number(res.data.summary.profit).toLocaleString('id-ID');
        document.getElementById('rep-count').innerText = res.data.summary.count;

        // Table
        const body = document.getElementById('report-table-body');
        if (body) {
            body.innerHTML = '';
            
            // Render Rentals
            if (res.data.rentals.length > 0) {
                body.innerHTML += '<tr class="bg-light"><td colspan="5" class="py-2 px-3 fw-bold small text-uppercase">Penyewaan PS</td></tr>';
                res.data.rentals.forEach(r => {
                    body.innerHTML += `
                        <tr>
                            <td class="px-3 small">${new Date(r.mulai_waktu).toLocaleString('id-ID', {day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit'})}</td>
                            <td class="fw-bold">${r.ps_nama} #${r.nomor_unit} ${r.nomor_hp ? `<br><small class="text-primary">${r.nomor_hp}</small>` : ''}</td>
                            <td>${r.durasi_menit}m <span class="badge bg-light text-dark extra-small">${(r.metode_pembayaran || 'cash').toUpperCase()}</span></td>
                            <td class="text-success fw-bold">Rp ${Number(r.total_harga).toLocaleString('id-ID')}</td>
                            <td class="small text-white-50">${r.kasir_nama || '-'}</td>
                        </tr>
                    `;
                });
            }

            // Render Sales
            if (res.data.sales && res.data.sales.length > 0) {
                body.innerHTML += '<tr class="bg-light"><td colspan="5" class="py-2 px-3 fw-bold small text-uppercase">Penjualan Produk</td></tr>';
                res.data.sales.forEach(s => {
                    body.innerHTML += `
                        <tr>
                            <td class="px-3 small">${new Date(s.created_at).toLocaleString('id-ID', {day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit'})}</td>
                            <td class="fw-bold">${s.produk_nama} x${s.qty}</td>
                            <td>Produk</td>
                            <td class="text-success fw-bold">Rp ${Number(s.subtotal).toLocaleString('id-ID')}</td>
                            <td class="small text-white-50">${s.kasir_nama || '-'}</td>
                        </tr>
                    `;
                });
            }

            if (res.data.rentals.length === 0 && (!res.data.sales || res.data.sales.length === 0)) {
                body.innerHTML = '<tr><td colspan="5" class="text-center p-4 text-white-50">Tidak ada transaksi pada periode ini.</td></tr>';
            }
        }
        
        // Load expenses too
        loadExpenses();
    }
}

async function loadExpenses() {
    const res = await fetchData('manage_expense.php?action=list');
    const list = document.getElementById('expense-list');
    if (list && res.success) {
        list.innerHTML = '';
        if (res.data.length === 0) {
            list.innerHTML = '<li class="list-group-item text-center p-4 text-white-50 bg-transparent border-0">Belum ada catatan pengeluaran.</li>';
        } else {
            res.data.forEach(e => {
                list.innerHTML += `
                    <li class="list-group-item border-0 bg-transparent px-3 py-3 border-bottom border-secondary border-opacity-10">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge bg-danger opacity-75 mb-1">${e.kategori.toUpperCase()}</span>
                                <div class="text-white fw-medium">${e.keterangan || 'Tanpa keterangan'}</div>
                                <small class="text-white-50" style="font-size: 10px;">${new Date(e.tanggal).toLocaleDateString('id-ID')}</small>
                            </div>
                            <div class="text-danger fw-bold">-Rp ${Number(e.jumlah).toLocaleString('id-ID')}</div>
                        </div>
                    </li>
                `;
            });
        }
    }
}

document.getElementById('expense-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    const res = await fetchData('manage_expense.php?action=add', {
        method: 'POST',
        body: JSON.stringify(data),
        headers: {'Content-Type': 'application/json'}
    });

    if (res.success) {
        showToast('Pengeluaran berhasil dicatat!');
        const modalEl = document.getElementById('expenseModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.hide();
        this.reset();
        loadReport(); // Refresh report summary and expense list
    } else {
        showToast(res.message, 'error');
    }
});

function exportExcel() {
    // Simple CSV export for now
    showToast('Menyiapkan file export...');
    window.location.href = '../api/get_report.php?action=export'; // Assume there is an export logic
}

// Initial calls
window.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('report-table-body')) {
        loadReport();
    }

    if (document.getElementById('revenueChart')) {
        loadSummary();
        loadCharts();
        loadActiveTransactions();
        setInterval(loadActiveTransactions, 30000);
    }

    if (document.getElementById('stock-table-body')) {
        loadStocks();
    }

    if (document.getElementById('kasir-table-body')) {
        loadKasirs();
    }

    if (document.getElementById('price-table-body')) {
        loadPrices();
        loadPriceHistory();
    }
});
