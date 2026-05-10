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
        document.getElementById('total-pendapatan').innerText = 'Rp ' + Number(res.data.income_today).toLocaleString('id-ID');
        document.getElementById('unit-aktif').innerText = res.data.active_units + '/4';
        
        // Update progress bar
        const progress = (res.data.active_units / 4) * 100;
        const progressBar = document.getElementById('unit-progress');
        if (progressBar) progressBar.style.width = progress + '%';

        document.getElementById('stok-rendah').innerText = res.data.low_stock;
        document.getElementById('total-pengeluaran').innerText = 'Rp ' + Number(res.data.expense_month).toLocaleString('id-ID');
    }
}

// Global Chart Defaults for Sophisticated Dark
Chart.defaults.color = '#94a3b8';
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
                            <small class="text-muted">Unit #${trx.nomor_unit}</small>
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
            body.innerHTML += `
                <tr>
                    <td class="px-3">${p.id}</td>
                    <td><span class="badge bg-secondary opacity-75">${p.kategori.toUpperCase()}</span></td>
                    <td>${p.nama}</td>
                    <td>Rp ${Number(p.harga_beli).toLocaleString('id-ID')}</td>
                    <td class="fw-bold">Rp ${Number(p.harga_jual).toLocaleString('id-ID')}</td>
                    <td class="${lowStockClass}">${p.stok} ${p.satuan}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-light" onclick="editProduct(${JSON.stringify(p).replace(/"/g, '&quot;')})">
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }
}

// Initial calls
if (document.getElementById('revenueChart')) {
    loadSummary();
    loadCharts();
    loadActiveTransactions();
    setInterval(loadActiveTransactions, 30000); // 30s refresh
}
