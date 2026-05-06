// Transaksi JS
let cart = [];

// Helper fetch
async function fetchData(endpoint, options = {}) {
    try {
        const res = await fetch(`../api/${endpoint}`, options);
        if (!res.ok) throw new Error('Network response was not ok');
        return await res.json();
    } catch (e) {
        console.error("Fetch Error:", e);
        return { success: false, message: "Koneksi gagal: " + e.message };
    }
}

async function loadUnits() {
    const res = await fetchData('get_units.php');
    const container = document.getElementById('ps-units-container');
    const select = document.getElementById('ps-unit-select');
    
    if (container && res.success) {
        container.innerHTML = '';
        select.innerHTML = '<option value="">-- Pilih Unit --</option>';
        
        res.data.forEach(u => {
            const statusClass = u.status === 'playing' ? 'playing' : (u.status === 'maintenance' ? 'maintenance' : 'available');
            const statusLabel = u.status === 'available' ? 'Tersedia' : (u.status === 'playing' ? 'Sedang Main' : 'Perbaikan');
            
            container.innerHTML += `
                <div class="col-md-4">
                    <div class="unit-card card h-100 border-0 shadow-sm">
                        <div class="unit-card-header bg-${statusClass === 'available' ? 'success' : (statusClass === 'playing' ? 'danger' : 'warning')}"></div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0">${u.nama}</h5>
                                    <small class="text-white-50">Unit #${u.nomor_unit}</small>
                                </div>
                                <span class="badge status-${statusClass}">${statusLabel}</span>
                            </div>
                            <div class="small mb-3">
                                <i class="bi bi-tag-fill me-1 text-primary"></i> Rp ${Number(u.harga_per_jam).toLocaleString('id-ID')}/jam
                            </div>
                            ${u.status === 'available' ? 
                                `<button class="btn btn-outline-primary btn-sm w-100 rounded-pill" onclick="selectUnit(${u.id})">Pilih Unit</button>` : 
                                `<button class="btn btn-disabled btn-sm w-100 rounded-pill" disabled>Tidak Tersedia</button>`
                            }
                        </div>
                    </div>
                </div>
            `;
            
            if (u.status === 'available') {
                select.innerHTML += `<option value="${u.id}" data-price="${u.harga_per_jam}">${u.nama} #${u.nomor_unit}</option>`;
            }
        });
    }
}

function selectUnit(id) {
    document.getElementById('ps-unit-select').value = id;
    updatePrice();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updatePrice() {
    const select = document.getElementById('ps-unit-select');
    const price = select.options[select.selectedIndex]?.dataset.price || 0;
    const duration = document.getElementById('duration-input').value || 0;
    const total = (price / 60) * duration;
    document.getElementById('total-price-display').innerText = 'Rp ' + Math.ceil(total).toLocaleString('id-ID');
}

document.getElementById('ps-unit-select')?.addEventListener('change', updatePrice);
document.getElementById('duration-input')?.addEventListener('input', updatePrice);

document.getElementById('start-session-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const unit_id = document.getElementById('ps-unit-select').value;
    const duration = document.getElementById('duration-input').value;
    const nomor_hp = document.getElementById('customer-phone').value;

    const res = await fetchData('start_session.php', {
        method: 'POST',
        body: JSON.stringify({ unit_id, duration, nomor_hp }),
        headers: {'Content-Type': 'application/json'}
    });

    if (res.success) {
        // Trigger IoT
        triggerIoT('on', res.data.tv_ip);
        showToast('Sesi sewa PS berhasil dimulai!');
        loadUnits();
        loadActiveSessions();
        loadRentalHistory();
        this.reset();
        document.getElementById('total-price-display').innerText = 'Rp 0';
    } else {
        showToast(res.message, 'error');
    }
});

async function loadActiveSessions() {
    const res = await fetchData('get_report.php?action=full_report&periode=hari-ini');
    const list = document.getElementById('active-sessions-list');
    const linkSelect = document.getElementById('product-link-session');

    if (res.success) {
        const activeOnly = res.data.rentals.filter(r => r.status === 'active');
        
        // Update selection dropdown in products tab
        if (linkSelect) {
            linkSelect.innerHTML = '<option value="">-- Jual Langsung (Tanpa Sesi) --</option>';
            activeOnly.forEach(s => {
                linkSelect.innerHTML += `<option value="${s.id}">${s.ps_nama} #${s.nomor_unit} (${s.nomor_hp || 'No HP'})</option>`;
            });
        }

        if (list) {
            if (activeOnly.length === 0) {
                list.innerHTML = '<div class="p-4 text-center text-white-50 small">Tidak ada sesi aktif</div>';
                return;
            }
            list.innerHTML = '';
            activeOnly.forEach(trx => {
            list.innerHTML += `
                <div class="p-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold fs-6">${trx.ps_nama} #${trx.nomor_unit}</div>
                            <small class="text-white-50 timer-display" id="timer-${trx.id}" data-end="${trx.selesai_waktu}">00:00:00</small>
                        </div>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-warning py-0 px-2" style="font-size: 10px;" onclick="cancelSession(${trx.id}, '${trx.ps_nama} #${trx.nomor_unit}')">
                                Batal
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="endSession(${trx.id}, '${trx.ps_nama} #${trx.nomor_unit}', ${trx.total_harga})">
                                Selesai
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        startIntervals();
    }
}

async function cancelSession(id, unit) {
    if (!confirm(`Batalkan sesi ${unit}? Transaksi ini akan dihapus.`)) return;

    const res = await fetchData('end_session.php?action=cancel', {
        method: 'POST',
        body: JSON.stringify({ trx_id: id }),
        headers: { 'Content-Type': 'application/json' }
    });

    if (res.success) {
        showToast('Sesi berhasil dibatalkan');
        loadUnits();
        loadActiveSessions();
        loadRentalHistory();
    } else {
        showToast(res.message, 'error');
    }
}

function startIntervals() {
    const timers = document.querySelectorAll('.timer-display');
    setInterval(() => {
        timers.forEach(t => {
            const end = new Date(t.dataset.end).getTime();
            const now = new Date().getTime();
            const diff = end - now;

            if (diff <= 0) {
                t.innerHTML = "WAKTU HABIS";
                t.classList.add('text-danger');
            } else {
                const h = Math.floor(diff / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                t.innerHTML = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                
                if (diff < 600000) t.classList.add('text-warning'); // < 10m
            }
        });
    }, 1000);
}

let endModal = null;
let currentTrxId = null;

// Initialize Modal
function initEndModal() {
    const el = document.getElementById('endSessionModal');
    if (el && !endModal) {
        endModal = new bootstrap.Modal(el);
        
        // Move listener inside init to ensure it's only added once and the element exists
        const confirmBtn = document.getElementById('confirm-finish-btn');
        if (confirmBtn) {
            confirmBtn.onclick = async function() {
                const payment_method = document.querySelector('input[name="payment_method"]:checked')?.value || 'cash';
                const nomor_hp = document.getElementById('modal-phone').value;

                if (!currentTrxId) {
                    showToast('ID Transaksi tidak ditemukan', 'error');
                    return;
                }

                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

                const res = await fetchData('end_session.php', {
                    method: 'POST',
                    body: JSON.stringify({ 
                        transaction_id: currentTrxId,
                        metode_pembayaran: payment_method,
                        nomor_hp: nomor_hp
                    }),
                    headers: {'Content-Type': 'application/json'}
                });

                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> SELESAIKAN & CETAK';

                if (res.success) {
                    if (res.data && res.data.tv_ip) {
                        triggerIoT('off', res.data.tv_ip);
                    }
                    showToast('Sesi sewa telah diselesaikan');
                    endModal.hide();
                    loadUnits();
                    loadActiveSessions();
                    loadRentalHistory();
                } else {
                    showToast(res.message, 'error');
                }
            };
        }
    }
}

async function endSession(id, unit, price) {
    initEndModal();
    currentTrxId = id;
    
    // Fetch session details (include products)
    const res = await fetchData(`get_report.php?action=session_details&trx_id=${id}`);
    
    const displayEl = document.getElementById('modal-unit-display');
    const psPriceEl = document.getElementById('modal-ps-price');
    const phoneEl = document.getElementById('modal-phone');
    const productList = document.getElementById('modal-products-list');
    const totalEl = document.getElementById('modal-total-price');

    if (displayEl) displayEl.innerText = unit;
    if (psPriceEl) psPriceEl.innerText = 'Rp ' + Number(price).toLocaleString('id-ID');
    if (phoneEl) phoneEl.value = res.data?.nomor_hp || '';
    
    let productTotal = 0;
    if (productList) {
        productList.innerHTML = '';
        if (res.success && res.data.products && res.data.products.length > 0) {
            res.data.products.forEach(p => {
                productTotal += Number(p.subtotal);
                productList.innerHTML += `
                    <div class="d-flex justify-content-between mb-1 small text-muted">
                        <span>${p.nama_produk} x${p.qty}</span>
                        <span>Rp ${Number(p.subtotal).toLocaleString('id-ID')}</span>
                    </div>
                `;
            });
        } else {
            productList.innerHTML = '<div class="small text-muted italic">Tidak ada produk tambahan</div>';
        }
    }
    
    const finalTotal = Number(price) + productTotal;
    if (totalEl) totalEl.innerText = 'Rp ' + finalTotal.toLocaleString('id-ID');
    
    if (endModal) endModal.show();
}

// Penjualan Produk
async function loadCatalog(category = 'semua', search = '') {
    const res = await fetchData(`get_products.php?kategori=${category}&search=${search}`);
    const container = document.getElementById('products-catalog-container');
    if (container && res.success) {
        container.innerHTML = '';
        if (res.data.length === 0) {
            container.innerHTML = '<div class="col-12 text-center py-5 text-white-50 small">Produk tidak ditemukan.</div>';
            return;
        }
        res.data.forEach(p => {
            const productJson = JSON.stringify(p).replace(/"/g, '&quot;');
            container.innerHTML += `
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-3 h-100 product-card cursor-pointer" onclick='addToCart(${productJson})'>
                        <div class="fw-bold mb-1">${p.nama}</div>
                        <div class="text-primary fw-bold small mb-2">Rp ${Number(p.harga_jual).toLocaleString('id-ID')}</div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge ${p.stok < 5 ? 'bg-danger' : 'bg-light text-dark'} extra-small">Stok: ${p.stok}</span>
                            <button class="btn btn-primary btn-xs py-0 px-2">+</button>
                        </div>
                    </div>
                </div>
            `;
        });
    }
}

function filterCategory(cat) {
    const buttons = document.querySelectorAll('[onclick^="filterCategory"]');
    buttons.forEach(btn => btn.classList.remove('active'));
    if (event && event.currentTarget) event.currentTarget.classList.add('active');
    
    const searchVal = document.getElementById('product-search')?.value || '';
    loadCatalog(cat, searchVal);
}

document.getElementById('product-search')?.addEventListener('input', function(e) {
    const activeCatBtn = document.querySelector('[onclick^="filterCategory"].active');
    let cat = 'semua';
    if (activeCatBtn) {
        const match = activeCatBtn.getAttribute('onclick').match(/'([^']+)'/);
        if (match) cat = match[1];
    }
    loadCatalog(cat, e.target.value);
});

async function loadRentalHistory() {
    const res = await fetchData('get_report.php?action=full_report&periode=hari-ini');
    const body = document.getElementById('rental-history-body');
    if (body && res.success) {
        body.innerHTML = '';
        const todayCount = document.getElementById('today-session-count');
        if (todayCount) todayCount.innerText = res.data.rentals.length;
        
        if (res.data.rentals.length === 0) {
            body.innerHTML = '<tr><td colspan="8" class="text-center p-4 text-white-50 small">Belum ada penyewaan hari ini.</td></tr>';
            return;
        }
        res.data.rentals.forEach(r => {
            const statusBadge = r.status === 'active' ? 'bg-primary' : 'bg-success';
            body.innerHTML += `
                <tr>
                    <td class="small">#${r.id}</td>
                    <td><strong>${r.ps_nama}</strong><br><small class="text-white-50">Unit #${r.nomor_unit}</small></td>
                    <td class="small">${new Date(r.mulai_waktu).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</td>
                    <td>${r.durasi_menit}m</td>
                    <td class="fw-bold">Rp ${Number(r.total_harga).toLocaleString('id-ID')}</td>
                    <td class="small">${r.kasir_nama}</td>
                    <td><span class="badge ${statusBadge}">${r.status === 'active' ? 'Berjalan' : 'Selesai'}</span></td>
                    <td>
                        ${r.status === 'active' ? 
                            `<button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="endSession(${r.id}, '${r.ps_nama} #${r.nomor_unit}', ${r.total_harga})">Stop</button>` : 
                            `<button class="btn btn-sm btn-outline-secondary py-0 px-2 disabled"><i class="bi bi-printer"></i></button>`
                        }
                    </td>
                </tr>
            `;
        });
    }
}

function addToCart(product) {
    const exist = cart.find(item => item.id === product.id);
    if (exist) {
        if (exist.qty < product.stok) exist.qty++;
    } else {
        cart.push({ ...product, qty: 1 });
    }
    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    renderCart();
}

function renderCart() {
    const body = document.querySelector('#cart-table tbody');
    const totalDisplay = document.getElementById('cart-total-price');
    const emptyMsg = document.getElementById('cart-empty');
    const checkoutBtn = document.getElementById('checkout-btn');
    
    if(!body) return;

    body.innerHTML = '';
    let total = 0;

    if (cart.length === 0) {
        emptyMsg.style.display = 'block';
        checkoutBtn.disabled = true;
    } else {
        emptyMsg.style.display = 'none';
        checkoutBtn.disabled = false;
        
        cart.forEach(item => {
            const subtotal = item.qty * item.harga_jual;
            total += subtotal;
            body.innerHTML += `
                <tr>
                    <td>${item.nama}</td>
                    <td>${item.qty} ${item.satuan}</td>
                    <td>Rp ${Number(subtotal).toLocaleString('id-ID')}</td>
                    <td><button class="btn btn-link text-danger btn-sm p-0" onclick="removeFromCart(${item.id})"><i class="bi bi-x-lg"></i></button></td>
                </tr>
            `;
        });
    }

    totalDisplay.innerText = 'Rp ' + total.toLocaleString('id-ID');
}

document.getElementById('product-link-session')?.addEventListener('change', function(e) {
    const directInfo = document.getElementById('direct-sale-info');
    if (directInfo) {
        directInfo.style.display = e.target.value ? 'none' : 'block';
    }
});

document.getElementById('checkout-btn')?.addEventListener('click', async function() {
    if (cart.length === 0) return;
    
    const trx_id = document.getElementById('product-link-session')?.value || null;
    const customer_info = document.getElementById('product-customer-info')?.value || null;
    const payment_method = document.getElementById('prod-payment-method')?.value || 'cash';

    this.disabled = true;
    this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Proses...';

    const res = await fetchData('save_sale.php', {
        method: 'POST',
        body: JSON.stringify({ 
            items: cart, 
            transaction_id: trx_id,
            customer_info: customer_info,
            metode_pembayaran: payment_method
        }),
        headers: {'Content-Type': 'application/json'}
    });

    this.disabled = false;
    this.innerHTML = '<i class="bi bi-cart-check me-2"></i> BAYAR SEKARANG';

    if (res.success) {
        showToast(trx_id ? `Berhasil digabung ke tagihan Sesi!` : 'Penjualan produk dicatat!');
        cart = [];
        renderCart();
        loadCatalog();
        if(trx_id) loadActiveSessions();
        
        // Reset form
        if(document.getElementById('product-customer-info')) document.getElementById('product-customer-info').value = '';
        if(document.getElementById('product-link-session')) {
            document.getElementById('product-link-session').value = '';
            const directInfo = document.getElementById('direct-sale-info');
            if (directInfo) directInfo.style.display = 'block';
        }
    } else {
        showToast(res.message, 'error');
    }
});

// Init
window.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('ps-units-container') || document.getElementById('product-link-session')) {
        loadUnits();
        loadActiveSessions();
    }
    if (document.getElementById('products-catalog-container')) {
        loadCatalog();
    }
    if (document.getElementById('rental-history-body')) {
        loadRentalHistory();
    }
});
