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
    const container = document.getElementById('ps-units-container');
    const select = document.getElementById('ps-unit-select');
    
    if (container) container.innerHTML = '<div class="col-12 text-center py-4 text-white-50 small"><span class="spinner-border spinner-border-sm me-2"></span>Memuat unit...</div>';

    const res = await fetchData('get_units.php');
    
    if (res.success) {
        if (container) {
            container.innerHTML = '';
            if (res.data.length === 0) {
                container.innerHTML = '<div class="col-12 text-center py-5 text-white-50 small">Belum ada unit PS yang ditambahkan.</div>';
            }
        }
        if (select) select.innerHTML = '<option value="">-- Pilih Unit --</option>';
        
        res.data.forEach(u => {
            const statusClass = u.status === 'playing' ? 'playing' : (u.status === 'maintenance' ? 'maintenance' : 'available');
            const statusLabel = u.status === 'available' ? 'Tersedia' : (u.status === 'playing' ? 'Sedang Main' : 'Perbaikan');
            
            if (container) {
                container.innerHTML += `
                    <div class="col-6 col-md-4">
                        <div class="unit-card card h-100 border-0 shadow-sm">
                            <div class="unit-card-header bg-${statusClass === 'available' ? 'success' : (statusClass === 'playing' ? 'danger' : 'warning')}"></div>
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="text-truncate" style="max-width: 70%">
                                        <h6 class="fw-bold mb-0 text-primary text-truncate">${u.nama}</h6>
                                        <small class="text-muted extra-small">Unit #${u.nomor_unit}</small>
                                    </div>
                                    <span class="badge status-${statusClass}" style="font-size: 8px;">${statusLabel}</span>
                                </div>
                                <div class="extra-small mb-2 fw-bold text-dark">
                                    Rp ${Number(u.harga_per_jam).toLocaleString('id-ID')}
                                </div>
                                ${u.status === 'available' ? 
                                    `<button class="btn btn-outline-primary btn-xs w-100 rounded-3" onclick="selectUnit(${u.id})">Pilih</button>` : 
                                    `<button class="btn btn-light btn-xs w-100 rounded-3 text-muted" disabled>Sewa</button>`
                                }
                            </div>
                        </div>
                    </div>
                `;
            }
            
            if (select && u.status === 'available') {
                select.innerHTML += `<option value="${u.id}" data-price="${u.harga_per_jam}">${u.nama} #${u.nomor_unit}</option>`;
            }
        });
    } else {
        if (container) container.innerHTML = `<div class="col-12 text-center py-4 text-danger small">Gagal memuat unit: ${res.message}</div>`;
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
                            <div class="fw-bold fs-6"><span class="badge bg-primary me-1">${trx.ps_nama}</span> #${trx.nomor_unit}</div>
                            <small class="text-muted timer-display" id="timer-${trx.id}" data-end="${trx.selesai_waktu}">00:00:00</small>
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
    const container = document.getElementById('products-catalog-container');
    if (container) container.innerHTML = '<div class="col-12 text-center py-4 text-white-50 small"><span class="spinner-border spinner-border-sm me-2"></span>Memuat katalog...</div>';

    const res = await fetchData(`get_products.php?kategori=${category}&search=${search}`);
    if (container) {
        if (res.success) {
            container.innerHTML = '';
            if (res.data.length === 0) {
                container.innerHTML = '<div class="col-12 text-center py-5 text-white-50 small">Produk tidak ditemukan.</div>';
                return;
            }
            res.data.forEach(p => {
                const productJson = JSON.stringify(p).replace(/"/g, '&quot;');
                const gambarUrl = p.gambar ? `../${p.gambar}` : '../assets/img/no-image.png';
                container.innerHTML += `
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card border-0 shadow-sm p-2 h-100 product-card cursor-pointer" onclick='addToCart(${productJson})'>
                            <div class="position-relative mb-2">
                                <img src="${gambarUrl}" class="w-100 rounded-3" style="height: 100px; object-fit: cover;">
                                <span class="position-absolute top-0 end-0 badge ${p.stok < 5 ? 'bg-danger' : 'bg-dark'} m-1" style="font-size: 8px;">${p.stok} ${p.satuan}</span>
                            </div>
                            <div class="fw-bold extra-small text-truncate mb-1" title="${p.nama}">${p.nama}</div>
                            <div class="text-primary fw-bold extra-small mb-2">Rp ${Number(p.harga_jual).toLocaleString('id-ID')}</div>
                            <button class="btn btn-primary btn-xs w-100 py-1" style="font-size: 8px;">+ TAMBAH</button>
                        </div>
                    </div>
                `;
            });
        } else {
            container.innerHTML = `<div class="col-12 text-center py-4 text-danger small">Gagal memuat produk: ${res.message}</div>`;
        }
    }
}

function filterCategory(cat) {
    const buttons = document.querySelectorAll('.btn-group .btn');
    buttons.forEach(btn => {
        btn.classList.remove('active');
        // Check text or attribute
        if(btn.innerText.toLowerCase() === cat.toLowerCase() || (cat === 'semua' && btn.innerText === 'Semua')) {
            btn.classList.add('active');
        }
    });
    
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
                    <td>
                        <span class="badge bg-dark text-white mb-1">${r.ps_nama}</span><br>
                        <small class="text-muted fw-bold">Unit #${r.nomor_unit}</small>
                    </td>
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
    const cartCount = document.getElementById('cart-count');
    
    if(!body) return;

    body.innerHTML = '';
    let total = 0;
    let count = 0;

    if (cart.length === 0) {
        if(emptyMsg) emptyMsg.style.display = 'block';
        if(checkoutBtn) checkoutBtn.disabled = true;
    } else {
        if(emptyMsg) emptyMsg.style.display = 'none';
        if(checkoutBtn) checkoutBtn.disabled = false;
        
        cart.forEach(item => {
            const subtotal = item.qty * item.harga_jual;
            total += subtotal;
            count += item.qty;
            body.innerHTML += `
                <tr>
                    <td class="small">${item.nama}</td>
                    <td class="small">${item.qty}x</td>
                    <td class="small">Rp ${Number(subtotal).toLocaleString('id-ID')}</td>
                    <td><button class="btn btn-link text-danger btn-sm p-0" onclick="removeFromCart(${item.id})"><i class="bi bi-x"></i></button></td>
                </tr>
            `;
        });
    }

    if(totalDisplay) totalDisplay.innerText = 'Rp ' + total.toLocaleString('id-ID');
    if(cartCount) cartCount.innerText = count;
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

// Init - Handled by pages explicitly to avoid double calls
// But keep a safety check if needed for other pages
if (document.body.dataset.autoload === 'transaksi') {
    window.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('ps-units-container')) loadUnits();
        if (document.getElementById('products-catalog-container')) loadCatalog();
        if (document.getElementById('rental-history-body')) loadRentalHistory();
    });
}
