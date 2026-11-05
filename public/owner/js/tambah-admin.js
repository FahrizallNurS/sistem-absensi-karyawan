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

        const roleStorageKey = 'ownerAdminRoles';
        const statusStorageKey = 'ownerAdminStatuses';
        const registeredAdminsKey = 'ownerRegisteredAdmins';
        const registeredEmployeesKey = 'ownerRegisteredEmployees';
        const documents = { photo: null, ktp: null, kk: null };
        const objectUrls = new Map();
        let activeStep = 1;
        let lastFocusedElement = null;

        function parseJson(value, fallback) {
            try {
                const parsed = JSON.parse(value);
                return parsed === null || parsed === undefined ? fallback : parsed;
            } catch (error) {
                return fallback;
            }
        }

        function readArray(key) {
            const value = parseJson(localStorage.getItem(key) || '[]', []);
            return Array.isArray(value) ? value : [];
        }

        function readObject(key) {
            const value = parseJson(localStorage.getItem(key) || '{}', {});
            return value && typeof value === 'object' && !Array.isArray(value) ? value : {};
        }

        const serverIds = parseJson(page.dataset.existingEmployeeIds || '[]', []);
        const serverAdminIds = parseJson(page.dataset.existingAdminIds || '[]', []);
        const initialId = page.dataset.nextEmployeeId || 'EMP-001';
        const initialAdminId = page.dataset.nextAdminId || 'ADM-001';

        function numberFromEmployeeId(value) {
            const match = String(value || '').match(/^EMP-(\d+)$/i);
            return match ? Number(match[1]) : 0;
        }

        function nextEmployeeId() {
            let max = Math.max(numberFromEmployeeId(initialId) - 1, 0);
            (Array.isArray(serverIds) ? serverIds : []).forEach(function (id) {
                max = Math.max(max, numberFromEmployeeId(id));
            });
            readArray(registeredEmployeesKey).forEach(function (record) {
                max = Math.max(max, numberFromEmployeeId(record && record.id));
            });
            return 'EMP-' + String(max + 1).padStart(3, '0');
        }

        function numberFromAdminId(value) {
            const match = String(value || '').match(/^ADM-(\d+)$/i);
            return match ? Number(match[1]) : 0;
        }

        function nextAdminId() {
            let max = Math.max(numberFromAdminId(initialAdminId) - 1, 0);
            (Array.isArray(serverAdminIds) ? serverAdminIds : []).forEach(function (id) {
                max = Math.max(max, numberFromAdminId(id));
            });
            readArray(registeredAdminsKey).forEach(function (record) {
                max = Math.max(max, numberFromAdminId(record && record.id));
            });
            return 'ADM-' + String(max + 1).padStart(3, '0');
        }

        const employeeIdInput = $('#add-admin-employee-id');
        employeeIdInput.value = nextEmployeeId();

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
                else if (indicatorStep === activeStep) status.textContent = ['Sedang Diisi', 'Sedang Aktif', 'Sedang Aktif'][indicatorStep - 1];
                else status.textContent = ['Sedang Diisi', 'Belum Mulai', 'Kredensial'][indicatorStep - 1];
            });

            const labels = { 1: 'Langkah 1 dari 3', 2: 'Langkah 2 dari 3', 3: 'Langkah 3 dari 3' };
            $('span', stepCounter).textContent = labels[activeStep];
            progressFill.style.width = (activeStep / 3 * 100) + '%';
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

        function validateBiodata() {
            const name = fieldValue('add-admin-full-name');
            const gender = fieldValue('add-admin-gender');
            const phone = fieldValue('add-admin-phone').replace(/[\s()-]/g, '');
            const address = fieldValue('add-admin-address');

            if (name.length < 2) return 'Nama lengkap minimal 2 karakter.';
            if (!gender) return 'Silakan pilih jenis kelamin.';
            if (!/^\d{8,15}$/.test(phone)) return 'Nomor HP harus berisi 8–15 angka. Masukkan nomor tanpa tanda + atau angka 0 di awal.';
            if (address.length < 8) return 'Alamat lengkap minimal 8 karakter.';
            return '';
        }

        function validateDocuments() {
            const missing = Object.keys(documents).filter(function (key) { return !documents[key]; });
            if (missing.length) {
                const labels = missing.map(function (key) { return documentRules[key].label; });
                return 'Dokumen wajib belum lengkap: ' + labels.join(', ') + '.';
            }
            return '';
        }

        function existingEmailSet() {
            const serverEmails = parseJson(page.dataset.existingEmails || '[]', []);
            const set = new Set((Array.isArray(serverEmails) ? serverEmails : []).map(function (email) { return String(email).trim().toLowerCase(); }));
            readArray(registeredAdminsKey).forEach(function (item) {
                if (item && item.email) set.add(String(item.email).trim().toLowerCase());
            });
            readArray(registeredEmployeesKey).forEach(function (item) {
                if (item && item.email) set.add(String(item.email).trim().toLowerCase());
            });
            return set;
        }

        function validateAccount() {
            const emailInput = $('#add-admin-email');
            const email = fieldValue('add-admin-email').toLowerCase();
            const password = $('#add-admin-password').value;
            const confirm = $('#add-admin-password-confirm').value;
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            if (!emailPattern.test(email)) return 'Masukkan alamat email yang valid.';
            const existingEmails = existingEmailSet();
            if (existingEmails.has(email)) return 'Email tersebut sudah terdaftar. Gunakan email lain.';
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
                const error = activeStep === 1 ? validateBiodata() : validateDocuments();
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
            button.addEventListener('click', function () {
                const input = $('#' + button.dataset.togglePassword);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                const icon = button.querySelector('.owner-add-admin-password-icon');
                if (icon) icon.textContent = show ? '⊘' : '◉';
            });
        });

        $('#add-admin-email').addEventListener('input', function () {
            const normalized = this.value.trim().toLowerCase();
            const validFormat = this.checkValidity() && normalized.length > 0;
            const alreadyUsed = existingEmailSet().has(normalized);
            $('#add-admin-email-valid').hidden = !validFormat || alreadyUsed;
            $('#add-admin-email-valid').textContent = alreadyUsed ? '!' : '✓';
        });
        $('#add-admin-password-confirm').addEventListener('input', function () {
            const password = $('#add-admin-password').value;
            const match = this.value.length > 0 && this.value === password;
            $('#add-admin-password-match').textContent = match ? '✓ Password cocok' : 'Masukkan ulang kata sandi yang sama persis untuk memverifikasi.';
            $('#add-admin-password-match').classList.toggle('is-valid', match);
        });
        $('#add-admin-password').addEventListener('input', function () {
            const confirmInput = $('#add-admin-password-confirm');
            if (!confirmInput.value) return;
            const match = confirmInput.value === this.value;
            $('#add-admin-password-match').textContent = match ? '✓ Password cocok' : 'Password belum cocok.';
            $('#add-admin-password-match').classList.toggle('is-valid', match);
        });

        function initialsForName(name) {
            return String(name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(function (part) { return part.charAt(0).toUpperCase(); }).join('') || 'AD';
        }

        function saveRegistration(record) {
            const oldValues = {};
            const keys = [registeredAdminsKey, registeredEmployeesKey, roleStorageKey, statusStorageKey];
            keys.forEach(function (key) { oldValues[key] = localStorage.getItem(key); });

            const admins = readArray(registeredAdminsKey);
            const employees = readArray(registeredEmployeesKey);
            const roles = readObject(roleStorageKey);
            const statuses = readObject(statusStorageKey);

            if (admins.some(function (item) { return item && String(item.email || '').toLowerCase() === record.email.toLowerCase(); })) {
                throw new Error('Email tersebut sudah terdaftar. Silakan gunakan email lain.');
            }
            if (employees.some(function (item) { return item && item.id === record.employee.id; })) {
                throw new Error('ID karyawan sudah digunakan. Muat ulang halaman agar ID diperbarui.');
            }

            admins.push(record.admin);
            employees.push(record.employee);
            roles[record.employee.id] = 'admin';
            statuses[record.employee.id] = 'aktif';
            statuses[record.admin.id] = 'aktif';

            try {
                localStorage.setItem(registeredAdminsKey, JSON.stringify(admins));
                localStorage.setItem(registeredEmployeesKey, JSON.stringify(employees));
                localStorage.setItem(roleStorageKey, JSON.stringify(roles));
                localStorage.setItem(statusStorageKey, JSON.stringify(statuses));
            } catch (error) {
                keys.forEach(function (key) {
                    try {
                        if (oldValues[key] === null) localStorage.removeItem(key);
                        else localStorage.setItem(key, oldValues[key]);
                    } catch (rollbackError) {
                        // Ignore rollback failures; show the original storage error below.
                    }
                });
                throw new Error('Browser tidak dapat menyimpan metadata pendaftaran. Pastikan penyimpanan lokal browser aktif dan coba lagi.');
            }
        }

        function finishRegistration() {
            clearAlert();
            const error = validateAccount();
            if (error) {
                showAlert(error);
                return;
            }

            const employeeId = nextEmployeeId();
            employeeIdInput.value = employeeId;
            const name = fieldValue('add-admin-full-name');
            const initials = initialsForName(name);
            const email = fieldValue('add-admin-email').toLowerCase();
            const phone = fieldValue('add-admin-phone').replace(/[\s()-]/g, '');
            const address = fieldValue('add-admin-address');
            const gender = fieldValue('add-admin-gender');
            const createdAt = new Date();
            const isoDate = createdAt.toISOString();
            const documentMetadata = {};

            Object.keys(documents).forEach(function (key) {
                const file = documents[key];
                documentMetadata[key] = {
                    name: file.name,
                    type: file.type || (fileExtension(file) === 'pdf' ? 'application/pdf' : 'image/' + fileExtension(file)),
                    size: file.size,
                    size_label: formatFileSize(file.size)
                };
            });

            const employee = {
                id: employeeId,
                name: name,
                full_name: name,
                initials: initials,
                position: 'Administrator',
                email: email,
                gender: gender,
                phone: '+62' + phone,
                address: address,
                office: 'crog',
                office_label: 'CROG International',
                status: 'Aktif',
                status_key: 'aktif',
                role: 'admin',
                fingerprint_registered: false,
                fingerprint_mode: 'self_service_after_account_creation',
                documents: documentMetadata,
                created_at: isoDate
            };
            const adminId = nextAdminId();
            const admin = {
                id: adminId,
                employee_id: employeeId,
                employeeId: employeeId,
                name: name,
                full_name: name,
                initials: initials,
                email: email,
                account_email: email,
                position: 'Administrator',
                office: 'crog',
                office_label: 'CROG International',
                status: 'Aktif',
                status_key: 'aktif',
                fingerprint_registered: false,
                fingerprint_mode: 'self_service_after_account_creation',
                documents: documentMetadata,
                account_mode: 'frontend-demo-metadata-only',
                created_at: isoDate
            };

            try {
                saveRegistration({ admin: admin, employee: employee, email: email });
            } catch (error) {
                showAlert(error.message || 'Pendaftaran belum berhasil disimpan.');
                return;
            }

            // Never persist a password in localStorage/sessionStorage.
            $('#add-admin-password').value = '';
            $('#add-admin-password-confirm').value = '';

            $('#add-admin-success-id').textContent = 'ID: ' + employeeId;
            $('#add-admin-success-avatar').textContent = initials;
            $('#add-admin-success-name').textContent = name;
            $('#add-admin-success-email').textContent = email;
            $('#add-admin-success-date').textContent = createdAt.toLocaleString('id-ID', {
                day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit'
            }) + ' WIB';
            $('#add-admin-success-fingerprint').textContent = 'Admin mendaftar sendiri setelah akun dibuat';

            wizard.hidden = true;
            progress.hidden = true;
            stepCounter.hidden = true;
            successPage.hidden = false;
            clearAlert();
            successPage.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
            $('#add-admin-email-valid').hidden = true;
            $('#add-admin-password').value = '';
            $('#add-admin-password-confirm').value = '';
            $('#add-admin-password-match').textContent = 'Masukkan ulang kata sandi yang sama persis untuk memverifikasi.';
            employeeIdInput.value = nextEmployeeId();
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
        updateDocumentCount();
    });
})();
