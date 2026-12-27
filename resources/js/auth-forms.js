export function registerAuthForms(Alpine) {
    Alpine.data('authForm', () => ({
        submitting: false,

        init() {
            window.addEventListener('pageshow', () => {
                this.submitting = false;
            });
        },

        submit() {
            this.submitting = true;
        },
    }));

    Alpine.data('registerSteps', (initialStep = 1) => ({
        step: initialStep,
        total: 3,
        submitting: false,
        password: '',
        confirmation: '',
        summary: { name: '', email: '', username: '' },

        init() {
            this.$refs.form.noValidate = true;
            this.$refs.form.addEventListener('input', () => {
                this.$refs.form.elements.password_confirmation.setCustomValidity('');
            });
            this.refreshSummary();
            window.addEventListener('pageshow', () => {
                this.submitting = false;
            });
        },

        fieldsFor(step) {
            const panel = this.$refs.form.querySelector(`[data-step="${step}"]`);
            return panel ? Array.from(panel.querySelectorAll('input')) : [];
        },

        normalize() {
            const email = this.$refs.form.elements.email;
            email.value = email.value.trim().toLowerCase();
            const username = this.$refs.form.elements.username;
            username.value = username.value.trim();
        },

        validate(step) {
            this.normalize();
            const fields = this.fieldsFor(step);
            const confirmation = fields.find((field) => field.name === 'password_confirmation');
            if (confirmation) {
                const password = this.$refs.form.elements.password.value;
                confirmation.setCustomValidity(
                    confirmation.value && confirmation.value !== password ? 'Passwords do not match.' : '',
                );
            }
            const invalid = fields.find((field) => !field.checkValidity());
            if (invalid) {
                invalid.reportValidity();
                invalid.focus();
                return false;
            }
            return true;
        },

        goTo(step) {
            this.step = step;
            this.refreshSummary();
            this.afterShow(() => this.fieldsFor(step)[0]?.focus({ preventScroll: true }));
        },

        afterShow(callback) {
            this.$nextTick(callback);
        },

        next() {
            if (this.step < this.total && this.validate(this.step)) {
                this.goTo(this.step + 1);
            }
        },

        back() {
            if (this.step > 1) {
                this.goTo(this.step - 1);
            }
        },

        jump(step) {
            if (step < this.step) {
                this.goTo(step);
            }
        },

        refreshSummary() {
            const { name, email, username } = this.$refs.form.elements;
            this.summary = {
                name: name.value.trim(),
                email: email.value.trim(),
                username: username.value.trim(),
            };
        },

        get strength() {
            const value = this.password;
            if (!value) return 0;
            let score = value.length >= 8 ? 1 : 0;
            if (value.length >= 12) score += 1;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score += 1;
            if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) score += 1;
            else if (/\d/.test(value) || /[^A-Za-z0-9]/.test(value)) score += 0.5;
            return Math.max(1, Math.min(4, Math.round(score)));
        },

        get strengthLabel() {
            if (this.password.length < 8) return 'Too short';
            return ['', 'Weak', 'Fair', 'Good', 'Strong'][this.strength];
        },

        onEnter(event) {
            if (this.step < this.total && event.target.tagName === 'INPUT') {
                event.preventDefault();
                this.next();
            }
        },

        submit(event) {
            if (this.step < this.total) {
                event.preventDefault();
                this.next();
                return;
            }
            for (let step = 1; step <= this.total; step += 1) {
                if (step === this.step) {
                    if (!this.validate(step)) event.preventDefault();
                    if (event.defaultPrevented) return;
                    continue;
                }
                this.normalize();
                if (this.fieldsFor(step).some((field) => !field.checkValidity())) {
                    event.preventDefault();
                    this.step = step;
                    this.afterShow(() => this.validate(step));
                    return;
                }
            }
            this.submitting = true;
        },
    }));
}
