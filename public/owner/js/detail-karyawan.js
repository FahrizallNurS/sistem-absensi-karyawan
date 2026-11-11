document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('owner-document-modal');
    const closeButton = document.getElementById('owner-document-modal-close');
    const title = document.getElementById('owner-document-modal-title');
    const filename = document.getElementById('owner-document-modal-filename');
    const image = document.getElementById('owner-document-modal-image');
    const pdf = document.getElementById('owner-document-modal-pdf');
    const error = document.getElementById('owner-document-modal-error');
    const openButtons = Array.from(document.querySelectorAll('[data-owner-document-open]'));

    if (!modal || !closeButton || !title || !filename || !image || !pdf || !error) {
        return;
    }

    function resetPreview() {
        image.hidden = true;
        image.removeAttribute('src');
        pdf.hidden = true;
        pdf.removeAttribute('src');
        error.hidden = true;
    }

    function openPreview(button) {
        const documentName = button.dataset.documentName || 'Dokumen Pendukung';
        const documentFilename = button.dataset.documentFilename || '';
        const documentUrl = button.dataset.documentUrl || '';
        const documentType = (button.dataset.documentType || '').toLowerCase();
        const isPdf = documentType === 'pdf' || documentType === 'application/pdf' || /\.pdf(?:$|[?#])/i.test(documentUrl);

        resetPreview();
        title.textContent = documentName;
        filename.textContent = documentFilename;

        if (!documentUrl) {
            error.hidden = false;
        } else if (isPdf) {
            pdf.src = documentUrl;
            pdf.hidden = false;
        } else {
            image.alt = documentName + ' — ' + documentFilename;
            image.src = documentUrl;
            image.hidden = false;
            image.onerror = function () {
                image.hidden = true;
                error.hidden = false;
            };
        }

        modal.hidden = false;
        document.body.classList.add('owner-document-modal-open');
        closeButton.focus();
    }

    function closePreview() {
        modal.hidden = true;
        document.body.classList.remove('owner-document-modal-open');
        resetPreview();
    }

    openButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            openPreview(button);
        });
    });

    // Modal ditutup hanya melalui tombol silang. Tidak ada handler untuk backdrop atau tombol Escape.
    closeButton.addEventListener('click', closePreview);
});
