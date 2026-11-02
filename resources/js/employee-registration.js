document.addEventListener('alpine:init', () => {
    window.Alpine.data('employeeRegistrationPassword', () => ({
        visible: { password: false, passwordConfirmation: false },
        version: 0,

        toggle(model) {
            this.visible[model] = !this.visible[model];
        },

        changed() {
            // Perubahan DOM input memicu pembaruan teks indikator.
            this.version += 1;
        },

        get strengthLabel() {
            this.version;
            const password = this.$refs.passwordInput?.value ?? '';
            if (!password) return 'Belum diisi';

            const base = password.length >= 8 && /[a-zA-Z]/.test(password) && /[0-9]/.test(password);
            if (!base) return 'Lemah';

            return password.length >= 12 && /[A-Z]/.test(password) && /[^a-zA-Z0-9]/.test(password)
                ? 'Sangat Baik'
                : 'Baik';
        },

        get passwordsMatch() {
            this.version;
            const confirmation = this.$refs.confirmInput?.value ?? '';
            return confirmation.length > 0 && confirmation === (this.$refs.passwordInput?.value ?? '');
        },

        get hasConfirmation() {
            this.version;
            return (this.$refs.confirmInput?.value ?? '').length > 0;
        },
    }));
});
