document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('.owner-submissions-page');
    if (!page) return;

    const config = JSON.parse(page.dataset.ownerSubmissionsConfig || '{}');
    const requests = config.rows || [];

    const search = document.getElementById('submission-search');
    const status = document.getElementById('submission-status');
    const month = document.getElementById('submission-month');
    const rows = Array.from(document.querySelectorAll('[data-submission-row]'));
    const pagination = document.getElementById('submission-pagination');
    const empty = document.getElementById('submission-empty');
    const count = document.getElementById('submission-count');

    const modal = document.getElementById('owner-request-modal');
    const closeButton = modal.querySelector('.owner-request-modal-footer [data-close-request]');
    const attachmentSection = document.getElementById('modal-attachment-section');
    const employeeAttachmentRow = document.getElementById('modal-employee-attachment-row');
    const approvalAttachmentRow = document.getElementById('modal-approval-attachment-row');
    const employeeAttachmentView = document.getElementById('modal-attachment-view');
    const approvalAttachmentView = document.getElementById('modal-approval-attachment-view');
    const attachmentPreview = document.getElementById('modal-attachment-preview');
    const attachmentPreviewTitle = document.getElementById('modal-attachment-preview-title');
    const attachmentPreviewStage = document.getElementById('modal-attachment-preview-stage');
    const attachmentImage = document.getElementById('modal-attachment-image');
    const attachmentFrame = document.getElementById('modal-attachment-frame');
    const attachmentPreviewClose = document.getElementById('modal-attachment-preview-close');
    const attachmentZoomControls = document.getElementById('modal-attachment-zoom-controls');
    const attachmentZoomOut = document.getElementById('modal-attachment-zoom-out');
    const attachmentZoomIn = document.getElementById('modal-attachment-zoom-in');
    const attachmentZoomFit = document.getElementById('modal-attachment-zoom-fit');
    const attachmentZoomLevel = document.getElementById('modal-attachment-zoom-level');
    const attachmentPreviewHint = document.getElementById('modal-attachment-preview-hint');
    const attachmentBaseUrl = (config.attachment_base_url || '').replace(/\/$/, '');

    const pageSize = 5;
    let currentPage = 1;
    let filteredRows = [];
    let currentRequest = null;
    let previousFocus = null;

    function filterSubmissions() {
        const query = search ? search.value.trim().toLowerCase() : '';
        const selectedStatus = status ? status.value : 'semua';
        const selectedMonth = month ? month.value : '';

        filteredRows = rows.filter(function (row) {
            const matchesOffice = row.dataset.office === 'crog';
            const matchesStatus =
                selectedStatus === 'semua' || row.dataset.status === selectedStatus;
            const matchesMonth =
                !selectedMonth || row.dataset.month === selectedMonth;
            const matchesSearch = row.textContent.toLowerCase().includes(query);

            return matchesOffice && matchesStatus && matchesMonth && matchesSearch;
        });

        currentPage = 1;
        renderTable();
    }

    function renderPagination(pageCount) {
        if (!pagination) return;
        pagination.replaceChildren();

        const previous = document.createElement('button');
        previous.type = 'button';
        previous.textContent = 'Sebelumnya';
        previous.disabled = currentPage <= 1;
        previous.setAttribute('aria-label', 'Halaman sebelumnya');
        previous.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage -= 1;
                renderTable();
            }
        });
        pagination.appendChild(previous);

        for (let pageNumber = 1; pageNumber <= pageCount; pageNumber += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = String(pageNumber);
            button.classList.toggle('is-active', pageNumber === currentPage);
            if (pageNumber === currentPage) {
                button.setAttribute('aria-current', 'page');
            }
            button.setAttribute('aria-label', 'Halaman ' + pageNumber);
            button.addEventListener('click', function () {
                currentPage = pageNumber;
                renderTable();
            });
            pagination.appendChild(button);
        }

        const next = document.createElement('button');
        next.type = 'button';
        next.textContent = 'Berikutnya ›';
        next.disabled = currentPage >= pageCount;
        next.setAttribute('aria-label', 'Halaman berikutnya');
        next.addEventListener('click', function () {
            if (currentPage < pageCount) {
                currentPage += 1;
                renderTable();
            }
        });
        pagination.appendChild(next);
    }

    function renderTable() {
        const total = filteredRows.length;
        const pageCount = Math.max(1, Math.ceil(total / pageSize));
        if (currentPage > pageCount) currentPage = pageCount;

        const firstIndex = total === 0 ? 0 : (currentPage - 1) * pageSize;
        const lastIndex = Math.min(firstIndex + pageSize, total);
        const visibleRows = new Set(filteredRows.slice(firstIndex, lastIndex));

        rows.forEach(function (row) {
            row.hidden = !visibleRows.has(row);
        });

        if (empty) empty.hidden = total !== 0;

        if (count) {
            if (total === 0) {
                count.textContent = 'Menampilkan 0 dari 0 data pengajuan';
            } else {
                count.textContent =
                    'Menampilkan ' + (firstIndex + 1) + '–' + lastIndex +
                    ' dari ' + total + ' data pengajuan';
            }
        }

        renderPagination(pageCount);
    }

    function setText(id, value) {
        const element = document.getElementById(id);
        if (element) element.textContent = value || '—';
    }

    function fileType(filename) {
        const extension = (String(filename || '').split('.').pop() || '').toUpperCase();
        return extension || 'FILE';
    }

    let currentImageZoom = 1;

    function isImageAttachment(filename) {
        return /\.(jpe?g|png|gif|webp|bmp|svg)$/i.test(String(filename || ''));
    }

    function updateImageZoom() {
        if (!attachmentImage || attachmentImage.hidden || !attachmentImage.naturalWidth || !attachmentPreviewStage) {
            return;
        }

        // Skala 100% berarti gambar pas dengan area pratinjau yang tersedia.
        const availableWidth = Math.max(120, attachmentPreviewStage.clientWidth - 24);
        const availableHeight = Math.max(120, attachmentPreviewStage.clientHeight - 24);
        const fitScale = Math.min(
            availableWidth / attachmentImage.naturalWidth,
            availableHeight / attachmentImage.naturalHeight
        );
        const renderedWidth = Math.max(1, Math.round(attachmentImage.naturalWidth * fitScale * currentImageZoom));

        attachmentImage.style.width = renderedWidth + 'px';
        attachmentImage.style.height = 'auto';
        attachmentZoomLevel.textContent = Math.round(currentImageZoom * 100) + '%';
        attachmentZoomOut.disabled = currentImageZoom <= 0.25;
        attachmentZoomIn.disabled = currentImageZoom >= 3;
    }

    function openAttachment(filename, label) {
        if (!filename) return;

        // File berada di public/owner/documents; pertahankan dukungan nama file sederhana.
        const encodedFilename = String(filename).split('/').map(encodeURIComponent).join('/');
        const fileUrl = attachmentBaseUrl + '/' + encodedFilename;

        attachmentPreview.hidden = false;
        attachmentPreviewTitle.textContent = 'Pratinjau: ' + (label || filename);
        attachmentPreviewStage.scrollTop = 0;
        attachmentPreviewStage.scrollLeft = 0;
        attachmentImage.hidden = true;
        attachmentFrame.hidden = true;
        attachmentZoomControls.hidden = true;
        attachmentPreviewHint.hidden = true;
        attachmentImage.removeAttribute('src');
        attachmentFrame.src = 'about:blank';
        attachmentImage.style.width = '';
        attachmentImage.style.height = '';
        currentImageZoom = 1;

        if (isImageAttachment(filename)) {
            attachmentPreviewStage.classList.add('is-image');
            attachmentImage.alt = 'Pratinjau ' + (label || filename);
            attachmentImage.hidden = false;
            attachmentZoomControls.hidden = false;
            attachmentPreviewHint.hidden = false;
            attachmentPreviewHint.textContent = 'Gunakan tombol − dan + untuk mengatur ukuran gambar. Saat gambar diperbesar, gulir area pratinjau untuk melihat bagian lainnya.';
            attachmentImage.onload = function () {
                attachmentPreviewStage.scrollTop = 0;
                attachmentPreviewStage.scrollLeft = 0;
                updateImageZoom();
            };
            attachmentImage.onerror = function () {
                attachmentImage.hidden = true;
                attachmentZoomControls.hidden = true;
                attachmentPreviewHint.hidden = false;
                attachmentPreviewHint.textContent = 'Gambar tidak dapat dimuat sebagai gambar. File dibuka melalui penampil browser jika formatnya didukung.';
                attachmentFrame.hidden = false;
                attachmentFrame.src = fileUrl;
            };
            attachmentImage.src = fileUrl;
        } else {
            attachmentPreviewStage.classList.remove('is-image');
            attachmentFrame.hidden = false;
            attachmentFrame.src = fileUrl;
            attachmentPreviewHint.hidden = false;
            attachmentPreviewHint.textContent = 'Untuk PDF, gunakan kontrol zoom bawaan penampil PDF pada area dokumen.';
        }

        attachmentPreview.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function resetAttachmentPreview() {
        attachmentPreview.hidden = true;
        attachmentImage.onload = null;
        attachmentImage.onerror = null;
        attachmentImage.removeAttribute('src');
        attachmentImage.hidden = true;
        attachmentImage.style.width = '';
        attachmentImage.style.height = '';
        attachmentFrame.src = 'about:blank';
        attachmentFrame.hidden = true;
        attachmentZoomControls.hidden = true;
        attachmentPreviewHint.hidden = true;
        attachmentPreviewStage.classList.remove('is-image');
        currentImageZoom = 1;
        attachmentZoomLevel.textContent = '100%';
        attachmentPreviewTitle.textContent = 'Pratinjau Lampiran';
    }

    function openRequest(requestCode, trigger) {
        const item = requests.find(function (entry) {
            return entry.request_code === requestCode;
        });
        if (!item) return;

        currentRequest = item;
        previousFocus = trigger;

        setText('owner-request-modal-title', 'Detail Pengajuan ' + (config.label || ''));
        setText('modal-avatar', item.initials);
        setText('modal-employee-name', item.employee_name);
        setText('modal-employee-meta', item.employee_id);
        setText('modal-info-name', item.employee_name);
        setText('modal-info-id', item.employee_id);
        setText('modal-info-position', item.position);
        setText('modal-kind-label', config.kind_label);
        setText('modal-kind', item.kind);
        setText('modal-start-label', config.start_label);
        setText('modal-start-value', item.start_value);
        setText('modal-end-label', config.end_label);
        setText('modal-end-value', item.end_value);
        setText('modal-detail-value-label', config.detail_value_label);
        setText('modal-detail-value', item.detail_value);
        setText('modal-submitted', item.submitted_label);
        setText('modal-reason-label', config.reason_label);
        setText('modal-reason', item.reason);

        const statusBadge = document.getElementById('modal-status');
        statusBadge.className = 'owner-submission-status status-' + item.status_key;
        statusBadge.replaceChildren();
        const statusText = document.createElement('span');
        statusText.textContent = item.status;
        statusBadge.appendChild(statusText);

        resetAttachmentPreview();

        const hasEmployeeAttachment = Boolean(item.attachment);
        employeeAttachmentRow.hidden = !hasEmployeeAttachment;
        attachmentSection.hidden = !hasEmployeeAttachment && config.type !== 'reimbursement';

        if (hasEmployeeAttachment) {
            setText('modal-attachment-name', item.attachment);
            setText('modal-attachment-size', item.attachment_size);
            setText('modal-attachment-type', fileType(item.attachment));
            employeeAttachmentView.hidden = false;
        } else {
            setText('modal-attachment-name', 'Lampiran tidak tersedia');
            setText('modal-attachment-size', '');
            employeeAttachmentView.hidden = true;
        }

        const isReimbursement = config.type === 'reimbursement';
        approvalAttachmentRow.hidden = !isReimbursement;

        if (isReimbursement) {
            if (item.approval_attachment) {
                setText('modal-approval-attachment-name', item.approval_attachment);
                setText('modal-approval-attachment-size', item.approval_attachment_size || 'File dummy persetujuan Admin');
                setText('modal-approval-attachment-type', fileType(item.approval_attachment));
                approvalAttachmentView.hidden = false;
            } else {
                setText('modal-approval-attachment-name', 'Belum tersedia');
                setText('modal-approval-attachment-size', 'Bukti persetujuan tersedia setelah pengajuan disetujui Admin.');
                setText('modal-approval-attachment-type', '—');
                approvalAttachmentView.hidden = true;
            }
        }

        const processingMessages = {
            menunggu: 'Pengajuan ini masih menunggu pemrosesan oleh Admin.',
            disetujui: 'Pengajuan ini telah disetujui oleh Admin.',
            ditolak: 'Pengajuan ini telah ditolak oleh Admin.'
        };

        const processing = document.getElementById('modal-processing');
        processing.textContent = processingMessages[item.status_key] || '';
        processing.className = 'owner-request-processing processing-' + item.status_key;

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('owner-request-modal-open');

        if (closeButton) closeButton.focus();
    }

    function closeRequest() {
        if (modal.hidden) return;

        resetAttachmentPreview();
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('owner-request-modal-open');

        if (previousFocus) previousFocus.focus();
        currentRequest = null;
    }

    rows.forEach(function (row) {
        const button = row.querySelector('[data-open-request]');
        if (!button) return;

        button.addEventListener('click', function () {
            openRequest(button.dataset.openRequest, button);
        });
    });

    // Modal hanya ditutup oleh tombol "Tutup" di footer.
    if (closeButton) closeButton.addEventListener('click', closeRequest);

    employeeAttachmentView.addEventListener('click', function () {
        if (currentRequest && currentRequest.attachment) {
            const label = config.type === 'izin'
                ? 'Lampiran Surat'
                : (config.type === 'reimbursement' ? 'Nota dari Karyawan' : 'Lampiran Pengajuan');
            openAttachment(currentRequest.attachment, label);
        }
    });

    approvalAttachmentView.addEventListener('click', function () {
        if (currentRequest && currentRequest.approval_attachment) {
            openAttachment(
                currentRequest.approval_attachment,
                'Bukti Reimbursement yang Disetujui Admin'
            );
        }
    });

    attachmentZoomOut.addEventListener('click', function () {
        currentImageZoom = Math.max(0.25, Math.round((currentImageZoom - 0.25) * 100) / 100);
        updateImageZoom();
    });

    attachmentZoomIn.addEventListener('click', function () {
        currentImageZoom = Math.min(3, Math.round((currentImageZoom + 0.25) * 100) / 100);
        updateImageZoom();
    });

    attachmentZoomFit.addEventListener('click', function () {
        currentImageZoom = 1;
        attachmentPreviewStage.scrollTop = 0;
        attachmentPreviewStage.scrollLeft = 0;
        updateImageZoom();
    });

    window.addEventListener('resize', function () {
        if (!attachmentPreview.hidden && !attachmentImage.hidden) updateImageZoom();
    });

    attachmentPreviewClose.addEventListener('click', resetAttachmentPreview);

    if (search) search.addEventListener('input', filterSubmissions);
    if (status) status.addEventListener('change', filterSubmissions);
    if (month) month.addEventListener('change', filterSubmissions);

    filterSubmissions();
});
