@once
<script>
window.rinciinQuickAuth = function (cfg) {
    const config = cfg || {};
    return {
        step: config.initialStep || 'phone',
        phone: config.phone || '',
        businessName: config.businessName || '',
        phoneDisplay: config.phoneDisplay || '',
        isNewUser: false,
        pinDigits: '',
        password: '',
        showPassword: false,
        otpCode: '',
        errorMsg: config.errorMsg || '',
        infoMsg: '',
        loading: false,
        cooldown: 0,
        cooldownTimer: null,
        csrfToken: config.csrfToken || '',
        checkUrl: config.checkUrl || '/masuk/cek',
        directUrl: config.directUrl || '/masuk',
        resendUrl: config.resendUrl || '/masuk/otp/kirim-ulang',
        defaultRedirect: config.defaultRedirect || '/app/hitung-cepat',
        submitLabel: config.submitLabel || 'Mulai Gratis',
        init() {
            if (this.step === 'pin') {
                this.$nextTick(() => this.$refs.pinHidden?.focus());
            } else if (this.step === 'password') {
                this.$nextTick(() => this.$refs.passwordInput?.focus());
            } else if (this.step === 'otp') {
                this.$nextTick(() => this.$refs.otpInput?.focus());
            }
        },
        resetToPhone() {
            this.step = 'phone';
            this.pinDigits = '';
            this.password = '';
            this.otpCode = '';
            this.errorMsg = '';
            this.infoMsg = '';
            if (this.cooldownTimer) clearInterval(this.cooldownTimer);
            this.cooldown = 0;
            this.$nextTick(() => this.$refs.phoneInput?.focus());
        },
        startCooldown(secs) {
            this.cooldown = Math.max(0, parseInt(secs || 0, 10));
            if (this.cooldownTimer) clearInterval(this.cooldownTimer);
            if (this.cooldown > 0) {
                this.cooldownTimer = setInterval(() => {
                    if (this.cooldown > 0) this.cooldown--;
                    else clearInterval(this.cooldownTimer);
                }, 1000);
            }
        },
        async onPinInput(e) {
            const digits = String(e.target.value || '').replace(/[^0-9]/g, '').slice(0, 6);
            this.pinDigits = digits;
            e.target.value = digits;
            if (digits.length === 6 && !this.loading) {
                await this.submitVerification();
            }
        },
        focusPinBox() {
            this.$refs.pinHidden?.focus();
        },
        get ctaButtonLabel() {
            if (this.step === 'pin') return 'Buka Dengan PIN';
            if (this.step === 'password') return 'Masuk Sekarang';
            if (this.step === 'otp') return 'Verifikasi OTP & Masuk';
            return this.submitLabel;
        },
        async submitForm() {
            if (this.loading) return;
            if (this.step === 'phone') {
                await this.checkPhone();
                return;
            }
            await this.submitVerification();
        },
        async checkPhone() {
            this.errorMsg = '';
            this.infoMsg = '';
            if (!this.phone.trim()) {
                this.errorMsg = 'Masukkan nomor WhatsApp aktif Anda.';
                this.$nextTick(() => this.$refs.phoneInput?.focus());
                return;
            }
            this.loading = true;
            try {
                const res = await fetch(this.checkUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({ whatsapp_number: this.phone }),
                });
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.errorMsg = firstErr || data.message || 'Periksa kembali nomor WhatsApp Anda.';
                    return;
                }
                this.phoneDisplay = data.phone_display || this.phone;
                this.isNewUser = Boolean(data.is_new_user);

                if (!data.requires_verification) {
                    this.$refs.loginForm.submit();
                    return;
                }

                this.step = data.method;
                if (this.step === 'pin') {
                    this.pinDigits = '';
                    this.$nextTick(() => this.$refs.pinHidden?.focus());
                } else if (this.step === 'password') {
                    this.password = '';
                    this.$nextTick(() => this.$refs.passwordInput?.focus());
                } else if (this.step === 'otp') {
                    this.otpCode = '';
                    this.infoMsg = 'Kode verifikasi 6 digit dikirim ke WhatsApp ' + this.phoneDisplay + '.';
                    this.startCooldown(data.cooldown || 45);
                    this.$nextTick(() => this.$refs.otpInput?.focus());
                }
            } catch (e) {
                this.$refs.loginForm.submit();
            } finally {
                this.loading = false;
            }
        },
        async submitVerification() {
            this.errorMsg = '';
            this.loading = true;
            try {
                const res = await fetch(this.directUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        whatsapp_number: this.phone,
                        business_name: this.businessName,
                        pin: this.pinDigits,
                        password: this.password,
                        otp_code: this.otpCode,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.errorMsg = firstErr || data.message || 'Verifikasi gagal. Silakan coba lagi.';
                    if (this.step === 'pin') {
                        this.pinDigits = '';
                        this.$nextTick(() => this.$refs.pinHidden?.focus());
                    }
                    return;
                }
                window.location.href = data.redirect || this.defaultRedirect;
            } catch (e) {
                this.$refs.loginForm.submit();
            } finally {
                this.loading = false;
            }
        },
        async resendOtp() {
            if (this.cooldown > 0 || this.loading) return;
            this.errorMsg = '';
            this.loading = true;
            try {
                const res = await fetch(this.resendUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({ whatsapp_number: this.phone }),
                });
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.errorMsg = firstErr || data.message || 'Gagal mengirim ulang OTP.';
                    return;
                }
                this.infoMsg = 'Kode OTP baru dikirim ke WhatsApp ' + (data.phone_display || this.phoneDisplay) + '.';
                this.startCooldown(data.cooldown || 45);
            } catch (e) {
                this.errorMsg = 'Koneksi bermasalah. Coba lagi sebentar.';
            } finally {
                this.loading = false;
            }
        },
    };
};
</script>
@endonce
