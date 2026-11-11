(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.querySelector('[data-owner-profile-page]');
        if (!root) return;

        const fields = ['full_name', 'gender', 'phone', 'address'];
        const initialProfile = {
            full_name: root.dataset.profileName || '',
            gender: root.dataset.profileGender || '',
            phone: root.dataset.profilePhone || '',
            address: root.dataset.profileAddress || ''
        };

        const editButton = document.getElementById('owner-profile-edit');
        const editLabel = document.getElementById('owner-profile-edit-label');
        const saveButton = document.getElementById('owner-profile-save');
        const photoForm = document.getElementById('owner-profile-photo-form');
        const photoInput = document.getElementById('owner-profile-photo-input');
        const photoName = document.getElementById('owner-profile-photo-name');
        const photoSaveButton = document.getElementById('owner-profile-photo-save');
        const photoCard = document.getElementById('owner-profile-photo-card');
        const photoAlert = document.getElementById('owner-profile-photo-alert');
        const photoStatus = document.getElementById('owner-profile-photo-status');
        const profilePhoto = root.querySelector('[data-profile-photo]');
        const profileInitials = root.querySelector('[data-profile-initials]');
        profilePhoto.addEventListener('error', function () {
            this.hidden = true;
            profileInitials.hidden = false;
        });
        const feedback = document.getElementById('owner-profile-feedback');
        const passwordEditButton = document.getElementById('owner-profile-password-edit');
        const passwordPanel = document.getElementById('owner-profile-password-panel');
        const passwordFeedback = document.getElementById('owner-profile-password-feedback');
        const passwordCancelButton = document.getElementById('owner-profile-password-cancel');
        const passwordSaveButton = document.getElementById('owner-profile-password-save');
        const currentPasswordInput = document.getElementById('owner-profile-current-password');
        const passwordInput = document.getElementById('owner-profile-new-password');
        const passwordConfirmInput = document.getElementById('owner-profile-confirm-password');
        const passwordStrength = document.getElementById('owner-profile-password-strength');
        const passwordMatch = document.getElementById('owner-profile-password-match');

        let profile = Object.assign({}, initialProfile);
        let isEditingProfile = false;
        let photoPreviewUrl = '';
        let photoStatusTimeout = null;
        let photoAlertTimeout = null;
        let feedbackTimeout = null;
        let passwordFeedbackTimeout = null;

        function getInitials(name) {
            const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
            return parts.slice(0, 2).map(function (part) {
                return part.charAt(0).toUpperCase();
            }).join('') || 'OP';
        }

        function displayProfile() {
            fields.forEach(function (field) {
                const value = root.querySelector('[data-profile-value="' + field + '"]');
                const input = root.querySelector('[data-profile-input="' + field + '"]');
                if (value) value.textContent = field === 'phone' && profile.phone
                    ? '+62' + profile.phone
                    : (profile[field] || '—');
                if (input) input.value = profile[field] || '';
            });

            if (profileInitials) profileInitials.textContent = getInitials(profile.full_name);
            const displayName = root.querySelector('.owner-profile-identity-copy [data-profile-display-name]');
            if (displayName) displayName.textContent = profile.full_name || 'Owner';
            const displayEmail = root.querySelector('.owner-profile-identity-copy [data-profile-email]');
            if (displayEmail) displayEmail.textContent = root.dataset.profileEmail || '';
            setProfilePhoto(root.dataset.profilePhotoUrl || '');
        }

        function setProfilePhoto(url) {
            if (!profilePhoto || !profileInitials) return;
            profilePhoto.hidden = !url;
            profileInitials.hidden = Boolean(url);
            if (url) profilePhoto.src = url;
            else profilePhoto.removeAttribute('src');
        }

        function setEditing(enabled) {
            isEditingProfile = enabled;
            root.classList.toggle('is-editing-profile', enabled);
            fields.forEach(function (field) {
                const value = root.querySelector('[data-profile-value="' + field + '"]');
                const input = root.querySelector('[data-profile-input="' + field + '"]');
                const wrapper = root.querySelector('[data-profile-input-wrapper="' + field + '"]');
                const hint = root.querySelector('[data-profile-input-hint="' + field + '"]');
                if (value) value.hidden = enabled;
                if (input) input.hidden = !enabled;
                if (wrapper) wrapper.hidden = !enabled;
                if (hint) hint.hidden = !enabled;
            });
            saveButton.hidden = !enabled;
            photoCard.hidden = !enabled;
            editButton.setAttribute('aria-pressed', String(enabled));
            editLabel.textContent = enabled ? 'Batalkan Edit' : 'Edit Profil';
        }

        function showFeedback(message, type) {
            if (feedbackTimeout) window.clearTimeout(feedbackTimeout);
            feedback.textContent = message;
            feedback.className = 'owner-profile-feedback' + (type ? ' is-' + type : '');
            feedback.hidden = false;
            if (type === 'success') {
                feedbackTimeout = window.setTimeout(hideFeedback, 4000);
            }
        }

        function hideFeedback() {
            if (feedbackTimeout) window.clearTimeout(feedbackTimeout);
            feedbackTimeout = null;
            feedback.hidden = true;
            feedback.textContent = '';
            feedback.className = 'owner-profile-feedback';
        }

        function showPasswordFeedback(message, type) {
            if (passwordFeedbackTimeout) window.clearTimeout(passwordFeedbackTimeout);
            passwordFeedback.textContent = message;
            passwordFeedback.className = 'owner-profile-feedback owner-profile-password-feedback' + (type ? ' is-' + type : '');
            passwordFeedback.hidden = false;
            if (type === 'success') passwordFeedbackTimeout = window.setTimeout(hidePasswordFeedback, 4000);
        }

        function hidePasswordFeedback() {
            if (passwordFeedbackTimeout) window.clearTimeout(passwordFeedbackTimeout);
            passwordFeedbackTimeout = null;
            passwordFeedback.hidden = true;
            passwordFeedback.textContent = '';
            passwordFeedback.className = 'owner-profile-feedback owner-profile-password-feedback';
        }

        function setPhotoStatus(message, type) {
            if (!photoStatus) return;
            if (photoStatusTimeout) window.clearTimeout(photoStatusTimeout);
            photoStatus.textContent = message;
            photoStatus.className = 'owner-profile-photo-status is-' + type;
            photoStatus.hidden = false;
            photoStatusTimeout = window.setTimeout(clearPhotoStatus, 4000);
        }

        function clearPhotoStatus() {
            if (photoStatusTimeout) window.clearTimeout(photoStatusTimeout);
            photoStatusTimeout = null;
            if (!photoStatus) return;
            photoStatus.hidden = true;
            photoStatus.textContent = '';
            photoStatus.className = 'owner-profile-photo-status';
        }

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
            const matches = passwordConfirmInput.value.length > 0 && passwordConfirmInput.value === passwordInput.value;
            passwordMatch.hidden = !matches;
        }

        const eyeOpen = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
        const eyeClosed = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.9M6.2 6.3C3.5 8.1 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>';
        root.querySelectorAll('[data-profile-password-toggle]').forEach(function (button) {
            button.innerHTML = eyeOpen;
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.profilePasswordToggle);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                button.innerHTML = show ? eyeClosed : eyeOpen;
            });
        });

        passwordInput.addEventListener('input', function () {
            updatePasswordStrength(this.value);
            updatePasswordMatch();
        });
        passwordConfirmInput.addEventListener('input', updatePasswordMatch);

        function collectProfile() {
            const next = {};
            fields.forEach(function (field) {
                const input = root.querySelector('[data-profile-input="' + field + '"]');
                next[field] = input ? input.value.trim() : '';
            });
            return next;
        }

        function validateProfile(next) {
            if (!next.full_name) return 'Nama lengkap wajib diisi.';
            if (next.phone && !/^8[0-9]{7,12}$/.test(next.phone)) {
                return 'Nomor HP harus 8–13 digit dan diawali angka 8. Masukkan tanpa 0 atau +62.';
            }
            return '';
        }

        editButton.addEventListener('click', function () {
            hideFeedback();
            if (isEditingProfile) {
                displayProfile();
                setEditing(false);
                return;
            }
            displayProfile();
            setEditing(true);
        });

        const profilePhoneInput = root.querySelector('[data-profile-input="phone"]');
        profilePhoneInput.addEventListener('input', function () {
            let digits = this.value.replace(/\D/g, '');
            if (digits.startsWith('62')) digits = digits.slice(2);
            this.value = digits.replace(/^0+/, '').slice(0, 13);
        });

        photoInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;

            clearPhotoStatus();
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const isTooLarge = file.size > 2 * 1024 * 1024;
            const isInvalidType = !allowedTypes.includes(file.type);
            const isEmpty = file.size === 0;
            if (isTooLarge || isInvalidType || isEmpty) {
                if (photoAlert) {
                    if (photoAlertTimeout) window.clearTimeout(photoAlertTimeout);
                    photoAlert.textContent = isTooLarge
                        ? 'Ukuran foto melebihi batas 2 MB. Pilih foto dengan ukuran lebih kecil.'
                        : 'Pilih foto JPG, PNG, atau WebP yang tidak kosong.';
                    photoAlert.hidden = false;
                    photoAlertTimeout = window.setTimeout(function () {
                        photoAlert.hidden = true;
                        photoAlertTimeout = null;
                    }, 4000);
                }
                this.value = '';
                if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl);
                photoPreviewUrl = '';
                photoSaveButton.disabled = true;
                photoName.textContent = 'Belum ada foto baru dipilih.';
                setProfilePhoto(root.dataset.profilePhotoUrl || '');
                return;
            }

            if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl);
            photoPreviewUrl = URL.createObjectURL(file);
            setProfilePhoto(photoPreviewUrl);
            photoName.textContent = file.name;
            photoSaveButton.disabled = false;
            if (photoAlert) {
                if (photoAlertTimeout) window.clearTimeout(photoAlertTimeout);
                photoAlertTimeout = null;
                photoAlert.hidden = true;
            }
            hideFeedback();
        });

        photoForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            const file = photoInput.files && photoInput.files[0];
            if (!file) {
                setPhotoStatus('Pilih foto profil terlebih dahulu.', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('photo', file, file.name);
            photoSaveButton.disabled = true;
            try {
                const response = await fetch(root.dataset.profilePhotoUploadUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: formData
                });
                const payload = await response.json().catch(function () { return {}; });
                if (!response.ok) throw new Error(firstServerError(payload) || payload.message || 'Foto profil gagal disimpan.');

                root.dataset.profilePhotoUrl = payload.data.photo_url;
                if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl);
                photoPreviewUrl = '';
                photoInput.value = '';
                setProfilePhoto(root.dataset.profilePhotoUrl);
                photoName.textContent = 'Belum ada foto baru dipilih.';
                setPhotoStatus(payload.message || 'Foto profil berhasil disimpan.', 'success');
            } catch (error) {
                setPhotoStatus(error.message || 'Foto profil gagal disimpan. Silakan coba lagi.', 'error');
                photoSaveButton.disabled = false;
            }
        });

        window.addEventListener('beforeunload', function () {
            if (photoPreviewUrl) URL.revokeObjectURL(photoPreviewUrl);
        });

        saveButton.addEventListener('click', async function () {
            const next = collectProfile();
            const validationMessage = validateProfile(next);
            if (validationMessage) {
                showFeedback(validationMessage, 'error');
                return;
            }

            saveButton.disabled = true;
            try {
                const response = await fetch(root.dataset.profileUpdateUrl, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify(next)
                });
                const payload = await response.json().catch(function () { return {}; });
                if (!response.ok) throw new Error(firstServerError(payload) || payload.message || 'Perubahan profil gagal disimpan.');
                profile = payload.data;
                root.dataset.profileName = profile.full_name;
                root.dataset.profileGender = profile.gender;
                root.dataset.profilePhone = profile.phone;
                root.dataset.profileAddress = profile.address;
                displayProfile();
                setEditing(false);
                showFeedback(payload.message || 'Perubahan profil berhasil disimpan.', 'success');
            } catch (error) {
                showFeedback(error.message || 'Perubahan profil gagal disimpan.', 'error');
            } finally {
                saveButton.disabled = false;
            }
        });

        passwordEditButton.addEventListener('click', function () {
            hidePasswordFeedback();
            const opening = passwordPanel.hidden;
            passwordPanel.hidden = !opening;
            passwordEditButton.hidden = opening;
            passwordCancelButton.hidden = !opening;
            passwordSaveButton.hidden = !opening;
            passwordEditButton.setAttribute('aria-expanded', String(opening));
            if (opening) passwordInput.focus();
        });

        passwordCancelButton.addEventListener('click', function () {
            passwordPanel.reset();
            updatePasswordStrength('');
            passwordMatch.hidden = true;
            passwordPanel.hidden = true;
            passwordEditButton.hidden = false;
            passwordCancelButton.hidden = true;
            passwordSaveButton.hidden = true;
            passwordEditButton.setAttribute('aria-expanded', 'false');
            hidePasswordFeedback();
        });

        passwordPanel.addEventListener('submit', async function (event) {
            event.preventDefault();
            const currentPassword = currentPasswordInput.value;
            const newPassword = passwordInput.value;
            const confirmation = passwordConfirmInput.value;

            if (!currentPassword) {
                showPasswordFeedback('Masukkan password saat ini.', 'error');
                currentPasswordInput.focus();
                return;
            }
            if (newPassword.length < 8) {
                showPasswordFeedback('Password baru harus memiliki minimal 8 karakter.', 'error');
                passwordInput.focus();
                return;
            }
            if (newPassword !== confirmation) {
                showPasswordFeedback('Konfirmasi password belum sama dengan password baru.', 'error');
                passwordConfirmInput.focus();
                return;
            }

            passwordSaveButton.disabled = true;
            try {
                const response = await fetch(root.dataset.profilePasswordUrl, {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        password: newPassword,
                        password_confirmation: confirmation
                    })
                });
                const payload = await response.json().catch(function () { return {}; });
                if (!response.ok) throw new Error(firstServerError(payload) || payload.message || 'Password gagal diperbarui.');
                passwordPanel.reset();
                updatePasswordStrength('');
                passwordMatch.hidden = true;
                passwordPanel.hidden = true;
                passwordEditButton.hidden = false;
                passwordCancelButton.hidden = true;
                passwordSaveButton.hidden = true;
                passwordEditButton.setAttribute('aria-expanded', 'false');
                showPasswordFeedback(payload.message || 'Password akun berhasil diperbarui.', 'success');
            } catch (error) {
                showPasswordFeedback(error.message || 'Password gagal diperbarui.', 'error');
            } finally {
                passwordSaveButton.disabled = false;
            }
        });

        function firstServerError(payload) {
            return payload.errors ? Object.values(payload.errors).flat()[0] : '';
        }

        displayProfile();
        setEditing(false);
    });
})();
