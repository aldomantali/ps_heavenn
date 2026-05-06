<!-- Modal Selesaikan Sewa -->
<div class="modal fade" id="endSessionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4" style="background: rgba(15, 23, 42, 0.98); backdrop-filter: blur(20px);">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-white">Selesaikan Sesi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                    <h5 class="fw-bold mt-2 text-white">Konfirmasi Pembayaran</h5>
                    <p class="text-white-50 small" id="modal-unit-display"></p>
                </div>

                <div class="checkout-summary mb-4 bg-dark bg-opacity-25 p-3 rounded-3">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-white-50">Sewa PS:</span>
                        <span class="text-white fw-bold" id="modal-ps-price">Rp 0</span>
                    </div>
                    <div id="modal-products-list">
                        <!-- List produk tambahan -->
                    </div>
                    <div class="d-flex justify-content-between mt-3 pt-3 border-top border-secondary">
                        <span class="fw-bold text-white">Total Bayar:</span>
                        <span class="fw-bold text-primary fs-4" id="modal-total-price">Rp 0</span>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small text-white-50">Nomor HP Konsumen</label>
                    <input type="text" class="form-control border-0 bg-dark bg-opacity-50 text-white" id="modal-phone" placeholder="08xxxxxxxxxx">
                </div>

                <div class="mb-3">
                    <label class="form-label small text-white-50">Metode Pembayaran</label>
                    <div class="d-flex gap-2">
                        <input type="radio" class="btn-check" name="payment_method" id="pay-cash" value="cash" checked>
                        <label class="btn btn-outline-primary w-100 py-2 rounded-3" for="pay-cash">
                            <i class="bi bi-cash-stack me-1"></i> Cash
                        </label>
                        
                        <input type="radio" class="btn-check" name="payment_method" id="pay-qris" value="qris">
                        <label class="btn btn-outline-primary w-100 py-2 rounded-3" for="pay-qris">
                            <i class="bi bi-qr-code-scan me-1"></i> QRIS
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-outline-light w-100 py-3 mb-2 rounded-3 fw-bold" data-bs-dismiss="modal">BATAL</button>
                <button type="button" class="btn btn-primary w-100 py-3 rounded-3 fw-bold shadow-lg" id="confirm-finish-btn">
                    <i class="bi bi-check2-circle me-1"></i> SELESAIKAN & CETAK
                </button>
            </div>
        </div>
    </div>
</div>
