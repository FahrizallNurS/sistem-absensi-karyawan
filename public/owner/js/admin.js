(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const page = document.querySelector('.owner-admin-page[data-owner-admin-config]');
        if (!page) return;

        let config;
        try {
            config = JSON.parse(page.getAttribute('data-owner-admin-config') || '{}');
        } catch (error) {
            console.error('Konfigurasi Kelola Admin tidak dapat dibaca.', error);
            return;
        }

        const employees = Array.isArray(config.employees) ? config.employees : [];
        const admins = Array.isArray(config.admins) ? config.admins : [];
        const search = page.querySelector('#admin-search');
        const statusButtons = Array.from(page.querySelectorAll('[data-admin-status]'));
        const tbody = page.querySelector('#owner-admin-table-body');
        const empty = page.querySelector('#owner-admin-empty');
        const count = page.querySelector('#owner-admin-count');
        const pagination = page.querySelector('.owner-admin-pagination');
        const deleteModal = page.querySelector('[data-owner-admin-delete-modal]');
        const deleteForm = deleteModal?.querySelector('[data-admin-delete-form]');
        const deleteName = deleteModal?.querySelector('[data-admin-delete-name]');
        const deleteCancel = deleteModal?.querySelector('[data-admin-delete-cancel]');
        const deleteConfirm = deleteModal?.querySelector('.owner-admin-delete-confirm');
        let deleteTrigger = null;

        if (!search || !tbody || !empty || !count || !pagination) return;

        function closeDeleteDialog() {
            if (!deleteModal || deleteModal.hidden) return;

            deleteModal.hidden = true;
            document.body.classList.remove('owner-admin-delete-open');
            if (deleteTrigger && typeof deleteTrigger.focus === 'function') {
                deleteTrigger.focus();
            }
        }

        if (deleteModal && deleteForm && deleteName && deleteCancel && deleteConfirm) {
            page.addEventListener('click', function (event) {
                const trigger = event.target.closest('[data-admin-delete-open]');
                if (!trigger) return;

                deleteTrigger = trigger;
                deleteForm.action = trigger.dataset.deleteUrl;
                deleteName.textContent = trigger.dataset.adminName || 'Admin ini';
                deleteModal.hidden = false;
                document.body.classList.add('owner-admin-delete-open');
                deleteCancel.focus();
            });

            deleteCancel.addEventListener('click', closeDeleteDialog);
            deleteModal.querySelector('[data-admin-delete-backdrop]')
                ?.addEventListener('click', closeDeleteDialog);

            deleteForm.addEventListener('submit', function () {
                deleteConfirm.disabled = true;
                deleteConfirm.textContent = 'Menghapus...';
            });

            document.addEventListener('keydown', function (event) {
                if (deleteModal.hidden) return;

                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeDeleteDialog();
                    return;
                }

                if (event.key !== 'Tab') return;

                const focusable = [deleteCancel, deleteConfirm].filter(function (button) {
                    return !button.disabled;
                });
                if (focusable.length < 2) return;

                if (event.shiftKey && document.activeElement === focusable[0]) {
                    event.preventDefault();
                    focusable[focusable.length - 1].focus();
                } else if (!event.shiftKey && document.activeElement === focusable[focusable.length - 1]) {
                    event.preventDefault();
                    focusable[0].focus();
                }
            });
        }

        const PAGE_SIZE = 5;
        const roleStorageKey = 'ownerAdminRoles';
        const statusStorageKey = 'ownerAdminStatuses';
        let selectedStatus = 'semua';
        let currentPage = 1;

        function readStorage(key) {
            try {
                const value = JSON.parse(window.localStorage.getItem(key) || '{}');
                return value && typeof value === 'object' && !Array.isArray(value)
                    ? value
                    : {};
            } catch (error) {
                return {};
            }
        }

        const savedRoles = readStorage(roleStorageKey);
        const savedStatuses = readStorage(statusStorageKey);

        function getRole(row) {
            const employeeId = row.dataset.employeeId;
            return savedRoles[employeeId] || row.dataset.baseRole || 'admin';
        }

        function updateStatusBadge(row, statusKey) {
            row.dataset.status = statusKey;
            const badge = row.querySelector('[data-admin-status-label]');
            if (!badge) return;

            badge.className = 'owner-admin-status ' + (
                statusKey === 'aktif' ? 'status-admin-active' : 'status-admin-inactive'
            );
            badge.textContent = statusKey === 'aktif' ? 'Aktif' : 'Nonaktif';
        }

        function createDetailEyeIcon() {
            const svgNS = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('xmlns', svgNS);
            svg.setAttribute('width', '24');
            svg.setAttribute('height', '24');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            svg.setAttribute('class', 'lucide lucide-eye preview-icon');
            svg.setAttribute('aria-hidden', 'true');

            const path = document.createElementNS(svgNS, 'path');
            path.setAttribute('d', 'M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0');
            const circle = document.createElementNS(svgNS, 'circle');
            circle.setAttribute('cx', '12');
            circle.setAttribute('cy', '12');
            circle.setAttribute('r', '3');
            svg.append(path, circle);
            return svg;
        }

        const baseRows = Array.from(tbody.querySelectorAll('[data-admin-row]'));
        const baseEmployeeIds = new Set(admins.map(function (admin) {
            return admin.employee_id;
        }));

        baseRows.forEach(function (row) {
            row.dataset.role = getRole(row);
            const savedStatus = savedStatuses[row.dataset.adminId];
            if (savedStatus === 'aktif' || savedStatus === 'nonaktif') {
                updateStatusBadge(row, savedStatus);
            }
        });

        // Tambahkan karyawan yang dipromosikan menjadi Admin pada simulasi localStorage.
        employees.forEach(function (employee) {
            if (baseEmployeeIds.has(employee.id)) return;
            if (savedRoles[employee.id] !== 'admin') return;

            const adminId = 'ADM-' + employee.id;
            const savedStatus = savedStatuses[adminId];
            const statusKey = savedStatus === 'aktif' || savedStatus === 'nonaktif'
                ? savedStatus
                : (employee.status_key || 'aktif');

            const row = document.createElement('tr');
            row.dataset.adminRow = '';
            row.dataset.adminId = adminId;
            row.dataset.employeeId = employee.id;
            row.dataset.baseRole = 'karyawan';
            row.dataset.role = 'admin';
            row.dataset.office = employee.office || '';
            row.dataset.status = statusKey;

            const personCell = document.createElement('td');
            const person = document.createElement('div');
            const avatar = document.createElement('span');
            const name = document.createElement('strong');
            person.className = 'owner-admin-person';
            avatar.className = 'owner-admin-avatar';
            avatar.textContent = employee.initials || '';
            name.textContent = employee.name || '';
            person.append(avatar, name);
            personCell.appendChild(person);

            const idCell = document.createElement('td');
            idCell.textContent = adminId;
            const positionCell = document.createElement('td');
            positionCell.textContent = employee.position || '—';
            const emailCell = document.createElement('td');
            emailCell.className = 'owner-admin-email';
            emailCell.textContent = employee.email || '—';

            const statusCell = document.createElement('td');
            const badge = document.createElement('span');
            badge.dataset.adminStatusLabel = '';
            statusCell.appendChild(badge);

            const actionCell = document.createElement('td');
            const detailLink = document.createElement('a');
            detailLink.className = 'owner-admin-detail-button';
            detailLink.href = '/owner/admin/' + encodeURIComponent(adminId);
            detailLink.append(createDetailEyeIcon(), document.createTextNode('Detail'));
            actionCell.appendChild(detailLink);

            row.append(personCell, idCell, positionCell, emailCell, statusCell, actionCell);
            tbody.appendChild(row);
            updateStatusBadge(row, statusKey);
        });

        const rows = Array.from(tbody.querySelectorAll('[data-admin-row]'));

        function getFilteredRows() {
            const query = search.value.trim().toLowerCase();
            return rows.filter(function (row) {
                const matchesRole = getRole(row) === 'admin';
                const matchesOffice = (row.dataset.office || '').toLowerCase() === 'crog';
                const matchesStatus = selectedStatus === 'semua' || row.dataset.status === selectedStatus;
                const matchesSearch = row.textContent.toLowerCase().includes(query);
                return matchesRole && matchesOffice && matchesStatus && matchesSearch;
            });
        }

        function makePageButton(label, target, options) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.dataset.pageTarget = String(target);
            if (options && options.active) {
                button.classList.add('is-active');
                button.setAttribute('aria-current', 'page');
                button.setAttribute('aria-label', 'Halaman ' + label);
            }
            if (options && options.disabled) button.disabled = true;
            return button;
        }

        function renderPagination(totalPages, totalItems) {
            pagination.replaceChildren();
            pagination.appendChild(makePageButton('Sebelumnya', 'previous', {
                disabled: currentPage <= 1 || totalItems === 0
            }));

            let pageTokens;
            if (totalPages <= 7) {
                pageTokens = Array.from({ length: totalPages }, function (_, index) { return index + 1; });
            } else if (currentPage <= 4) {
                pageTokens = [1, 2, 3, 4, 5, 'ellipsis', totalPages];
            } else if (currentPage >= totalPages - 3) {
                pageTokens = [1, 'ellipsis', totalPages - 4, totalPages - 3, totalPages - 2, totalPages - 1, totalPages];
            } else {
                pageTokens = [1, 'ellipsis', currentPage - 1, currentPage, currentPage + 1, 'ellipsis', totalPages];
            }

            pageTokens.forEach(function (token) {
                if (token === 'ellipsis') {
                    const span = document.createElement('span');
                    span.textContent = '…';
                    span.setAttribute('aria-hidden', 'true');
                    pagination.appendChild(span);
                    return;
                }
                pagination.appendChild(makePageButton(String(token), token, {
                    active: token === currentPage,
                    disabled: totalItems === 0 && token === currentPage
                }));
            });

            pagination.appendChild(makePageButton('Berikutnya', 'next', {
                disabled: currentPage >= totalPages || totalItems === 0
            }));
        }

        function filterAdmins() {
            const filteredRows = getFilteredRows();
            const totalItems = filteredRows.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
            currentPage = Math.min(Math.max(1, currentPage), totalPages);

            rows.forEach(function (row) { row.hidden = true; });
            const startIndex = (currentPage - 1) * PAGE_SIZE;
            const pageRows = filteredRows.slice(startIndex, startIndex + PAGE_SIZE);
            pageRows.forEach(function (row) { row.hidden = false; });

            empty.hidden = totalItems !== 0;
            const first = totalItems === 0 ? 0 : startIndex + 1;
            const last = Math.min(startIndex + PAGE_SIZE, totalItems);
            count.textContent = totalItems === 0
                ? 'Menampilkan 0 dari 0 akun admin'
                : 'Menampilkan ' + first + '–' + last + ' dari ' + totalItems + ' akun admin';

            renderPagination(totalPages, totalItems);
        }

        search.addEventListener('input', function () {
            currentPage = 1;
            filterAdmins();
        });

        statusButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                selectedStatus = button.dataset.adminStatus || 'semua';
                currentPage = 1;
                statusButtons.forEach(function (item) {
                    const active = item === button;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-pressed', String(active));
                });
                filterAdmins();
            });
        });

        pagination.addEventListener('click', function (event) {
            const button = event.target.closest('button[data-page-target]');
            if (!button || button.disabled) return;
            const target = button.dataset.pageTarget;
            if (target === 'previous') currentPage -= 1;
            else if (target === 'next') currentPage += 1;
            else {
                const requestedPage = Number(target);
                if (Number.isInteger(requestedPage)) currentPage = requestedPage;
            }
            filterAdmins();
        });

        filterAdmins();
    });
})();
