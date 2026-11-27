/**
 * SerbaBed - Admin Dashboard JavaScript
 * File: assets/js/admin.js
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Sidebar mobile toggle
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.admin-sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // 2. Image upload preview
    const imageInputs = document.querySelectorAll('.image-upload-preview');
    imageInputs.forEach(input => {
        input.addEventListener('change', function (e) {
            const previewTarget = document.getElementById(this.dataset.previewTarget);
            if (previewTarget && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewTarget.src = e.target.result;
                    previewTarget.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    // 3. Confirm Delete helper
    document.querySelectorAll('.btn-delete-confirm').forEach(btn => {
        btn.addEventListener('click', function (e) {
            const message = this.dataset.confirmMessage || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
});
