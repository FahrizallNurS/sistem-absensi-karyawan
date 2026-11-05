(() => {
    'use strict';

    function initPresensiPage() {
        const page = document.querySelector('.owner-presensi-page');
        if (!page) return;

        const searchInput = page.querySelector('#owner-presensi-search');
        const statusSelect = page.querySelector('#owner-presensi-status');
        const dateInput = page.querySelector('#owner-presensi-date');
        const tableBody = page.querySelector('#owner-presensi-body');
        const emptyMessage = page.querySelector('#owner-presensi-empty');
        const countLabel = page.querySelector('#owner-presensi-count');
        const pagination = page.querySelector('#owner-presensi-pagination');
        const statCards = Array.from(page.querySelectorAll('[data-presensi-stat-filter]'));

        if (!tableBody || !pagination) return;

        const rows = Array.from(tableBody.querySelectorAll('tr[data-status]'));
        const pageSize = 5;
        let currentPage = 1;

        function normalizeStatus(value) {
            const key = String(value || '').trim().toLowerCase();
            if (key === 'terlambat') return 'terlambat';
            if (key === 'hadir' || key === 'belum-pulang') return 'hadir';
            if (key === 'tidak-hadir' || key === 'belum-tercatat' || key === 'izin' || key === 'cuti') {
                return 'tidak-hadir';
            }
            return 'tidak-hadir';
        }

        function getFilteredRows() {
            const query = searchInput ? searchInput.value.trim().toLocaleLowerCase('id') : '';
            const selectedStatus = statusSelect ? statusSelect.value : 'semua';
            const selectedDate = dateInput ? dateInput.value : '';

            return rows.filter((row) => {
                const office = String(row.dataset.office || '').toLowerCase();
                const rowStatus = String(row.dataset.status || '')
                        .trim()
                        .toLowerCase();
                const rowDate = row.dataset.date || '';
                const isPresent = row.dataset.isPresent === '1';
                const isLate = row.dataset.isLate === '1';
                const text = row.textContent.toLocaleLowerCase('id');
                const matchesStatus = selectedStatus === 'semua'
                    || (selectedStatus === 'hadir' && isPresent)
                    || (selectedStatus === 'tidak-hadir' && !isPresent)
                    || (selectedStatus === 'terlambat' && isLate)
                    || (selectedStatus === 'lembur' && rowStatus === 'lembur')
                    || (!row.dataset.isPresent && rowStatus === selectedStatus);

                return office === 'crog'
                    && (!selectedDate || rowDate === selectedDate)
                    && matchesStatus
                    && (!query || text.includes(query));
            });
        }

        function makeButton(label, options = {}) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            if (options.className) button.className = options.className;
            if (options.disabled) button.disabled = true;
            if (options.page === currentPage) {
                button.classList.add('active');
                button.setAttribute('aria-current', 'page');
            }
            if (Number.isInteger(options.page)) {
                button.setAttribute('aria-label', `Halaman ${options.page}`);
                button.addEventListener('click', () => {
                    currentPage = options.page;
                    render();
                });
            } else if (options.action === 'previous') {
                button.setAttribute('aria-label', 'Halaman sebelumnya');
                button.addEventListener('click', () => {
                    if (currentPage > 1) {
                        currentPage -= 1;
                        render();
                    }
                });
            } else if (options.action === 'next') {
                button.setAttribute('aria-label', 'Halaman berikutnya');
                button.addEventListener('click', () => {
                    currentPage += 1;
                    render();
                });
            }
            return button;
        }

        function getPageSequence(totalPages) {
            if (totalPages <= 7) {
                return Array.from({ length: totalPages }, (_, index) => index + 1);
            }

            const pages = [1];
            if (currentPage > 3) pages.push('…');
            const start = Math.max(2, currentPage - 1);
            const end = Math.min(totalPages - 1, currentPage + 1);
            for (let pageNo = start; pageNo <= end; pageNo += 1) pages.push(pageNo);
            if (currentPage < totalPages - 2) pages.push('…');
            pages.push(totalPages);
            return pages.filter((item, index, arr) => item === '…' ? index === 0 || arr[index - 1] !== '…' : true);
        }

        function renderPagination(totalPages, hasResults) {
            pagination.replaceChildren();
            pagination.hidden = !hasResults;
            if (!hasResults) return;

            pagination.appendChild(makeButton('Sebelumnya', {
                action: 'previous',
                disabled: currentPage <= 1,
            }));

            getPageSequence(totalPages).forEach((item) => {
                if (item === '…') {
                    const dots = document.createElement('span');
                    dots.className = 'owner-presensi-pagination-ellipsis';
                    dots.textContent = '…';
                    dots.setAttribute('aria-hidden', 'true');
                    pagination.appendChild(dots);
                } else {
                    pagination.appendChild(makeButton(String(item), { page: item }));
                }
            });

            pagination.appendChild(makeButton('Berikutnya', {
                action: 'next',
                disabled: currentPage >= totalPages,
            }));
        }

        function render() {
            const filteredRows = getFilteredRows();
            const totalPages = Math.max(1, Math.ceil(filteredRows.length / pageSize));
            currentPage = Math.min(Math.max(1, currentPage), totalPages);
            const startIndex = (currentPage - 1) * pageSize;
            const endIndex = Math.min(startIndex + pageSize, filteredRows.length);
            const pageRows = new Set(filteredRows.slice(startIndex, endIndex));

            rows.forEach((row) => {
                row.hidden = !pageRows.has(row);
            });

            if (emptyMessage) emptyMessage.hidden = filteredRows.length > 0;

            if (countLabel) {
                if (filteredRows.length === 0) {
                    countLabel.textContent = `Menampilkan 0 dari ${rows.length} data presensi`;
                } else {
                    countLabel.textContent = `Menampilkan ${startIndex + 1}–${endIndex} dari ${filteredRows.length} data presensi`;
                }
            }

            renderPagination(totalPages, filteredRows.length > 0);
            syncStatCards();
        }


        function syncStatCards() {
            const selectedStatus = statusSelect ? statusSelect.value : 'semua';
            statCards.forEach((card) => {
                const active = card.dataset.presensiStatFilter === selectedStatus;
                card.setAttribute('aria-pressed', String(active));
                card.classList.toggle('is-filter-active', active);
            });
        }

        function activateStatCard(card) {
            if (!statusSelect) return;
            statusSelect.value = card.dataset.presensiStatFilter || 'semua';
            currentPage = 1;
            render();
        }

        statCards.forEach((card) => {
            card.addEventListener('click', () => activateStatCard(card));
            card.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    activateStatCard(card);
                }
            });
        });

        function resetToFirstPage() {
            currentPage = 1;
            render();
        }

        if (searchInput) searchInput.addEventListener('input', resetToFirstPage);
        if (statusSelect) statusSelect.addEventListener('change', resetToFirstPage);
        if (dateInput) dateInput.addEventListener('change', resetToFirstPage);

        render();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPresensiPage, { once: true });
    } else {
        initPresensiPage();
    }
})();
