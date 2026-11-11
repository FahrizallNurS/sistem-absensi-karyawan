(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const page = document.querySelector('.owner-add-admin-page');
        if (!page) return;

        const $ = (selector, root = document) => root.querySelector(selector);
        const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
        const wizard = $('#add-admin-wizard');
        const progress = $('#add-admin-progress');
        const stepCounter = $('#add-admin-step-counter');
        const progressFill = $('#add-admin-progress-fill');
        const stepPanels = $$('[data-step-panel]', page);
        const stepIndicators = $$('[data-step-indicator]', page);
        const alertBox = $('#add-admin-alert');
        const successPage = $('#add-admin-success');
        const documentModal = $('#add-admin-document-modal');
        const documentViewer = $('#add-admin-document-viewer');

        const fingerprintInput = $('#add-admin-fingerprint-slot');
        const fingerprintStatus = $('#add-admin-fingerprint-status');

        const documents = { photo: null, ktp: null, kk: null };
        const objectUrls = new Map();
        let activeStep = 1;
        const draftKey = 'owner-add-admin-draft-v1';
        let lastFocusedElement = null;
        let fingerprintCheckSequence = 0;
        let fingerprintCheckStatus = 'idle';
        let checkedFingerprintSlot = '';

        function showAlert(message, type) {
            alertBox.textContent = message;
            alertBox.hidden = false;
            alertBox.classList.toggle('is-success', type === 'success');
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function clearAlert() {
            alertBox.textContent = '';
            alertBox.hidden = true;
            alertBox.classList.remove('is-success');
        }

        function goToStep(step) {
            activeStep = Number(step);
            clearAlert();
            stepPanels.forEach(function (panel) {
                panel.hidden = Number(panel.dataset.stepPanel) !== activeStep;
            });

            stepIndicators.forEach(function (indicator) {
                const indicatorStep = Number(indicator.dataset.stepIndicator);
                indicator.classList.toggle('is-current', indicatorStep === activeStep);
                indicator.classList.toggle('is-complete', indicatorStep < activeStep);
                if (indicatorStep === activeStep) {
                    indicator.setAttribute('aria-current', 'step');
                } else {
                    indicator.removeAttribute('aria-current');
                }
                const status = $('small', indicator);
                if (indicatorStep < activeStep) status.textContent = 'Selesai';
                else if (indicatorStep === activeStep) status.textContent = 'Sedang Aktif';
                else status.textContent = ['Belum Mulai', 'Dokumen', 'Kredensial', 'Konfirmasi'][indicatorStep - 1];
            });

            const labels = { 1: 'Langkah 1 dari 4', 2: 'Langkah 2 dari 4', 3: 'Langkah 3 dari 4', 4: 'Langkah 4 dari 4' };
            $('span', stepCounter).textContent = labels[activeStep];
            progressFill.style.width = ((activeStep - 1) / 3 * 100) + '%';
            const panel = stepPanels.find(function (item) { return Number(item.dataset.stepPanel) === activeStep; });
            if (panel) {
                const focusTarget = $('h2', panel);
                if (focusTarget) focusTarget.setAttribute('tabindex', '-1');
                if (focusTarget) focusTarget.focus({ preventScroll: true });
            }
            window.scrollTo({ top: Math.max(page.getBoundingClientRect().top + window.scrollY - 16, 0), behavior: 'smooth' });
        }

        function openModal(modal) {
            lastFocusedElement = document.activeElement;
            modal.hidden = false;
            document.body.classList.add('owner-add-admin-modal-open');
            const closeButton = $('[data-close-modal]', modal);
            if (closeButton) closeButton.focus();
        }

        function closeModal(modal) {
            modal.hidden = true;
            document.body.classList.remove('owner-add-admin-modal-open');
            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') lastFocusedElement.focus();
        }

        // Popup dokumen hanya ditutup melalui tombol silang; klik backdrop dan Escape tidak menutupnya.
        $$('[data-close-modal="document"]').forEach(function (button) {
            button.addEventListener('click', function () { closeModal(documentModal); });
        });

        const documentRules = {
            photo: { label: 'Pas Foto Admin', extensions: ['jpg', 'jpeg', 'png'], maxBytes: 2 * 1024 * 1024, formats: 'JPG, JPEG, PNG · Maks. 2 MB' },
            ktp: { label: 'KTP', extensions: ['pdf', 'jpg', 'jpeg', 'png'], maxBytes: 5 * 1024 * 1024, formats: 'PDF, JPG, JPEG, PNG · Maks. 5 MB' },
            kk: { label: 'Kartu Keluarga', extensions: ['pdf', 'jpg', 'jpeg', 'png'], maxBytes: 5 * 1024 * 1024, formats: 'PDF, JPG, JPEG, PNG · Maks. 5 MB' }
        };

        function fileExtension(file) {
            const parts = String(file && file.name || '').toLowerCase().split('.');
            return parts.length > 1 ? parts.pop() : '';
        }

        function formatFileSize(bytes) {
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }

        function removeObjectUrl(key) {
            if (objectUrls.has(key)) {
                URL.revokeObjectURL(objectUrls.get(key));
                objectUrls.delete(key);
            }
        }

        function setDocumentPreview(key, file) {
            const preview = $('[data-document-preview="' + key + '"]');
            const name = $('[data-document-name="' + key + '"]');
            const status = $('[data-document-status="' + key + '"]');
            const viewButton = $('[data-view-document="' + key + '"]');
            const chooseLabel = $('[data-choose-label="' + key + '"]');
            const previousUrl = objectUrls.get(key);
            if (previousUrl) removeObjectUrl(key);

            preview.innerHTML = '';
            if (!file) {
                const icon = document.createElement('span');
                icon.className = key === 'photo' ? 'owner-add-admin-file-icon owner-add-admin-photo-placeholder' : 'owner-add-admin-file-icon';
                icon.textContent = key === 'photo' ? 'IMG' : 'PDF';
                preview.appendChild(icon);
                name.textContent = 'Belum ada file dipilih';
                name.classList.add('is-empty');
                status.textContent = documentRules[key].formats;
                status.classList.remove('is-uploaded');
                viewButton.hidden = true;
                chooseLabel.textContent = 'Pilih File';
                return;
            }

            const url = URL.createObjectURL(file);
            objectUrls.set(key, url);
            name.textContent = file.name + ' · ' + formatFileSize(file.size);
            name.classList.remove('is-empty');
            status.textContent = '✓ File dipilih · Pratinjau tersedia';
            status.classList.add('is-uploaded');
            viewButton.hidden = false;
            chooseLabel.textContent = 'Ganti File';

            if (file.type && file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = url;
                img.alt = 'Pratinjau ' + documentRules[key].label;
                preview.appendChild(img);
            } else {
                const icon = document.createElement('span');
                icon.className = 'owner-add-admin-file-icon';
                icon.textContent = 'PDF';
                preview.appendChild(icon);
            }
        }

        function updateDocumentCount() {
            const count = Object.values(documents).filter(Boolean).length;
            $('#add-admin-upload-count').textContent = count + '/3 File Terunggah';
        }

        $$('[data-choose-document]').forEach(function (button) {
            button.addEventListener('click', function () {
                const key = button.dataset.chooseDocument;
                const input = $('[data-document-input="' + key + '"]');
                input.click();
            });
        });

        $$('[data-document-input]').forEach(function (input) {
            input.addEventListener('change', function () {
                const key = input.dataset.documentInput;
                const file = input.files && input.files[0];
                if (!file) return;
                const rule = documentRules[key];
                const extension = fileExtension(file);

                if (!rule.extensions.includes(extension)) {
                    input.value = '';
                    showAlert('Format file untuk ' + rule.label + ' tidak didukung. Gunakan ' + rule.extensions.join(', ').toUpperCase() + '.');
                    return;
                }
                if (file.size > rule.maxBytes) {
                    input.value = '';
                    showAlert('Ukuran file ' + rule.label + ' melebihi batas ' + (rule.maxBytes / 1024 / 1024) + ' MB.');
                    return;
                }
                if (file.size === 0) {
                    input.value = '';
                    showAlert('File ' + rule.label + ' kosong. Silakan pilih file lain.');
                    return;
                }

                documents[key] = file;
                setDocumentPreview(key, file);
                updateDocumentCount();
                clearAlert();
            });
        });

        $$('[data-view-document]').forEach(function (button) {
            button.addEventListener('click', function () {
                const key = button.dataset.viewDocument;
                const file = documents[key];
                if (!file) return;
                const url = objectUrls.get(key);
                $('#add-admin-document-modal-title').textContent = 'Pratinjau ' + documentRules[key].label;
                $('#add-admin-document-modal-name').textContent = file.name + ' · ' + formatFileSize(file.size);
                documentViewer.innerHTML = '';
                if (file.type && file.type.startsWith('image/')) {
                    const image = document.createElement('img');
                    image.src = url;
                    image.alt = 'Pratinjau ' + documentRules[key].label;
                    documentViewer.appendChild(image);
                } else if (fileExtension(file) === 'pdf') {
                    const iframe = document.createElement('iframe');
                    iframe.src = url + '#toolbar=0&navpanes=0&view=FitH';
                    iframe.title = 'Pratinjau PDF ' + documentRules[key].label;
                    documentViewer.appendChild(iframe);
                } else {
                    const message = document.createElement('p');
                    message.textContent = 'Pratinjau tidak tersedia untuk format ini pada browser Anda.';
                    documentViewer.appendChild(message);
                }
                openModal(documentModal);
            });
        });

        function fieldValue(id) { return $('#' + id).value.trim(); }


        function saveDraft() {
            const draft = {
                name: $('#add-admin-full-name').value,
                gender: $('#add-admin-gender').value,
                phone: $('#add-admin-phone').value,
                address: $('#add-admin-address').value,
                email: $('#add-admin-email').value,
                fingerprintSlot: fingerprintInput.value
            };
            try { sessionStorage.setItem(draftKey, JSON.stringify(draft)); }
            catch (error) { $('#add-admin-draft-status').title = 'Penyimpanan draft browser tidak tersedia.'; }
        }

        function sanitizeOwnerPhone(input) {
            let digits = input.value.replace(/\D/g, '');
            if (digits.startsWith('62')) digits = digits.slice(2);
            input.value = digits.replace(/^0+/, '').slice(0, 13);
        }

        function restoreDraft() {
            try {
                const draft = JSON.parse(sessionStorage.getItem(draftKey) || '{}');
                $('#add-admin-full-name').value = draft.name || '';
                $('#add-admin-gender').value = draft.gender || '';
                $('#add-admin-phone').value = draft.phone || '';
                sanitizeOwnerPhone($('#add-admin-phone'));
                $('#add-admin-address').value = draft.address || '';
                $('#add-admin-email').value = draft.email || '';
                fingerprintInput.value = draft.fingerprintSlot || '';
                if (draft.email) $('#add-admin-email').dispatchEvent(new Event('input'));
                if (draft.fingerprintSlot) checkFingerprintSlotAvailability();
            } catch (error) { sessionStorage.removeItem(draftKey); }
        }

        ['add-admin-full-name', 'add-admin-gender', 'add-admin-phone', 'add-admin-address', 'add-admin-email', 'add-admin-fingerprint-slot'].forEach(function (id) {
            $('#' + id).addEventListener('input', function () {
                if (id === 'add-admin-phone') sanitizeOwnerPhone(this);
                saveDraft();
            });
            $('#' + id).addEventListener('change', function () {
                if (id === 'add-admin-phone') sanitizeOwnerPhone(this);
                saveDraft();
            });
        });

        function setFingerprintStatus(message, state) {
            fingerprintStatus.textContent = message;
            fingerprintStatus.dataset.state = state;

            fingerprintStatus.classList.toggle(
                'is-valid',
                state === 'available'
            );
        }

        async function checkFingerprintSlotAvailability() {
            const slot = fingerprintInput.value.trim();
            const requestSequence = ++fingerprintCheckSequence;

            checkedFingerprintSlot = slot;

            if (!slot) {
                fingerprintCheckStatus = 'idle';
                setFingerprintStatus(
                    'Masukkan ID 3 digit antara 001 dan 127.',
                    'idle'
                );
                return;
            }

            if (!/^[0-9]{3}$/.test(slot) || Number(slot) < 1 || Number(slot) > 127) {
                fingerprintCheckStatus = 'invalid';

                setFingerprintStatus(
                    'ID-Slot harus 3 digit angka antara 001 dan 127.',
                    'invalid'
                );
                return;
            }

            fingerprintCheckStatus = 'checking';

            setFingerprintStatus(
                'Memeriksa ketersediaan ID-Slot...',
                'checking'
            );

            const baseUrl = page.dataset.fingerprintCheckUrl;

            if (!baseUrl) {
                fingerprintCheckStatus = 'error';
                setFingerprintStatus(
                    'URL pemeriksaan ID-Slot tidak ditemukan.',
                    'error'
                );
                return;
            }

            try {
                const response = await fetch(
                    baseUrl.replace(/001$/, encodeURIComponent(slot)),
                    {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin'
                    }
                );

                const payload = await response.json().catch(function () {
                    return {};
                });

                // Abaikan hasil pemeriksaan lama jika input sudah berubah.
                if (
                    requestSequence !== fingerprintCheckSequence ||
                    fingerprintInput.value.trim() !== slot
                ) {
                    return;
                }

                if (!response.ok) {
                    throw new Error(
                        payload.message || 'Pemeriksaan ID-Slot gagal.'
                    );
                }

                fingerprintCheckStatus = payload.available
                    ? 'available'
                    : 'used';

                setFingerprintStatus(
                    payload.message,
                    fingerprintCheckStatus
                );

            } catch (error) {
                if (requestSequence !== fingerprintCheckSequence) {
                    return;
                }

                fingerprintCheckStatus = 'error';

                setFingerprintStatus(
                    error.message || 'Tidak dapat memeriksa ID-Slot saat ini.',
                    'error'
                );
            }
        }


        function validateBiodata() {
            const name = fieldValue('add-admin-full-name');
            const gender = fieldValue('add-admin-gender');
            const phone = fieldValue('add-admin-phone').replace(/[\s()-]/g, '');
            const address = fieldValue('add-admin-address');

            if (!name) return 'Nama lengkap wajib diisi.';
            if (!gender) return 'Silakan pilih jenis kelamin.';
            if (phone && !/^8\d{7,12}$/.test(phone)) return 'Nomor HP harus 8–13 digit dan diawali angka 8. Masukkan tanpa 0 atau +62.';
            return '';
        }

        function renderReview() {
            const review = $('#add-admin-review');
            review.replaceChildren();
            const groups = [
                ['1. Biodata Admin', [['Nama Lengkap', fieldValue('add-admin-full-name')], ['Jenis Kelamin', fieldValue('add-admin-gender')], ['Nomor WhatsApp', fieldValue('add-admin-phone') ? '+62 ' + fieldValue('add-admin-phone') : '—'], ['Jabatan', 'Administrator'], ['Alamat', fieldValue('add-admin-address') || '—']]],
                ['2. Dokumen Pendukung', Object.keys(documents).map(function (key) { return [documentRules[key].label, documents[key] ? documents[key].name : 'Belum dipilih']; })],
                ['3. Akun & Fingerprint', [['Email Admin', fieldValue('add-admin-email')], ['ID-Slot Fingerprint', fingerprintInput.value.trim()], ['Password', 'Sudah diisi (tidak ditampilkan)']]]
            ];
            groups.forEach(function ([title, rows]) {
                const section = document.createElement('section');
                section.className = 'owner-add-admin-review-section';
                const heading = document.createElement('h3');
                heading.textContent = title;
                section.appendChild(heading);
                const list = document.createElement('dl');
                rows.forEach(function ([label, value]) {
                    const item = document.createElement('div');
                    const term = document.createElement('dt');
                    const description = document.createElement('dd');
                    term.textContent = label;
                    description.textContent = value;
                    item.append(term, description);
                    list.appendChild(item);
                });
                section.appendChild(list);
                review.appendChild(section);
            });
        }

        function renderEmployeeStyleReview() {
            const review = $('#add-admin-review');
            review.replaceChildren();
            const identity = document.createElement('div');
            identity.className = 'owner-add-admin-review-identity';
            const avatar = document.createElement('span');
            avatar.className = 'owner-add-admin-review-avatar';
            avatar.textContent = initialsForName(fieldValue('add-admin-full-name'));
            const person = document.createElement('div');
            person.className = 'owner-add-admin-review-person';
            const name = document.createElement('strong');
            name.textContent = fieldValue('add-admin-full-name');
            const position = document.createElement('span');
            position.textContent = 'Administrator';
            const email = document.createElement('small');
            email.textContent = fieldValue('add-admin-email');
            person.append(name, position, email);
            const slotBox = document.createElement('div');
            slotBox.className = 'owner-add-admin-review-slot';
            const slotLabel = document.createElement('small');
            slotLabel.textContent = 'ID-Slot';
            const slotValue = document.createElement('strong');
            slotValue.textContent = fingerprintInput.value.trim();
            slotBox.append(slotLabel, slotValue);
            identity.append(avatar, person, slotBox);
            review.appendChild(identity);

            const groups = [
                { title: '1. Biodata Admin', step: 1, type: 'fields', rows: [['Nama Lengkap', fieldValue('add-admin-full-name')], ['Jenis Kelamin', fieldValue('add-admin-gender')], ['Nomor WhatsApp', fieldValue('add-admin-phone') ? '+62' + fieldValue('add-admin-phone') : '—'], ['Jabatan', 'Administrator'], ['Alamat', fieldValue('add-admin-address') || '—']] },
                { title: '2. Dokumen Pendukung', step: 2, type: 'documents' },
                { title: '3. Akun & Fingerprint', step: 3, type: 'account' }
            ];

            groups.forEach(function (group) {
                const section = document.createElement('section');
                section.className = 'owner-add-admin-review-section';
                const heading = document.createElement('div');
                heading.className = 'owner-add-admin-review-section-heading';
                const title = document.createElement('h3');
                title.textContent = group.title;
                const edit = document.createElement('button');
                edit.type = 'button';
                edit.className = 'owner-add-admin-review-edit';
                edit.textContent = 'Ubah';
                edit.addEventListener('click', function () { goToStep(group.step); });
                heading.append(title, edit);
                section.appendChild(heading);

                if (group.type === 'fields') {
                    const list = document.createElement('dl');
                    list.className = 'owner-add-admin-review-fields';
                    group.rows.forEach(function ([label, value]) {
                        const row = document.createElement('div');
                        const term = document.createElement('dt');
                        const description = document.createElement('dd');
                        term.textContent = label;
                        description.textContent = value;
                        row.append(term, description);
                        list.appendChild(row);
                    });
                    section.appendChild(list);
                } else if (group.type === 'documents') {
                    const list = document.createElement('div');
                    list.className = 'owner-add-admin-review-documents';
                    Object.keys(documents).forEach(function (key) {
                        const row = document.createElement('div');
                        row.className = 'owner-add-admin-review-document';
                        const copy = document.createElement('div');
                        const label = document.createElement('strong');
                        label.textContent = documentRules[key].label;
                        const filename = document.createElement('span');
                        filename.textContent = documents[key] ? documents[key].name : 'Belum dipilih';
                        copy.append(label, filename);
                        const status = document.createElement('span');
                        status.className = documents[key] ? 'is-ready' : 'is-missing';
                        status.textContent = documents[key] ? 'Akan disimpan' : 'Belum dipilih';
                        row.append(copy, status);
                        list.appendChild(row);
                    });
                    section.appendChild(list);
                } else {
                    const account = document.createElement('div');
                    account.className = 'owner-add-admin-review-account';
                    const label = document.createElement('small');
                    label.textContent = 'Password';
                    const value = document.createElement('strong');
                    value.textContent = 'Sudah diisi (tidak ditampilkan)';
                    const note = document.createElement('span');
                    note.textContent = 'Email dan ID-Slot terlihat pada kartu ringkasan di atas.';
                    account.append(label, value, note);
                    section.appendChild(account);
                }
                review.appendChild(section);
            });
        }

        function validateDocuments() {
            const missing = Object.keys(documents).filter(function (key) { return !documents[key]; });
            if (missing.length) {
                const labels = missing.map(function (key) { return documentRules[key].label; });
                return 'Dokumen wajib belum lengkap: ' + labels.join(', ') + '.';
            }
            return '';
        }

        function validateAccount() {
            const emailInput = $('#add-admin-email');
            const email = fieldValue('add-admin-email').toLowerCase();
            const password = $('#add-admin-password').value;
            const confirm = $('#add-admin-password-confirm').value;
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            if (!emailPattern.test(email)) return 'Masukkan alamat email yang valid.';
            $('#add-admin-email-valid').hidden = false;
            if (password.length < 8) return 'Password harus terdiri dari minimal 8 karakter.';
            if (!/[A-Za-z]/.test(password) || !/\d/.test(password)) return 'Password harus memiliki setidaknya satu huruf dan satu angka.';
            if (password !== confirm) return 'Konfirmasi password tidak sama.';
            if (!emailInput.checkValidity()) return 'Format email tidak valid.';
            return '';
        }

        $$('[data-next-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                const next = Number(button.dataset.nextStep);
                let error = '';
                if (activeStep === 1) error = validateBiodata();
                if (activeStep === 2) error = validateDocuments();
                if (activeStep === 3) {
                    error = validateAccount();
                    const slot = fingerprintInput.value.trim();
                    if (!error && (!/^[0-9]{3}$/.test(slot) || Number(slot) < 1 || Number(slot) > 127)) error = 'ID-Slot harus 3 digit angka antara 001 dan 127.';
                    if (!error && fingerprintCheckStatus === 'checking') error = 'Tunggu sampai pemeriksaan ID-Slot selesai.';
                    if (!error && (fingerprintCheckStatus !== 'available' || checkedFingerprintSlot !== slot)) error = fingerprintCheckStatus === 'used' ? 'ID-Slot Fingerprint sudah digunakan.' : 'Pastikan ID-Slot sudah diperiksa dan tersedia.';
                    if (!error) renderEmployeeStyleReview();
                }
                if (error) {
                    showAlert(error);
                    return;
                }
                goToStep(next);
            });
        });

        $$('[data-previous-step]').forEach(function (button) {
            button.addEventListener('click', function () { goToStep(Number(button.dataset.previousStep)); });
        });

        $$('[data-toggle-password]').forEach(function (button) {
            const eyeOpen = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
            const eyeClosed = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.9M6.2 6.3C3.5 8.1 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>';
            button.innerHTML = eyeOpen;
            button.addEventListener('click', function () {
                const input = $('#' + button.dataset.togglePassword);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                button.innerHTML = show ? eyeClosed : eyeOpen;
            });
        });

        $('#add-admin-email').addEventListener('input', function () {
            const validFormat = this.checkValidity() && this.value.trim().length > 0;
            $('#add-admin-email-valid').hidden = !validFormat;
            $('#add-admin-email-valid').textContent = '✓';
        });

        fingerprintInput.addEventListener(
            'input',
            checkFingerprintSlotAvailability
        );

        $('#add-admin-password-confirm').addEventListener('input', function () {
            const password = $('#add-admin-password').value;
            const match = this.value.length > 0 && this.value === password;
            $('#add-admin-password-match').hidden = !match;
            $('#add-admin-password-match').textContent = '✓ Password cocok';
            $('#add-admin-password-match').classList.toggle('is-valid', match);
        });
        const passwordMatch = $('#add-admin-password-match');
        passwordMatch.classList.add('owner-add-admin-password-match');
        passwordMatch.hidden = true;
        $('#add-admin-password-confirm').labels[0].appendChild(passwordMatch);
        const passwordConfirmHelp = document.createElement('small');
        passwordConfirmHelp.textContent = 'Masukkan ulang password yang sama persis.';
        $('#add-admin-password-confirm').parentElement.parentElement.appendChild(passwordConfirmHelp);
        const passwordStrength = document.createElement('span');
        passwordStrength.className = 'owner-add-admin-password-strength';
        passwordStrength.id = 'add-admin-password-strength';
        passwordStrength.dataset.level = 'empty';
        passwordStrength.innerHTML = 'Kekuatan: <strong>Belum diisi</strong>';
        $('#add-admin-password').labels[0].appendChild(passwordStrength);

        function updatePasswordStrength(password) {
            const hasLetter = /[A-Za-z]/.test(password);
            const hasNumber = /\d/.test(password);
            const hasUpper = /[A-Z]/.test(password);
            const hasLower = /[a-z]/.test(password);
            const hasSymbol = /[^A-Za-z0-9]/.test(password);
            let level = 'empty';
            let label = 'Belum diisi';

            if (password.length > 0 && (password.length < 8 || !hasLetter || !hasNumber)) {
                level = 'weak';
                label = 'Lemah';
            } else if (password.length >= 12 && hasUpper && hasLower && hasNumber && hasSymbol) {
                level = 'strong';
                label = 'Kuat';
            } else if (password.length >= 9 || (password.length >= 8 && hasUpper && hasLower && hasNumber && hasSymbol)) {
                level = 'good';
                label = 'Baik';
            } else if (password.length >= 8) {
                level = 'medium';
                label = 'Sedang';
            }

            passwordStrength.dataset.level = level;
            passwordStrength.querySelector('strong').textContent = label;
        }

        $('#add-admin-password').addEventListener('input', function () {
            updatePasswordStrength(this.value);
            const confirmInput = $('#add-admin-password-confirm');
            if (!confirmInput.value) {
                $('#add-admin-password-match').hidden = true;
                return;
            }
            const match = confirmInput.value === this.value;
            $('#add-admin-password-match').hidden = !match;
            $('#add-admin-password-match').textContent = '✓ Password cocok';
            $('#add-admin-password-match').classList.toggle('is-valid', match);
        });

        function initialsForName(name) {
            return String(name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(function (part) { return part.charAt(0).toUpperCase(); }).join('') || 'AD';
        }

        async function finishRegistration() {
            clearAlert();

            const biodataError = validateBiodata();
            if (biodataError) { goToStep(1); showAlert(biodataError); return; }
            const documentError = validateDocuments();
            if (documentError) { goToStep(2); showAlert(documentError); return; }

            const error = validateAccount();

            const fingerprintSlot = fieldValue('add-admin-fingerprint-slot');

            if (
                !/^[0-9]{3}$/.test(fingerprintSlot) ||
                Number(fingerprintSlot) < 1 ||
                Number(fingerprintSlot) > 127
            ) {
                showAlert('ID-Slot harus 3 digit angka antara 001 dan 127.');
                return;
            }

            if (fingerprintCheckStatus === 'checking') {
                showAlert('Tunggu sampai pemeriksaan ID-Slot selesai.');
                return;
            }

            if (
                fingerprintCheckStatus === 'used' &&
                checkedFingerprintSlot === fingerprintSlot
            ) {
                showAlert('ID-Slot Fingerprint sudah digunakan karyawan lain.');
                return;
            }

            if (
                fingerprintCheckStatus !== 'available' ||
                checkedFingerprintSlot !== fingerprintSlot
            ) {
                showAlert('Pastikan ID-Slot sudah diperiksa dan tersedia.');
                return;
            }

            if (error) {
                showAlert(error);
                return;
            }

            const button = $('#add-admin-finish');
            const name = fieldValue('add-admin-full-name');
            const email = fieldValue('add-admin-email').toLowerCase();
            const phone = fieldValue('add-admin-phone').replace(/[\s()-]/g, '');
            const address = fieldValue('add-admin-address');
            const gender = fieldValue('add-admin-gender');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            if (!page.dataset.storeUrl || !csrfToken) {
                showAlert('Konfigurasi pengiriman formulir tidak ditemukan. Muat ulang halaman.');
                return;
            }

            const formData = new FormData();

            formData.append('name', name);
            formData.append('gender', gender);
            formData.append('phone', phone);
            formData.append('address', address);
            formData.append('email', email);
            formData.append('fingerprint_slot', fingerprintSlot);
            formData.append('password', $('#add-admin-password').value);
            formData.append('password_confirmation', $('#add-admin-password-confirm').value);

            Object.keys(documents).forEach(function (key) {
                const file = documents[key];

                if (file) {
                    formData.append('documents[' + key + ']', file, file.name);
                }
            });

            button.disabled = true;

            try {
                const response = await fetch(page.dataset.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: formData
                });

                const payload = await response.json().catch(function () {
                    return {};
                });

                if (!response.ok) {
                    let message = payload.message || 'Pendaftaran Admin gagal. Silakan coba lagi.';

                    if (payload.errors) {
                        const firstError = Object.values(payload.errors).flat()[0];

                        if (firstError) {
                            message = firstError;
                        }
                    }

                    throw new Error(message);
                }

                const result = payload.data;
                const initials = initialsForName(result.name);
                sessionStorage.removeItem(draftKey);

                $('#add-admin-password').value = '';
                $('#add-admin-password-confirm').value = '';

                $('#add-admin-success-id').textContent =
                    'ID-Slot Fingerprint: ' + result.fingerprint_slot;
                $('#add-admin-success-avatar').textContent = initials;
                $('#add-admin-success-name').textContent = result.name;
                $('#add-admin-success-email').textContent = result.email;
                $('#add-admin-success-date').textContent = result.created_at;
                $('#add-admin-success-fingerprint').textContent =
                    'ID-Slot Fingerprint: ' + result.fingerprint_slot +
                    ' · Menunggu pendaftaran pada mesin fingerprint.';

                wizard.hidden = true;
                progress.hidden = true;
                stepCounter.hidden = true;
                successPage.hidden = false;

                clearAlert();
                successPage.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

            } catch (error) {
                showAlert(error.message || 'Terjadi kesalahan saat menyimpan akun Admin.');
            } finally {
                button.disabled = false;
            }
        }

        $('#add-admin-finish').addEventListener('click', finishRegistration);

        $('#add-admin-create-another').addEventListener('click', function () {
            Object.keys(documents).forEach(function (key) {
                documents[key] = null;
                const input = $('[data-document-input="' + key + '"]');
                input.value = '';
                setDocumentPreview(key, null);
                removeObjectUrl(key);
            });
            updateDocumentCount();
            $('#add-admin-full-name').value = '';
            $('#add-admin-gender').value = '';
            $('#add-admin-phone').value = '';
            $('#add-admin-address').value = '';
            $('#add-admin-email').value = '';
            fingerprintInput.value = '';
            fingerprintCheckSequence++;
            fingerprintCheckStatus = 'idle';
            checkedFingerprintSlot = '';

            setFingerprintStatus(
                'Masukkan ID 3 digit antara 001 dan 127.',
                'idle'
            );

            $('#add-admin-email-valid').hidden = true;
            $('#add-admin-password').value = '';
            $('#add-admin-password-confirm').value = '';
            updatePasswordStrength('');
            passwordMatch.hidden = true;
            sessionStorage.removeItem(draftKey);
            $('#add-admin-password-match').textContent = 'Masukkan ulang kata sandi yang sama persis untuk memverifikasi.';
            successPage.hidden = true;
            wizard.hidden = false;
            progress.hidden = false;
            stepCounter.hidden = false;
            goToStep(1);
        });

        // Revoke temporary preview URLs when leaving this page.
        window.addEventListener('beforeunload', function () {
            objectUrls.forEach(function (url) { URL.revokeObjectURL(url); });
        });

        goToStep(1);
        restoreDraft();
        updateDocumentCount();
    });
})();
