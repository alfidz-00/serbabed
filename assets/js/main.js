/**
 * SerbaBed - Frontend Interactive JavaScript
 * File: assets/js/main.js
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Navbar scroll effect
    const navbar = document.querySelector('.sb-navbar');
    if (navbar) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 30) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }

    // 2. Quantity +/- buttons handler
    document.querySelectorAll('.qty-btn-minus').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.closest('.input-group').querySelector('.qty-input');
            if (input) {
                let current = parseInt(input.value) || 1;
                if (current > 1) {
                    input.value = current - 1;
                    input.dispatchEvent(new Event('change'));
                }
            }
        });
    });

    document.querySelectorAll('.qty-btn-plus').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.closest('.input-group').querySelector('.qty-input');
            if (input) {
                let current = parseInt(input.value) || 1;
                let max = parseInt(input.getAttribute('max')) || 999;
                if (current < max) {
                    input.value = current + 1;
                    input.dispatchEvent(new Event('change'));
                }
            }
        });
    });

    // 3. Variant selector in Product Detail Page
    const variantInputs = document.querySelectorAll('input[name="variant_id"]');
    const displayPrice = document.getElementById('display-product-price');
    const displayStock = document.getElementById('display-product-stock');
    const qtyInput = document.getElementById('product-qty-input');

    if (variantInputs.length > 0 && displayPrice) {
        variantInputs.forEach(radio => {
            radio.addEventListener('change', function () {
                const price = this.dataset.price;
                const stock = parseInt(this.dataset.stock) || 0;

                if (price) {
                    displayPrice.textContent = price;
                }
                if (displayStock) {
                    displayStock.textContent = stock;
                }
                if (qtyInput) {
                    qtyInput.setAttribute('max', stock);
                    if (parseInt(qtyInput.value) > stock) {
                        qtyInput.value = Math.max(1, stock);
                    }
                }
            });
        });
    }

    // 4. Thumbnail gallery switcher
    const galleryThumbs = document.querySelectorAll('.gallery-thumb');
    const mainImg = document.getElementById('main-product-img');
    if (galleryThumbs.length > 0 && mainImg) {
        galleryThumbs.forEach(thumb => {
            thumb.addEventListener('click', function () {
                galleryThumbs.forEach(t => t.classList.remove('border-primary'));
                this.classList.add('border-primary');
                mainImg.src = this.dataset.fullSrc || this.src;
            });
        });
    }

    // 5. Toast notification trigger helper
    window.showToast = function (message, type = 'success') {
        let toastContainer = document.getElementById('sb-toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'sb-toast-container';
            toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            toastContainer.style.zIndex = '9999';
            document.body.appendChild(toastContainer);
        }

        const bgClass = type === 'success' ? 'bg-success text-white' : (type === 'danger' ? 'bg-danger text-white' : 'bg-dark text-white');
        const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-info-circle-fill';

        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center ${bgClass} border-0 shadow-lg`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi ${icon} fs-5"></i>
                    <div>${message}</div>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;

        toastContainer.appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    };
});
