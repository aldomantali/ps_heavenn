// Notification Helper
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    const toast = document.createElement('div');
    toast.className = `toast-notif ${type} pop-in`;
    
    const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
    const color = type === 'success' ? '#10b981' : '#f43f5e';

    toast.innerHTML = `
        <div class="toast-content text-center py-2">
            <div class="mb-2"><i class="bi ${icon}" style="color: ${color}; font-size: 2.5rem;"></i></div>
            <div class="fw-bold fs-5 mb-1">${type === 'success' ? 'Berhasil!' : 'Gagal!'}</div>
            <div class="text-white-50 small">${message}</div>
        </div>
    `;

    toastContainer.appendChild(toast);

    setTimeout(() => {
        toast.classList.replace('pop-in', 'pop-out');
        setTimeout(() => toast.remove(), 400);
    }, 2500);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 10000;
        pointer-events: none;
    `;
    document.body.appendChild(container);
    return container;
}
