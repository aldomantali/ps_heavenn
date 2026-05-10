// Transaksi JS
let cart = [];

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
                                    <small class="text-muted">Unit #${u.nomor_unit}</small>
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

    const res = await fetchData('start_session.php', {
        method: 'POST',
        body: JSON.stringify({ unit_id, duration }),
        headers: {'Content-Type': 'application/json'}
    });

    if (res.success) {
        // Trigger IoT
        triggerIoT('on', res.data.tv_ip);
        alert('Sesi dimulai!');
        loadUnits();
        loadActiveSessions();
        this.reset();
        document.getElementById('total-price-display').innerText = 'Rp 0';
    } else {
        alert(res.message);
    }
});

async function loadActiveSessions() {
    const res = await fetchData('get_report.php?action=full_report&periode=hari-ini');
    const list = document.getElementById('active-sessions-list');
    if (list && res.success) {
        const activeOnly = res.data.rentals.filter(r => r.status === 'active');
        if (activeOnly.length === 0) {
            list.innerHTML = '<div class="p-4 text-center text-muted small">Tidak ada sesi aktif</div>';
            return;
        }
        list.innerHTML = '';
        activeOnly.forEach(trx => {
            list.innerHTML += `
                <div class="p-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold fs-6">${trx.ps_nama} #${trx.nomor_unit}</div>
                            <small class="text-muted timer-display" id="timer-${trx.id}" data-end="${trx.selesai_waktu}">00:00:00</small>
                        </div>
                        <button class="btn btn-sm btn-outline-danger" onclick="endSession(${trx.id}, '${trx.ps_nama} #${trx.nomor_unit}', ${trx.total_harga})">
                            Selesai
                        </button>
                    </div>
                </div>
            `;
        });
        startIntervals();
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

const endModal = document.getElementById('endSessionModal') ? new bootstrap.Modal(document.getElementById('endSessionModal')) : null;
let currentTrxId = null;

function endSession(id, unit, price) {
    currentTrxId = id;
    document.getElementById('modal-unit').innerText = unit;
    document.getElementById('modal-price').innerText = 'Rp ' + Number(price).toLocaleString('id-ID');
    endModal.show();
}

document.getElementById('confirm-finish-btn')?.addEventListener('click', async function() {
    const res = await fetchData('end_session.php', {
        method: 'POST',
        body: JSON.stringify({ transaction_id: currentTrxId }),
        headers: {'Content-Type': 'application/json'}
    });

    if (res.success) {
        triggerIoT('off', res.data.tv_ip);
        alert('Sesi ditutup!');
        endModal.hide();
        loadUnits();
        loadActiveSessions();
    }
});

// Penjualan Produk
async function loadCatalog() {
    const res = await fetchData('get_products.php');
    const container = document.getElementById('products-catalog-container');
    if (container && res.success) {
        container.innerHTML = '';
        res.data.forEach(p => {
            container.innerHTML += `
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-3 h-100" onclick="addToCart(${JSON.stringify(p).replace(/"/g, '&quot;')})">
                        <div class="fw-bold mb-1">${p.nama}</div>
                        <div class="text-primary fw-bold small mb-2">Rp ${Number(p.harga_jual).toLocaleString('id-ID')}</div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-light text-dark extra-small">Stok: ${p.stok}</span>
                            <button class="btn btn-primary btn-xs py-0 px-2">+</button>
                        </div>
                    </div>
                </div>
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

document.getElementById('checkout-btn')?.addEventListener('click', async function() {
    if (cart.length === 0) return;
    
    const res = await fetchData('save_sale.php', {
        method: 'POST',
        body: JSON.stringify({ items: cart }),
        headers: {'Content-Type': 'application/json'}
    });

    if (res.success) {
        alert('Penjualan berhasil disimpan!');
        cart = [];
        renderCart();
        loadCatalog();
    } else {
        alert(res.message);
    }
});

// Init
if (document.getElementById('ps-units-container')) {
    loadUnits();
    loadActiveSessions();
}
if (document.getElementById('products-catalog-container')) {
    loadCatalog();
}
