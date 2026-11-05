// Menampilkan nama Owner dari halaman Kelola Profil
(function () {
    const greeting = document.querySelector('[data-owner-greeting]');

    if (!greeting) return;

    function updateGreeting() {
        let ownerName = 'Jamal Pratama';

        try {
            const savedProfile = JSON.parse(
                window.localStorage.getItem('ownerProfileData') || '{}'
            );

            if (
                savedProfile &&
                typeof savedProfile.full_name === 'string' &&
                savedProfile.full_name.trim() !== ''
            ) {
                ownerName = savedProfile.full_name.trim();
            }
        } catch (error) {
            // Gunakan nama default jika data profil tidak dapat dibaca.
        }

        greeting.textContent = 'Hi, ' + ownerName + '!';
    }

    updateGreeting();

    // Memperbarui sapaan jika profil diubah dari tab browser lain.
    window.addEventListener('storage', function (event) {
        if (event.key === 'ownerProfileData') {
            updateGreeting();
        }
    });
})();

(function () {
    'use strict';

    const chart = document.querySelector('[data-owner-chart]');

    if (chart) {
        const configNode = document.getElementById('owner-dashboard-chart-data');
        const description = chart.querySelector('[data-chart-description]');
        const emptyState = chart.querySelector('[data-chart-empty]');
        const visual = chart.querySelector('[data-chart-visual]');
        const legend = chart.querySelector('.owner-chart-legend');
        const gridGroup = chart.querySelector('[data-chart-grid]');
        const yLabelsGroup = chart.querySelector('[data-chart-y-labels]');
        const area = chart.querySelector('[data-chart-area]');
        const hadirLine = chart.querySelector('[data-chart-line="hadir"]');
        const tidakLine = chart.querySelector('[data-chart-line="tidak-hadir"]');
        const hadirPoints = chart.querySelector('[data-chart-points="hadir"]');
        const tidakPoints = chart.querySelector('[data-chart-points="tidak-hadir"]');
        const xLabelsGroup = chart.querySelector('[data-chart-x-labels]');

        let chartData = {};

        try {
            chartData = JSON.parse(configNode?.textContent || '{}');
        } catch (error) {
            chartData = {};
            console.error('Konfigurasi grafik dashboard tidak dapat dibaca.', error);
        }

        const bounds = {
            left: 76,
            right: 690,
            top: 32,
            bottom: 184
        };

        const unavailableMessages = {
            week: 'Riwayat presensi 7 hari terakhir belum tersedia pada sumber data saat ini.',
            month: 'Riwayat presensi 30 hari terakhir belum tersedia pada sumber data saat ini.'
        };

        function createSvgElement(tagName, attributes) {
            const element = document.createElementNS('http://www.w3.org/2000/svg', tagName);

            Object.entries(attributes).forEach(function ([key, value]) {
                element.setAttribute(key, String(value));
            });

            return element;
        }

        function clearChart() {
            if (gridGroup) gridGroup.replaceChildren();
            if (yLabelsGroup) yLabelsGroup.replaceChildren();
            if (hadirPoints) hadirPoints.replaceChildren();
            if (tidakPoints) tidakPoints.replaceChildren();
            if (xLabelsGroup) xLabelsGroup.replaceChildren();
            if (area) area.setAttribute('points', '');
            if (hadirLine) hadirLine.setAttribute('points', '');
            if (tidakLine) tidakLine.setAttribute('points', '');
        }

        function updatePeriodButtons(period) {
            chart.querySelectorAll('[data-owner-chart-period]').forEach(function (button) {
                const isActive = button.dataset.ownerChartPeriod === period;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', String(isActive));
            });
        }

        function renderChart(period) {
            const selected = chartData[period];
            updatePeriodButtons(period);

            const validData = selected
                && Array.isArray(selected.labels)
                && Array.isArray(selected.hadir)
                && Array.isArray(selected.tidak)
                && selected.labels.length > 0
                && selected.labels.length === selected.hadir.length
                && selected.labels.length === selected.tidak.length;

            if (!validData) {
                clearChart();
                if (description) {
                    description.textContent = period === 'today'
                        ? 'Belum ada data presensi untuk hari ini.'
                        : 'Grafik berdasarkan catatan presensi pada periode terpilih.';
                }
                if (emptyState) {
                    emptyState.textContent = unavailableMessages[period]
                        || 'Data presensi untuk periode ini belum tersedia.';
                    emptyState.hidden = false;
                }
                if (visual) visual.hidden = true;
                if (legend) legend.hidden = true;
                return;
            }

            if (emptyState) emptyState.hidden = true;
            if (visual) visual.hidden = false;
            if (legend) legend.hidden = false;
            if (description) description.textContent = selected.description || '';

            const values = selected.hadir.concat(selected.tidak).map(function (value) {
                const numeric = Number(value);
                return Number.isFinite(numeric) && numeric >= 0 ? numeric : 0;
            });
            const maxValue = Math.max(1, ...values);
            const tickStep = Math.max(1, Math.ceil(maxValue / 5));
            const yMax = tickStep * 5;
            const labelCount = selected.labels.length;
            const xStep = labelCount > 1
                ? (bounds.right - bounds.left) / (labelCount - 1)
                : 0;

            function pointFor(value, index) {
                const safeValue = Math.max(0, Number(value) || 0);
                return {
                    x: labelCount > 1
                        ? bounds.left + (index * xStep)
                        : (bounds.left + bounds.right) / 2,
                    y: bounds.bottom - ((safeValue / yMax) * (bounds.bottom - bounds.top))
                };
            }

            function pointString(series) {
                return series.map(function (value, index) {
                    const point = pointFor(value, index);
                    return point.x + ',' + point.y;
                }).join(' ');
            }

            gridGroup.replaceChildren();
            yLabelsGroup.replaceChildren();

            for (let tick = 0; tick <= 5; tick += 1) {
                const value = yMax - (tick * tickStep);
                const y = bounds.top + ((bounds.bottom - bounds.top) / 5) * tick;

                gridGroup.appendChild(createSvgElement('line', {
                    x1: bounds.left - 12,
                    y1: y,
                    x2: bounds.right,
                    y2: y
                }));

                const label = createSvgElement('text', {
                    x: bounds.left - 20,
                    y: y + 4,
                    'text-anchor': 'end'
                });
                label.textContent = String(value);
                yLabelsGroup.appendChild(label);
            }

            hadirLine.setAttribute('points', pointString(selected.hadir));
            tidakLine.setAttribute('points', pointString(selected.tidak));

            const hadirCoords = selected.hadir.map(function (value, index) {
                const point = pointFor(value, index);
                return point.x + ',' + point.y;
            });

            const areaPoints = hadirCoords.join(' ')
                + ' ' + bounds.right + ',' + bounds.bottom
                + ' ' + bounds.left + ',' + bounds.bottom;
            area.setAttribute('points', areaPoints);

            [
                { group: hadirPoints, values: selected.hadir, key: 'hadir' },
                { group: tidakPoints, values: selected.tidak, key: 'tidak-hadir' }
            ].forEach(function (series) {
                series.group.replaceChildren();

                series.values.forEach(function (value, index) {
                    const point = pointFor(value, index);
                    const dot = createSvgElement('circle', {
                        cx: point.x,
                        cy: point.y,
                        r: 4,
                        class: 'owner-chart-dot owner-chart-dot-' + series.key
                    });
                    const title = createSvgElement('title', {});
                    title.textContent = selected.labels[index] + ': ' + value;
                    dot.appendChild(title);
                    series.group.appendChild(dot);
                });
            });

            xLabelsGroup.replaceChildren();
            selected.labels.forEach(function (label, index) {
                const text = createSvgElement('text', {
                    x: pointFor(0, index).x,
                    y: 218,
                    class: 'owner-chart-x-label'
                });
                text.textContent = String(label);
                xLabelsGroup.appendChild(text);
            });
        }

        chart.querySelectorAll('[data-owner-chart-period]').forEach(function (button) {
            button.addEventListener('click', function () {
                renderChart(button.dataset.ownerChartPeriod);
            });
        });

        renderChart(chartData.today ? 'today' : 'week');
    }

    // Pagination aktivitas presensi terbaru.
    (function initAttendancePagination() {
        const table = document.querySelector('.owner-attendance-table');
        if (!table) return;

        const rows = Array.from(table.querySelectorAll('tbody tr[data-dashboard-attendance-row]'));
        const noRows = table.querySelector('[data-dashboard-empty-row]');
        const footer = table.closest('.owner-activity-card')?.querySelector('.owner-table-footer');
        const summary = footer?.querySelector('[data-dashboard-summary]');
        const pagination = footer?.querySelector('.owner-pagination');

        if (!footer || !summary || !pagination) return;

        const pageSize = 5;
        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        let currentPage = 1;

        function makeButton(label, page, options) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;

            if (options?.active) {
                button.classList.add('is-active');
                button.setAttribute('aria-current', 'page');
            }

            if (options?.disabled) button.disabled = true;
            if (Number.isInteger(page)) button.dataset.page = String(page);
            return button;
        }

        function renderPagination() {
            pagination.replaceChildren();
            pagination.appendChild(makeButton('Sebelumnya', currentPage - 1, {
                disabled: currentPage === 1
            }));

            for (let page = 1; page <= totalPages; page += 1) {
                pagination.appendChild(makeButton(String(page), page, {
                    active: page === currentPage
                }));
            }

            pagination.appendChild(makeButton('Selanjutnya', currentPage + 1, {
                disabled: currentPage === totalPages
            }));
            pagination.hidden = total === 0;
        }

        function renderPage(page) {
            currentPage = Math.min(Math.max(page, 1), totalPages);
            const startIndex = (currentPage - 1) * pageSize;
            const endIndex = Math.min(startIndex + pageSize, total);

            rows.forEach(function (row, index) {
                row.hidden = index < startIndex || index >= endIndex;
            });

            if (noRows) noRows.hidden = total !== 0;

            if (total === 0) {
                summary.textContent = 'Belum ada aktivitas presensi.';
            } else {
                summary.innerHTML = 'Menampilkan <strong>'
                    + (startIndex + 1) + '–' + endIndex
                    + '</strong> dari <strong>' + total + '</strong> aktivitas';
            }

            renderPagination();
        }

        pagination.addEventListener('click', function (event) {
            const button = event.target.closest('button[data-page]');
            if (!button || button.disabled) return;
            renderPage(Number(button.dataset.page));
        });

        renderPage(1);
    })();
})();
