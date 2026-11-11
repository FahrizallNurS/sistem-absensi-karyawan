/* Riwayat Presensi Owner: date/status filters and dynamic pagination. */
document.addEventListener('DOMContentLoaded', function () {
    const start = document.getElementById('history-start');
    const end = document.getElementById('history-end');
    const status = document.getElementById('history-status');
    const reset = document.getElementById('history-reset');
    const tbody = document.getElementById('owner-history-body');
    const empty = document.getElementById('owner-history-empty');
    const count = document.getElementById('owner-history-count');
    const pagination = document.getElementById('owner-history-pagination');

    // Fail safely if this script is accidentally included on another page.
    if (!start || !end || !status || !reset || !tbody || !empty || !count || !pagination) {
        return;
    }

    const rows = Array.from(tbody.querySelectorAll('tr[data-history-date]'));
    const noDataRow = document.getElementById('owner-history-no-data-row');
    const defaultStart = '2026-10-01';
    const defaultEnd = '2026-10-31';
    const rowsPerPage = 5;
    let currentPage = 1;
    let filteredRows = [];

    function createPageButton(label, page, options = {}) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.className = 'owner-history-page-button';

        if (options.active) {
            button.classList.add('active');
            button.setAttribute('aria-current', 'page');
        }
        if (options.disabled) {
            button.disabled = true;
        }
        if (options.ariaLabel) {
            button.setAttribute('aria-label', options.ariaLabel);
        }

        if (typeof page === 'number' && !options.disabled) {
            button.addEventListener('click', function () {
                currentPage = page;
                renderHistory();
            });
        }
        return button;
    }

    function appendEllipsis() {
        const ellipsis = document.createElement('span');
        ellipsis.className = 'owner-history-pagination-ellipsis';
        ellipsis.textContent = '…';
        ellipsis.setAttribute('aria-hidden', 'true');
        pagination.appendChild(ellipsis);
    }

    function renderPagination(totalPages) {
        pagination.replaceChildren();
        // Keep the pagination area visible even when there is only one page.
        pagination.appendChild(createPageButton('Sebelumnya', currentPage - 1, {
            disabled: currentPage <= 1,
            ariaLabel: 'Halaman sebelumnya'
        }));

        let pageNumbers = [];
        if (totalPages <= 7) {
            pageNumbers = Array.from({ length: totalPages }, function (_, index) {
                return index + 1;
            });
        } else {
            const pages = new Set([1, totalPages, currentPage - 1, currentPage, currentPage + 1]);
            pageNumbers = Array.from(pages)
                .filter(function (page) { return page >= 1 && page <= totalPages; })
                .sort(function (a, b) { return a - b; });
        }

        let previousPage = 0;
        pageNumbers.forEach(function (page) {
            if (previousPage && page - previousPage > 1) {
                appendEllipsis();
            }
            pagination.appendChild(createPageButton(String(page), page, {
                active: page === currentPage,
                ariaLabel: 'Halaman ' + page
            }));
            previousPage = page;
        });

        pagination.appendChild(createPageButton('Selanjutnya', currentPage + 1, {
            disabled: currentPage >= totalPages,
            ariaLabel: 'Halaman selanjutnya'
        }));
    }

    function renderHistory() {
        const totalRows = filteredRows.length;
        const totalPages = Math.max(1, Math.ceil(totalRows / rowsPerPage));
        currentPage = Math.min(Math.max(currentPage, 1), totalPages);

        const startIndex = (currentPage - 1) * rowsPerPage;
        const endIndex = Math.min(startIndex + rowsPerPage, totalRows);
        const visiblePageRows = new Set(filteredRows.slice(startIndex, endIndex));

        rows.forEach(function (row) {
            row.hidden = !visiblePageRows.has(row);
        });

        if (noDataRow) {
            noDataRow.hidden = rows.length > 0;
        }
        empty.hidden = rows.length === 0 || totalRows > 0;
        count.textContent = totalRows === 0
            ? 'Menampilkan 0 dari 0 entri'
            : 'Menampilkan ' + (startIndex + 1) + '–' + endIndex + ' dari ' + totalRows + ' entri';

        renderPagination(totalPages);
    }

    function filterHistory() {
        filteredRows = rows.filter(function (row) {
            const rowDate = row.dataset.historyDate || '';
            const rowStatus = row.dataset.historyStatus || '';
            const matchStart = !start.value || rowDate >= start.value;
            const matchEnd = !end.value || rowDate <= end.value;
            const matchStatus = status.value === 'semua' || rowStatus === status.value;
            return matchStart && matchEnd && matchStatus;
        });
        currentPage = 1;
        renderHistory();
    }

    start.addEventListener('change', filterHistory);
    end.addEventListener('change', filterHistory);
    status.addEventListener('change', filterHistory);
    reset.addEventListener('click', function () {
        start.value = defaultStart;
        end.value = defaultEnd;
        status.value = 'semua';
        filterHistory();
    });

    filterHistory();
});
