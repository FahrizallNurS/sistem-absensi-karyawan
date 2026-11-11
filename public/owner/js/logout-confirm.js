(function () {
    'use strict';

    function initOwnerLogoutConfirmation() {
        const form = document.getElementById('owner-logout-form');
        const trigger = document.querySelector('[data-owner-logout-open]');
        const modal = document.querySelector('[data-owner-logout-modal]');

        if (!form || !trigger || !modal) {
            console.error('Popup logout Owner tidak dapat diinisialisasi: periksa ID form, tombol, dan markup modal pada sidebar.blade.php.');
            return;
        }

        const dialog = modal.querySelector('.owner-logout-dialog');
        const cancelButton = modal.querySelector('[data-owner-logout-cancel]');
        const confirmButton = modal.querySelector('[data-owner-logout-confirm]');
        const closeButtons = modal.querySelectorAll('[data-owner-logout-close]');
        let previousFocus = null;

        if (!dialog || !cancelButton || !confirmButton) {
            console.error('Markup dialog logout Owner belum lengkap.');
            return;
        }

        function openDialog() {
            previousFocus = document.activeElement;
            modal.hidden = false;
            confirmButton.disabled = false;
            document.body.classList.add('owner-logout-modal-open');
            cancelButton.focus();
        }

        function closeDialog() {
            modal.hidden = true;
            document.body.classList.remove('owner-logout-modal-open');

            if (previousFocus && typeof previousFocus.focus === 'function') {
                previousFocus.focus();
            }
        }

        trigger.addEventListener('click', openDialog);
        cancelButton.addEventListener('click', closeDialog);
        closeButtons.forEach(function (button) {
            button.addEventListener('click', closeDialog);
        });

        confirmButton.addEventListener('click', function () {
            confirmButton.disabled = true;
            confirmButton.textContent = 'Memproses...';

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (modal.hidden) return;

            if (event.key === 'Escape') {
                event.preventDefault();
                closeDialog();
                return;
            }

            if (event.key !== 'Tab') return;

            const focusable = Array.from(dialog.querySelectorAll(
                'button:not([disabled]), a[href], input:not([disabled]), [tabindex]:not([tabindex="-1"])'
            ));
            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOwnerLogoutConfirmation);
    } else {
        initOwnerLogoutConfirmation();
    }
})();
