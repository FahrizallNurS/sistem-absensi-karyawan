document.addEventListener('DOMContentLoaded', function () {
    const statusBadge = document.getElementById('admin-detail-status');
    const accountStatus = document.getElementById('admin-account-status');
    const toggleButton = document.getElementById('admin-status-toggle');
    const description = document.getElementById('admin-status-description');
    const modal = document.querySelector('[data-status-confirm-modal]');

    if (!toggleButton || !modal) return;

    const dialog = modal.querySelector('.owner-admin-status-dialog');
    const dialogTitle = modal.querySelector('[data-status-confirm-title]');
    const dialogDescription = modal.querySelector('[data-status-confirm-description]');
    const dialogError = modal.querySelector('[data-status-confirm-error]');
    const cancelButton = modal.querySelector('[data-status-confirm-cancel]');
    const confirmButton = modal.querySelector('[data-status-confirm-submit]');
    const confirmLabel = modal.querySelector('[data-status-confirm-submit-label]');
    const backdrop = modal.querySelector('[data-status-confirm-backdrop]');

    if (
        !dialog || !dialogTitle || !dialogDescription || !dialogError ||
        !cancelButton || !confirmButton || !confirmLabel || !backdrop
    ) return;

    let currentStatus = toggleButton.dataset.status || 'aktif';
    let nextStatus = null;
    let isSubmitting = false;

    function renderStatus() {
        const isActive = currentStatus === 'aktif';
        const label = isActive ? 'Aktif' : 'Nonaktif';
        const statusClass = isActive
            ? 'owner-admin-status status-admin-active'
            : 'owner-admin-status status-admin-inactive';

        if (statusBadge) {
            statusBadge.className = statusClass;
            statusBadge.textContent = label;
        }

        if (accountStatus) {
            accountStatus.className = statusClass;
            accountStatus.textContent = label;
        }

        toggleButton.textContent = isActive
            ? 'Nonaktifkan Admin'
            : 'Aktifkan Admin';
        toggleButton.dataset.status = currentStatus;
        toggleButton.classList.toggle('button-deactivate', isActive);
        toggleButton.classList.toggle('button-activate', !isActive);

        if (description) {
            description.textContent = isActive
                ? 'Akun admin ini berstatus aktif.'
                : 'Akun admin ini berstatus nonaktif.';
        }
    }

    function openStatusDialog(status) {
        nextStatus = status;
        const willActivate = status === 'aktif';
        const adminName = document.querySelector(
            '.owner-admin-profile-info h2'
        )?.textContent.trim() || 'Admin ini';

        dialog.classList.toggle('is-activate', willActivate);
        dialog.classList.toggle('is-deactivate', !willActivate);
        dialogTitle.textContent = willActivate
            ? 'Aktifkan akun Admin?'
            : 'Nonaktifkan akun Admin?';
        dialogDescription.textContent = willActivate
            ? 'Akun ' + adminName + ' akan dapat digunakan kembali untuk masuk ke sistem.'
            : 'Akun ' + adminName + ' tidak dapat digunakan untuk masuk sampai diaktifkan kembali.';
        confirmLabel.textContent = willActivate
            ? 'Ya, Aktifkan Admin'
            : 'Ya, Nonaktifkan Admin';

        dialogError.textContent = '';
        dialogError.hidden = true;
        confirmButton.disabled = false;
        cancelButton.disabled = false;
        modal.hidden = false;
        document.body.classList.add('owner-admin-status-modal-open');
        cancelButton.focus();
    }

    function closeStatusDialog() {
        if (isSubmitting) return;

        modal.hidden = true;
        document.body.classList.remove('owner-admin-status-modal-open');
        nextStatus = null;
        toggleButton.focus();
    }

    function showDialogError(message) {
        dialogError.textContent = message;
        dialogError.hidden = false;
    }

    async function submitStatusChange() {
        if (!nextStatus || isSubmitting) return;

        const url = toggleButton.dataset.statusUrl;
        const csrfToken = document.querySelector(
            'meta[name="csrf-token"]'
        )?.content;

        if (!url || !csrfToken) {
            showDialogError('Konfigurasi perubahan status tidak ditemukan. Muat ulang halaman.');
            return;
        }

        isSubmitting = true;
        confirmButton.disabled = true;
        cancelButton.disabled = true;
        confirmLabel.textContent = 'Memproses...';

        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    is_active: nextStatus === 'aktif'
                })
            });

            const payload = await response.json().catch(function () {
                return {};
            });

            if (!response.ok) {
                throw new Error(payload.message || 'Perubahan status Admin gagal.');
            }

            if (!payload.data || !['aktif', 'nonaktif'].includes(payload.data.status)) {
                throw new Error('Respons status dari server tidak valid.');
            }

            currentStatus = payload.data.status;
            renderStatus();
            isSubmitting = false;
            closeStatusDialog();
        } catch (error) {
            showDialogError(error.message || 'Terjadi kesalahan saat mengubah status Admin.');
        } finally {
            isSubmitting = false;
            confirmButton.disabled = false;
            cancelButton.disabled = false;
            confirmLabel.textContent = nextStatus === 'aktif'
                ? 'Ya, Aktifkan Admin'
                : 'Ya, Nonaktifkan Admin';
        }
    }

    toggleButton.addEventListener('click', function () {
        openStatusDialog(currentStatus === 'aktif' ? 'nonaktif' : 'aktif');
    });

    confirmButton.addEventListener('click', submitStatusChange);
    cancelButton.addEventListener('click', closeStatusDialog);
    backdrop.addEventListener('click', closeStatusDialog);

    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeStatusDialog();
            return;
        }

        if (event.key !== 'Tab') return;

        const focusable = [cancelButton, confirmButton].filter(function (button) {
            return !button.disabled;
        });
        if (!focusable.length) {
            event.preventDefault();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (focusable.length === 1) {
            event.preventDefault();
            first.focus();
        } else if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    renderStatus();
});

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('owner-admin-document-modal');
    const closeButton = document.getElementById('owner-admin-document-modal-close');
    const title = document.getElementById('owner-admin-document-modal-title');
    const filename = document.getElementById('owner-admin-document-modal-filename');
    const image = document.getElementById('owner-admin-document-modal-image');
    const pdf = document.getElementById('owner-admin-document-modal-pdf');
    const error = document.getElementById('owner-admin-document-modal-error');

    if (!modal || !closeButton || !title || !filename || !image || !pdf || !error) return;

    function resetPreview() {
        image.hidden = true;
        image.removeAttribute('src');
        pdf.hidden = true;
        pdf.removeAttribute('src');
        error.hidden = true;
    }

    function openPreview(button) {
        const url = button.dataset.documentUrl || '';
        const type = (button.dataset.documentType || '').toLowerCase();
        const isPdf = type === 'pdf' || type === 'application/pdf';

        resetPreview();
        title.textContent = button.dataset.documentName || 'Dokumen Pendukung';
        filename.textContent = button.dataset.documentFilename || '';

        if (!url) {
            error.hidden = false;
        } else if (isPdf) {
            pdf.src = url;
            pdf.hidden = false;
        } else {
            image.alt = title.textContent + ' — ' + filename.textContent;
            image.src = url;
            image.hidden = false;
            image.onerror = function () {
                image.hidden = true;
                error.hidden = false;
            };
        }

        modal.hidden = false;
        document.body.classList.add('owner-admin-document-modal-open');
        closeButton.focus();
    }

    function closePreview() {
        modal.hidden = true;
        document.body.classList.remove('owner-admin-document-modal-open');
        resetPreview();
    }

    document.querySelectorAll('[data-owner-admin-document-open]').forEach(function (button) {
        button.addEventListener('click', function () { openPreview(button); });
    });
    closeButton.addEventListener('click', closePreview);
});
