/**
 * Royal Biryani Palace (BiryaniTrack) - Frontend Interactive Script
 */

document.addEventListener('DOMContentLoaded', function () {
    // Theme Toggle Handler (defaults to Dark Royal Ambience — no white backgrounds)
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('bt_theme_v2', newTheme);
            updateThemeIcon(newTheme);
        });

        const savedTheme = localStorage.getItem('bt_theme_v2') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
        updateThemeIcon(savedTheme);
    }

    function updateThemeIcon(theme) {
        if (!themeToggleBtn) return;
        const icon = themeToggleBtn.querySelector('i');
        if (icon) {
            icon.className = theme === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars-fill text-light';
        }
    }

    // Quantity Steppers on Menu & Homepage Cards
    document.addEventListener('click', function (e) {
        const minusBtn = e.target.closest('.qty-btn-minus');
        const plusBtn = e.target.closest('.qty-btn-plus');

        if (minusBtn) {
            const stepper = minusBtn.closest('.qty-stepper');
            const input = stepper ? stepper.querySelector('input') : null;
            if (input) {
                const val = Math.max(1, parseInt(input.value || '1', 10) - 1);
                input.value = val;
            }
        }

        if (plusBtn) {
            const stepper = plusBtn.closest('.qty-stepper');
            const input = stepper ? stepper.querySelector('input') : null;
            if (input) {
                const val = Math.min(25, parseInt(input.value || '1', 10) + 1);
                input.value = val;
            }
        }
    });

    // Global Add to Cart Handler (Homepage & Menu Page)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.add-to-cart-btn');
        if (!btn) return;

        const id = btn.dataset.id;
        const name = btn.dataset.name;
        const price = btn.dataset.price;
        const endpoint = btn.dataset.cartUrl || 'customer/cart.php?action=add';

        let qty = 1;
        const card = btn.closest('.card, .todays-special-card, .menu-item-card');
        if (card) {
            const qtyInput = card.querySelector('.item-qty-input');
            if (qtyInput) {
                qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
            }
        }

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Adding...';

        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `item_id=${encodeURIComponent(id)}&name=${encodeURIComponent(name)}&price=${encodeURIComponent(price)}&quantity=${encodeURIComponent(qty)}`
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(`Added ${qty}x ${name} to your cart!`, 'success');
                    const navBadge = document.getElementById('navCartBadge');
                    const pageBadge = document.getElementById('cartBadgeCount');
                    if (navBadge) navBadge.innerText = data.totalCount;
                    if (pageBadge) pageBadge.innerText = data.totalCount;
                } else if (data.require_login && data.login_url) {
                    showToast(data.message || 'Please log in to order food!', 'danger');
                    setTimeout(() => {
                        window.location.href = data.login_url;
                    }, 900);
                } else {
                    showToast(data.message || 'Could not add item to cart.', 'danger');
                }
            })
            .catch(() => {
                showToast('Network error adding item to cart.', 'danger');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            });
    });

    // Copy Coupon Code Handler
    document.addEventListener('click', function (e) {
        const copyBtn = e.target.closest('.copy-coupon-btn');
        if (!copyBtn) return;
        const code = copyBtn.dataset.code;
        if (navigator.clipboard && code) {
            navigator.clipboard.writeText(code).then(() => {
                showToast(`Coupon code "${code}" copied! Apply it in your cart.`, 'success');
            });
        } else if (code) {
            showToast(`Use coupon code "${code}" at checkout!`, 'info');
        }
    });

    // Generic Table Search Filter Helper
    const tableSearchInput = document.getElementById('tableSearchInput');
    if (tableSearchInput) {
        tableSearchInput.addEventListener('keyup', function () {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('.searchable-table tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }

    // Auto-dismiss Alerts
    const alerts = document.querySelectorAll('.alert-dismissible-auto');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 4500);
    });
});

/**
 * Toast Notification Helper
 */
function showToast(message, type = 'info') {
    let container = document.querySelector('.toast-container-custom');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container-custom';
        document.body.appendChild(container);
    }

    const bgClass = type === 'danger' ? 'bg-danger' : type === 'success' ? 'bg-success' : 'bg-dark';
    const iconClass = type === 'success' ? 'check-circle-fill' : type === 'danger' ? 'exclamation-circle-fill' : 'info-circle-fill';

    const toast = document.createElement('div');
    toast.className = `toast show align-items-center text-white ${bgClass} border-0 mb-2 shadow-lg`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');

    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body fs-6 fw-semibold">
                <i class="bi bi-${iconClass} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}
