(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.querySelector('[data-owner-profile-page]');
        if (!root) return;

        const storageKey = 'ownerProfileData';
        const fields = ['full_name', 'gender', 'phone', 'address'];
        const initialProfile = {
            full_name: root.dataset.profileName || 'Jamal Pratama',
            gender: root.dataset.profileGender || 'Laki-laki',
            phone: root.dataset.profilePhone || '0812-3456-7890',
            address: root.dataset.profileAddress || 'Jl. Contoh No. 12, Yogyakarta'
        };

        const editButton = document.getElementById('owner-profile-edit');
        const editLabel = document.getElementById('owner-profile-edit-label');
        const saveButton = document.getElementById('owner-profile-save');
        const profileForm = document.getElementById('owner-profile-form');
        const feedback = document.getElementById('owner-profile-feedback');
        const passwordEditButton = document.getElementById('owner-profile-password-edit');
        const passwordPanel = document.getElementById('owner-profile-password-panel');
        const passwordCancelButton = document.getElementById('owner-profile-password-cancel');
        const passwordInput = document.getElementById('owner-profile-new-password');
        const passwordConfirmInput = document.getElementById('owner-profile-confirm-password');

        let profile = Object.assign({}, initialProfile);
        let isEditingProfile = false;

        function readSavedProfile() {
            try {
                const saved = JSON.parse(window.localStorage.getItem(storageKey) || '{}');
                if (!saved || typeof saved !== 'object' || Array.isArray(saved)) return;
                fields.forEach(function (field) {
                    if (typeof saved[field] === 'string') profile[field] = saved[field];
                });
            } catch (error) {
                // Jika localStorage tidak tersedia, halaman tetap menggunakan data awal.
            }
        }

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
                if (value) value.textContent = profile[field] || '—';
                if (input) input.value = profile[field] || '';
            });

            const initials = root.querySelector('[data-profile-initials]');
            if (initials) initials.textContent = getInitials(profile.full_name);
        }

        function setEditing(enabled) {
            isEditingProfile = enabled;
            root.classList.toggle('is-editing-profile', enabled);
            fields.forEach(function (field) {
                const value = root.querySelector('[data-profile-value="' + field + '"]');
                const input = root.querySelector('[data-profile-input="' + field + '"]');
                if (value) value.hidden = enabled;
                if (input) input.hidden = !enabled;
            });
            saveButton.hidden = !enabled;
            editButton.setAttribute('aria-pressed', String(enabled));
            editLabel.textContent = enabled ? 'Batalkan Edit' : 'Edit Profil';
        }

        function showFeedback(message, type) {
            feedback.textContent = message;
            feedback.className = 'owner-profile-feedback' + (type ? ' is-' + type : '');
            feedback.hidden = false;
        }

        function hideFeedback() {
            feedback.hidden = true;
            feedback.textContent = '';
            feedback.className = 'owner-profile-feedback';
        }

        function collectProfile() {
            const next = {};
            fields.forEach(function (field) {
                const input = root.querySelector('[data-profile-input="' + field + '"]');
                next[field] = input ? input.value.trim() : '';
            });
            return next;
        }

        function validateProfile(next) {
            if (!next.full_name || next.full_name.length < 3) {
                return 'Nama lengkap harus diisi minimal 3 karakter.';
            }
            if (!next.gender) return 'Silakan pilih jenis kelamin.';
            if (!/^[0-9+() .-]{8,20}$/.test(next.phone)) {
                return 'Nomor HP harus berisi 8–20 karakter berupa angka atau tanda +, -, ( ).';
            }
            if (!next.address || next.address.length < 6) {
                return 'Alamat harus diisi dengan lengkap.';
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

        saveButton.addEventListener('click', function () {
            const next = collectProfile();
            const validationMessage = validateProfile(next);
            if (validationMessage) {
                showFeedback(validationMessage, 'error');
                return;
            }

            try {
                window.localStorage.setItem(storageKey, JSON.stringify(next));
                profile = next;
                displayProfile();
                setEditing(false);
                showFeedback('Perubahan profil berhasil tersimpan.', 'success');
            } catch (error) {
                showFeedback('Perubahan belum dapat disimpan. Periksa pengaturan penyimpanan browser Anda.', 'error');
            }
        });

        passwordEditButton.addEventListener('click', function () {
            hideFeedback();
            const opening = passwordPanel.hidden;
            passwordPanel.hidden = !opening;
            passwordEditButton.setAttribute('aria-expanded', String(opening));
            if (opening) passwordInput.focus();
        });

        passwordCancelButton.addEventListener('click', function () {
            passwordPanel.reset();
            passwordPanel.hidden = true;
            passwordEditButton.setAttribute('aria-expanded', 'false');
            hideFeedback();
        });

        passwordPanel.addEventListener('submit', function (event) {
            event.preventDefault();
            const newPassword = passwordInput.value;
            const confirmation = passwordConfirmInput.value;

            if (newPassword.length < 8) {
                showFeedback('Password baru harus memiliki minimal 8 karakter.', 'error');
                passwordInput.focus();
                return;
            }
            if (newPassword !== confirmation) {
                showFeedback('Konfirmasi password belum sama dengan password baru.', 'error');
                passwordConfirmInput.focus();
                return;
            }

            passwordPanel.reset();
            passwordPanel.hidden = true;
            passwordEditButton.setAttribute('aria-expanded', 'false');
            showFeedback('Validasi password berhasil. Password belum diubah pada akun login karena halaman ini belum terhubung ke autentikasi backend.', 'success');
        });

        readSavedProfile();
        displayProfile();
        setEditing(false);
    });
})();
