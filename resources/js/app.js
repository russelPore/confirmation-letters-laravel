import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);

window.Alpine = Alpine;
Alpine.start();

// Global helpers
window.confirmDelete = function (message = 'Are you sure you want to delete this?') {
    return confirm(message);
};

// Auto-poll for letter status when on a letter page that is pending/queued
document.addEventListener('DOMContentLoaded', function () {
    const statusEl = document.querySelector('[data-letter-status]');
    if (statusEl) {
        const status = statusEl.dataset.letterStatus;
        if (['pending', 'queued', 'generating'].includes(status)) {
            setTimeout(() => location.reload(), 5000);
        }
    }

    // Auto-dismiss alerts
    document.querySelectorAll('[data-auto-dismiss]').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 500);
        }, parseInt(el.dataset.autoDismiss) || 4000);
    });
});
