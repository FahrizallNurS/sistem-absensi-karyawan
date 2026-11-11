document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('owner-login-form');
    const email = document.getElementById('owner-login-email');
    const password = document.getElementById('owner-login-password');
    const toggle = document.getElementById('owner-login-password-toggle');
    const feedback = document.getElementById('owner-login-feedback');

    if (!form || !email || !password || !toggle || !feedback) return;

    toggle.addEventListener('click', function () {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
    });

    function showFieldError(field, message) {
        const wrapper = field.closest('.owner-login-input-wrap');
        const error = form.querySelector('[data-error-for="' + field.name + '"]');
        if (wrapper) wrapper.classList.toggle('is-invalid', Boolean(message));
        if (error) error.textContent = message || '';
    }

    [email, password].forEach(function (field) {
        field.addEventListener('input', function () {
            showFieldError(field, '');
            feedback.hidden = true;
            feedback.textContent = '';
        });
    });

    form.addEventListener('submit', function (event) {
        feedback.hidden = true;
        feedback.textContent = '';

        let valid = true;
        const emailValue = email.value.trim();

        if (!emailValue) {
            showFieldError(email, 'Email wajib diisi.');
            valid = false;
        } else if (!email.validity.valid) {
            showFieldError(email, 'Masukkan alamat email dengan format yang benar.');
            valid = false;
        } else {
            showFieldError(email, '');
        }

        if (!password.value) {
            showFieldError(password, 'Password wajib diisi.');
            valid = false;
        } else {
            showFieldError(password, '');
        }

        if (!valid) {
            event.preventDefault();
            const firstInvalid = form.querySelector('.is-invalid input');
            if (firstInvalid) firstInvalid.focus();
            return;
        }

        // Form yang valid dibiarkan melakukan POST ke endpoint login Laravel.
        const submitButton = form.querySelector('.owner-login-submit');
        if (submitButton) {
            submitButton.disabled = true;
            const label = submitButton.querySelector('span');
            if (label) label.textContent = 'Memeriksa...';
        }
    });
});
