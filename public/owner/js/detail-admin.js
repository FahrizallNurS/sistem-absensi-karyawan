document.addEventListener('DOMContentLoaded', function () {
    const adminId = document.getElementById('admin-status-toggle')?.dataset.adminId || null;
    const defaultStatus = document.getElementById('admin-status-toggle')?.dataset.status || 'aktif';

    const statusBadge = document.getElementById('admin-detail-status');
    const accountStatus = document.getElementById('admin-account-status');
    const toggleButton = document.getElementById('admin-status-toggle');
    const description = document.getElementById('admin-status-description');

    if (!toggleButton) return;

    const storageKey = 'ownerAdminStatuses';
    let savedStatuses = {};

    try {
        const parsed = JSON.parse(localStorage.getItem(storageKey) || '{}');
        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
            savedStatuses = parsed;
        }
    } catch (error) {
        savedStatuses = {};
    }

    // Admin ID dikirim melalui data-status-id pada tombol.
    const resolvedAdminId = toggleButton.dataset.statusId || adminId;
    let currentStatus = savedStatuses[resolvedAdminId] || defaultStatus;

    function renderStatus() {
        const isActive = currentStatus === 'aktif';
        const label = isActive ? 'Aktif' : 'Nonaktif';
        const statusClass = isActive
            ? 'owner-admin-status status-admin-active'
            : 'owner-admin-status status-admin-inactive';

        statusBadge.className = statusClass;
        statusBadge.textContent = label;

        accountStatus.className = statusClass;
        accountStatus.textContent = label;

        toggleButton.textContent = isActive
            ? 'Nonaktifkan Admin'
            : 'Aktifkan Admin';

        toggleButton.dataset.status = currentStatus;
        toggleButton.classList.toggle('button-deactivate', isActive);
        toggleButton.classList.toggle('button-activate', !isActive);

        description.textContent = isActive
            ? 'Akun admin ini berstatus aktif.'
            : 'Akun admin ini berstatus nonaktif.';
    }

    toggleButton.addEventListener('click', function () {
        const nextStatus = currentStatus === 'aktif' ? 'nonaktif' : 'aktif';
        const action = nextStatus === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';

        const approved = window.confirm(
            'Apakah kamu yakin ingin ' + action +
            ' akun admin ' + (document.querySelector('.owner-admin-profile-info h2')?.textContent.trim() || '') + '?'
        );

        if (!approved) return;

        currentStatus = nextStatus;
        savedStatuses[resolvedAdminId] = currentStatus;

        try {
            localStorage.setItem(storageKey, JSON.stringify(savedStatuses));
        } catch (error) {
            // Tampilan tetap diperbarui walaupun localStorage tidak tersedia.
        }

        renderStatus();
    });

    renderStatus();
});
