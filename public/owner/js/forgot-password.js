document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const form = document.getElementById('owner-forgot-form');
    const email = document.getElementById('owner-forgot-email');
    const inputWrap = document.getElementById('owner-forgot-email-wrap');
    const error = document.getElementById('owner-forgot-email-error');
    const success = document.getElementById('owner-forgot-success');
    const submitButton = document.getElementById('owner-forgot-submit');

    if (!form || !email || !inputWrap || !error || !success || !submitButton) return;

    function clearError() {
        inputWrap.classList.remove('is-invalid');
        email.setAttribute('aria-invalid', 'false');
        error.textContent = '';
    }

    function showError(message) {
        inputWrap.classList.add('is-invalid');
        email.setAttribute('aria-invalid', 'true');
        error.textContent = message;
    }

    email.addEventListener('input', clearError);

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearError();

        const value = email.value.trim();

        if (!value) {
            showError('Alamat email wajib diisi.');
            email.focus();
            return;
        }

        if (!email.validity.valid) {
            showError('Masukkan alamat email dengan format yang benar.');
            email.focus();
            return;
        }

        // Tahap frontend: tidak ada email yang dikirim sampai endpoint backend tersedia.
        form.classList.add('is-complete');
        success.hidden = false;
        success.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
});
