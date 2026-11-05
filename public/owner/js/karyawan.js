(function () {
    'use strict';

    function initEmployeeDirectory() {
        const page = document.querySelector('.owner-directory-page');
        if (!page || page.dataset.employeeDirectoryReady === 'true') return;
        page.dataset.employeeDirectoryReady = 'true';

        const search = page.querySelector('#employee-search');
        const statusButtons = Array.from(page.querySelectorAll('[data-employee-status]'));
        const rows = Array.from(page.querySelectorAll('[data-employee-row]'));
        const empty = page.querySelector('#employee-empty');
        const count = page.querySelector('#employee-count');
        const pagination = page.querySelector('[data-employee-pagination]');
        const previousButton = page.querySelector('[data-employee-prev]');
        const pageButtons = page.querySelector('[data-employee-pages]');
        const nextButton = page.querySelector('[data-employee-next]');
        const pageSize = 5;
        let selectedStatus = 'semua';
        let currentPage = 1;
        let filteredRows = [];

        function normalize(value) {
            return String(value || '').toLowerCase().trim();
        }

        function isCrog(row) {
            const office = normalize(row.dataset.office).replace(/[^a-z0-9]/g, '');
            return office === 'crog' || office === 'croginternational';
        }

        function renderPageButtons(totalPages) {
            if (!pageButtons) return;
            pageButtons.replaceChildren();

            function addPage(number) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = String(number);
                button.dataset.employeePage = String(number);
                button.setAttribute('aria-label', 'Halaman ' + number);
                if (number === currentPage) {
                    button.classList.add('is-active');
                    button.setAttribute('aria-current', 'page');
                }
                pageButtons.appendChild(button);
            }

            function addEllipsis() {
                const span = document.createElement('span');
                span.className = 'owner-directory-page-ellipsis';
                span.textContent = '…';
                span.setAttribute('aria-hidden', 'true');
                pageButtons.appendChild(span);
            }

            if (totalPages <= 7) {
                for (let number = 1; number <= totalPages; number++) addPage(number);
                return;
            }

            addPage(1);
            if (currentPage > 3) addEllipsis();
            const first = Math.max(2, currentPage - 1);
            const last = Math.min(totalPages - 1, currentPage + 1);
            for (let number = first; number <= last; number++) addPage(number);
            if (currentPage < totalPages - 2) addEllipsis();
            addPage(totalPages);
        }

        function render() {
            const query = search ? normalize(search.value) : '';
            filteredRows = rows.filter(function (row) {
                const matchesOffice = isCrog(row);
                const matchesStatus = selectedStatus === 'semua' || normalize(row.dataset.status) === selectedStatus;
                const matchesSearch = normalize(row.textContent).includes(query);
                return matchesOffice && matchesStatus && matchesSearch;
            });

            const totalPages = Math.max(1, Math.ceil(filteredRows.length / pageSize));
            currentPage = Math.min(Math.max(1, currentPage), totalPages);
            const startIndex = (currentPage - 1) * pageSize;
            const endIndex = Math.min(startIndex + pageSize, filteredRows.length);
            const shownRows = new Set(filteredRows.slice(startIndex, endIndex));

            rows.forEach(function (row) {
                row.hidden = !shownRows.has(row);
            });

            if (empty) empty.hidden = filteredRows.length !== 0;
            if (count) {
                count.textContent = filteredRows.length === 0
                    ? 'Menampilkan 0 dari 0 karyawan'
                    : 'Menampilkan ' + (startIndex + 1) + '–' + endIndex + ' dari ' + filteredRows.length + ' karyawan';
            }

            renderPageButtons(totalPages);
            if (previousButton) previousButton.disabled = currentPage <= 1 || filteredRows.length === 0;
            if (nextButton) nextButton.disabled = currentPage >= totalPages || filteredRows.length === 0;
            if (pagination) pagination.hidden = false;
        }

        if (search) search.addEventListener('input', function () { currentPage = 1; render(); });

        statusButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                selectedStatus = button.dataset.employeeStatus || 'semua';
                currentPage = 1;
                statusButtons.forEach(function (item) {
                    const active = item === button;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-pressed', String(active));
                });
                render();
            });
        });

        if (previousButton) previousButton.addEventListener('click', function () {
            if (currentPage > 1) { currentPage--; render(); }
        });
        if (nextButton) nextButton.addEventListener('click', function () {
            const totalPages = Math.max(1, Math.ceil(filteredRows.length / pageSize));
            if (currentPage < totalPages) { currentPage++; render(); }
        });
        if (pageButtons) pageButtons.addEventListener('click', function (event) {
            const button = event.target.closest('[data-employee-page]');
            if (!button) return;
            const requestedPage = Number(button.dataset.employeePage);
            if (Number.isInteger(requestedPage) && requestedPage > 0) {
                currentPage = requestedPage;
                render();
            }
        });

        render();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEmployeeDirectory, { once: true });
    } else {
        initEmployeeDirectory();
    }
})();
