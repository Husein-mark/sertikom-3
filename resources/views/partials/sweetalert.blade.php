<style>
    .swal2-container {
        z-index: 20000 !important;
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
(function () {
    if (typeof Swal === 'undefined') {
        return;
    }

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        background: '#141c2e',
        color: '#ffffff',
        iconColor: '#34d399',
    });

    window.SwalToast = Toast;

    window.confirmLogout = function (form) {
        Swal.fire({
            title: 'Keluar dari Akun?',
            text: 'Anda akan mengakhiri sesi login saat ini.',
            icon: 'question',
            background: '#141c2e',
            color: '#ffffff',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#374151',
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });
    };

    window.confirmDelete = function (formId, itemName) {
        Swal.fire({
            title: 'Hapus Data?',
            html: 'Data <strong>' + itemName + '</strong> akan dihapus permanen dan tidak dapat dikembalikan.',
            icon: 'warning',
            background: '#141c2e',
            color: '#ffffff',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#374151',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.getElementById(formId);
                if (form) {
                    form.submit();
                }
            }
        });
    };

    window.confirmAction = function (formId, title, text, confirmText, confirmColor, actionValue) {
        Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            background: '#141c2e',
            color: '#ffffff',
            showCancelButton: true,
            confirmButtonColor: confirmColor || '#16a34a',
            cancelButtonColor: '#374151',
            confirmButtonText: confirmText || 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.getElementById(formId);
                if (!form) {
                    return;
                }
                if (actionValue) {
                    const input = document.getElementById(formId.replace('form', '') + 'action-input') ||
                        form.querySelector('input[name="action"]') ||
                        document.getElementById('school-action-input');
                    if (input) {
                        input.value = actionValue;
                    }
                }
                form.submit();
            }
        });
    };

    function initGlobalAlerts() {
        const successEl = document.getElementById('flash-success');
        if (successEl && successEl.dataset.message) {
            Toast.fire({ icon: 'success', title: successEl.dataset.message });
        }

        const errorEl = document.getElementById('flash-error');
        if (errorEl && errorEl.dataset.message) {
            Swal.fire({
                icon: 'error',
                title: 'Perhatian',
                text: errorEl.dataset.message,
                background: '#141c2e',
                color: '#ffffff',
                confirmButtonColor: '#ff3b20',
                confirmButtonText: 'Mengerti',
            });
        }

        const errorsEl = document.getElementById('flash-errors');
        if (errorsEl && errorsEl.dataset.messages) {
            try {
                const messages = JSON.parse(errorsEl.dataset.messages);
                if (Array.isArray(messages) && messages.length > 0) {
                    const listHtml = '<ul style="text-align:left;padding-left:1.25rem;margin:0;">' +
                        messages.map((m) => '<li>' + String(m).replace(/[&<>"']/g, (ch) => ({
                            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                        })[ch]) + '</li>').join('') +
                        '</ul>';
                    Swal.fire({
                        icon: 'error',
                        title: 'Terjadi Kesalahan',
                        html: listHtml,
                        background: '#141c2e',
                        color: '#ffffff',
                        confirmButtonColor: '#ff3b20',
                        confirmButtonText: 'Perbaiki',
                    });
                }
            } catch (e) {
                console.error('Error parsing flash errors:', e);
            }
        }

        document.querySelectorAll('form.js-logout-form').forEach((form) => {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                e.preventDefault();
                window.confirmLogout(form);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGlobalAlerts);
    } else {
        initGlobalAlerts();
    }
})();
</script>
