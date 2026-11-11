document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const form = document.getElementById('owner-forgot-form');
    const email = document.getElementById('owner-forgot-email');
    const emailError = document.getElementById('owner-forgot-email-error');
    const resetFields = document.getElementById('owner-forgot-reset-fields');
    const code = document.getElementById('owner-forgot-code');
    const password = document.getElementById('owner-forgot-password');
    const confirmation = document.getElementById('owner-forgot-password-confirmation');
    const passwordStrength = document.getElementById('owner-forgot-password-strength');
    const passwordMatch = document.getElementById('owner-forgot-password-match');
    const feedback = document.getElementById('owner-forgot-feedback');
    const submit = document.getElementById('owner-forgot-submit');
    const submitLabel = document.getElementById('owner-forgot-submit-label');
    const resend = document.getElementById('owner-forgot-resend');
    const changeEmail = document.getElementById('owner-forgot-change-email');
    if (!form || !email || !resetFields || !code || !password || !confirmation || !feedback || !submit) return;

    let codeRequested = false;
    let feedbackTimeout = null;

    function updatePasswordStrength(value) {
        const hasLetter = /[A-Za-z]/.test(value);
        const hasNumber = /\d/.test(value);
        const hasUpper = /[A-Z]/.test(value);
        const hasLower = /[a-z]/.test(value);
        const hasSymbol = /[^A-Za-z0-9]/.test(value);
        let level = 'empty';
        let label = 'Belum diisi';

        if (value.length > 0 && (value.length < 8 || !hasLetter || !hasNumber)) {
            level = 'weak';
            label = 'Lemah';
        } else if (value.length >= 12 && hasUpper && hasLower && hasNumber && hasSymbol) {
            level = 'strong';
            label = 'Kuat';
        } else if (value.length >= 9 || (value.length >= 8 && hasUpper && hasLower && hasNumber && hasSymbol)) {
            level = 'good';
            label = 'Baik';
        } else if (value.length >= 8) {
            level = 'medium';
            label = 'Sedang';
        }

        passwordStrength.dataset.level = level;
        passwordStrength.querySelector('strong').textContent = label;
    }

    function updatePasswordMatch() {
        passwordMatch.hidden = confirmation.value.length === 0 || confirmation.value !== password.value;
    }

    const eyeOpen = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeClosed = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.9M6.2 6.3C3.5 8.1 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>';

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.innerHTML = eyeOpen;
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = show ? eyeClosed : eyeOpen;
        });
    });

    password.addEventListener('input', function () {
        updatePasswordStrength(this.value);
        updatePasswordMatch();
    });
    confirmation.addEventListener('input', updatePasswordMatch);

    function showFeedback(message, type) {
        if (feedbackTimeout) window.clearTimeout(feedbackTimeout);
        feedback.textContent = message;
        feedback.className = 'owner-login-feedback owner-forgot-feedback' + (type ? ' is-' + type : '');
        feedback.hidden = false;
        if (type === 'success') feedbackTimeout = window.setTimeout(clearFeedback, 5000);
    }

    function clearFeedback() {
        if (feedbackTimeout) window.clearTimeout(feedbackTimeout);
        feedbackTimeout = null;
        feedback.hidden = true;
        feedback.textContent = '';
        feedback.className = 'owner-login-feedback owner-forgot-feedback';
        email.setAttribute('aria-invalid', 'false');
        if (emailError) emailError.textContent = '';
    }

    async function postJson(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(data)
        });
        const payload = await response.json().catch(function () { return {}; });
        if (!response.ok) {
            const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : '';
            throw new Error(firstError || payload.message || 'Permintaan gagal. Silakan coba kembali.');
        }
        return payload;
    }

    async function sendCode() {
        const emailValue = email.value.trim();
        clearFeedback();
        if (!emailValue) {
            email.setAttribute('aria-invalid', 'true');
            if (emailError) emailError.textContent = 'Alamat email wajib diisi.';
            email.focus();
            return;
        }
        if (!email.validity.valid) {
            email.setAttribute('aria-invalid', 'true');
            if (emailError) emailError.textContent = 'Masukkan alamat email dengan format yang benar.';
            email.focus();
            return;
        }

        submit.disabled = true;
        if (resend) resend.disabled = true;
        try {
            const payload = await postJson(form.dataset.sendUrl, { email: emailValue });
            codeRequested = true;
            email.readOnly = true;
            resetFields.hidden = false;
            submitLabel.textContent = 'Ubah Password';
            if (resend) resend.hidden = false;
            showFeedback(payload.message || 'Jika email terdaftar, kode verifikasi akan dikirim.', 'success');
            code.focus();
        } catch (error) {
            showFeedback(error.message || 'Kode verifikasi gagal dikirim.', 'error');
        } finally {
            submit.disabled = false;
            if (resend) resend.disabled = false;
        }
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!codeRequested) {
            await sendCode();
            return;
        }

        clearFeedback();
        if (!/^\d{6}$/.test(code.value.trim())) {
            showFeedback('Masukkan kode verifikasi 6 angka yang dikirim ke email Owner.', 'error');
            code.focus();
            return;
        }
        if (password.value.length < 8 || !/[A-Za-z]/.test(password.value) || !/\d/.test(password.value)) {
            showFeedback('Password baru minimal 8 karakter dan harus mengandung huruf serta angka.', 'error');
            password.focus();
            return;
        }
        if (password.value !== confirmation.value) {
            showFeedback('Konfirmasi password belum cocok.', 'error');
            confirmation.focus();
            return;
        }

        submit.disabled = true;
        if (resend) resend.disabled = true;
        submitLabel.textContent = 'Menyimpan...';
        try {
            const payload = await postJson(form.dataset.resetUrl, {
                email: email.value.trim(),
                code: code.value.trim(),
                password: password.value,
                password_confirmation: confirmation.value
            });
            window.location.assign(payload.redirect_url || '/owner/lupa-password/berhasil');
        } catch (error) {
            submitLabel.textContent = 'Ubah Password';
            showFeedback(error.message || 'Password gagal diubah.', 'error');
        } finally {
            submit.disabled = false;
            if (resend) resend.disabled = false;
        }
    });

    if (resend) {
        resend.addEventListener('click', sendCode);
    }

    if (changeEmail) {
        changeEmail.addEventListener('click', function () {
            codeRequested = false;
            email.readOnly = false;
            resetFields.hidden = true;
            code.value = '';
            password.value = '';
            confirmation.value = '';
            updatePasswordStrength('');
            passwordMatch.hidden = true;
            submitLabel.textContent = 'Kirim kode verifikasi';
            if (resend) resend.hidden = true;
            clearFeedback();
            email.focus();
        });
    }

    email.addEventListener('input', clearFeedback);
});
