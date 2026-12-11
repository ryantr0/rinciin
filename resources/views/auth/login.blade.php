<x-layouts.auth title="Masuk Pakai WhatsApp">
    <main class="min-h-screen grid lg:grid-cols-2 relative overflow-x-hidden">
        {{-- Sisi Kiri: Brand & Ringkasan Nilai ala Pesanvo --}}
        <div class="hidden lg:flex flex-col justify-between p-10 xl:p-14 bg-[#EA580C] text-white select-none">
            <div>
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-xs">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <div class="flex flex-col">
                        <span class="text-lg font-medium tracking-tight text-white">Rinciin</span>
                        <span class="text-xs text-[#FFEDD5]">Kalkulator Harga &amp; Kas F&amp;B</span>
                    </div>
                </a>
            </div>

            <div class="my-auto py-8 max-w-md space-y-5">
                <h2 class="text-3xl xl:text-4xl font-bold leading-[1.15] tracking-tight text-white">
                    Semua hitungan jualan &amp; kas warung, satu akun.
                </h2>

                <p class="text-sm xl:text-base leading-relaxed text-[#FFF7ED]/90">
                    Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food tanpa menebak. Pantau modal HPP per porsi, penjualan harian, hingga arus kas riil dari HP atau laptop.
                </p>

                <ul class="space-y-3 pt-2 text-sm text-[#FFF7ED]">
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-xs shrink-0 mt-0.5">1</span>
                        <span>Masuk cukup dengan nomor WhatsApp aktif; bisa tambah PIN 6 digit, Password, atau OTP sesuai kebutuhan.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-xs shrink-0 mt-0.5">2</span>
                        <span>Semua 4 menu utama langsung terbuka untuk dicoba (3x gratis per fitur).</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-xs shrink-0 mt-0.5">3</span>
                        <span>Nama pemilik dan cabang usaha dilengkapi opsional kapan saja di Pengaturan.</span>
                    </li>
                </ul>
            </div>

            <div class="text-xs text-[#FFEDD5]/85 flex flex-wrap items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} Rinciin · rinciin.com</span>
                <span>ShopeeFood · GrabFood · GoFood · Maxim</span>
            </div>
        </div>

        {{-- Sisi Kanan: Panel Form Login 2 Tahap Clean --}}
        @php
            $initialStep = old('auth_step_method', 'phone');
            if (! in_array($initialStep, ['phone', 'pin', 'password', 'otp'], true)) {
                $initialStep = 'phone';
            }
        @endphp
        <div class="relative flex flex-col justify-center min-h-screen bg-[#FFFFFF] p-6 sm:p-8 lg:p-10">
            {{-- Topbar Mobile --}}
            <div class="lg:hidden flex items-center justify-between gap-4 w-full mb-8">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="text-base font-medium text-[#18181B]">Rinciin</span>
                </a>
                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Masuk Aman</span>
            </div>

            <div class="w-full max-w-[400px] mx-auto my-auto py-4"
                 x-data="{
                     step: @js($initialStep),
                     phone: @js((string) old('whatsapp_number', '')),
                     phoneDisplay: @js((string) old('auth_phone_display', '')),
                     acquisitionSource: @js((string) old('acquisition_source', '')),
                     acquisitionSourceOther: @js((string) old('acquisition_source_other', '')),
                     needsAcquisitionSource: true,
                     pinDigits: '',
                     password: '',
                     showPassword: false,
                     otpCode: '',
                     errorMsg: @js($errors->first() ?: ''),
                     infoMsg: '',
                     loading: false,
                     cooldown: 0,
                     cooldownTimer: null,
                     csrfToken: @js(csrf_token()),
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
                             return;
                         }
                         this.loading = true;
                         try {
                             const res = await fetch('{{ route('auth.login.check') }}', {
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
                             this.needsAcquisitionSource = Boolean(data.needs_acquisition_source);
                             if (this.needsAcquisitionSource) {
                                 if (!this.acquisitionSource) {
                                     this.errorMsg = 'Pilih dulu dari mana Anda mengenal Rinciin.';
                                     this.$nextTick(() => this.$refs.acquisitionSelect?.focus());
                                     return;
                                 }
                                 if (this.acquisitionSource === 'other' && !this.acquisitionSourceOther.trim()) {
                                     this.errorMsg = 'Sebutkan sumber informasi lainnya.';
                                     this.$nextTick(() => this.$refs.acquisitionOtherInput?.focus());
                                     return;
                                 }
                             }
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
                             const res = await fetch('{{ route('auth.login.direct') }}', {
                                 method: 'POST',
                                 headers: {
                                     'Content-Type': 'application/json',
                                     'Accept': 'application/json',
                                     'X-CSRF-TOKEN': this.csrfToken,
                                 },
                                 body: JSON.stringify({
                                     whatsapp_number: this.phone,
                                     pin: this.pinDigits,
                                     password: this.password,
                                     otp_code: this.otpCode,
                                     acquisition_source: this.acquisitionSource,
                                     acquisition_source_other: this.acquisitionSourceOther,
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
                             window.location.href = data.redirect || '{{ route('app.calculator.index') }}';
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
                             const res = await fetch('{{ route('auth.login.otp.resend') }}', {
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
                 }">

                <div class="mb-6" x-show="step !== 'pin'">
                    <h1 class="text-2xl font-medium tracking-tight text-[#18181B]">Selamat Datang</h1>
                    <p class="mt-1.5 text-sm text-[#71717A]"
                       x-show="step === 'password' || step === 'otp'"
                       x-cloak
                       x-text="step === 'password'
                           ? 'Masukkan password untuk melanjutkan masuk.'
                           : 'Masukkan kode OTP 6 digit dari WhatsApp Anda.'"></p>
                </div>

                @if ($isLockedNewWa)
                    <div x-show="step === 'phone'" class="mb-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-xs sm:text-sm text-[#991B1B]">
                        <span class="font-medium">Pendaftaran nomor baru sedang ditutup sementara.</span> Nomor yang sudah pernah masuk tetap dapat langsung mengakses akun.
                    </div>
                @endif

                @if ($pendingDemo)
                    <div class="mb-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs space-y-1">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#EA580C] text-white font-medium text-[10px]">HASIL DEMO SIAP DIBUKA</span>
                        <div class="font-medium text-[#18181B]">{{ $pendingDemo['platform_name'] ?? 'ShopeeFood' }} · {{ $pendingDemo['product_name'] ?? 'Ayam Geprek' }}</div>
                    </div>
                @endif

                <div x-show="errorMsg" x-cloak class="mb-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-sm text-[#DC2626]" x-text="errorMsg"></div>

                <div x-show="infoMsg" x-cloak class="mb-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs text-[#C2410C]" x-text="infoMsg"></div>

                <form x-ref="loginForm" method="POST" action="{{ route('auth.login.direct') }}" @submit.prevent="submitForm()" class="space-y-4">
                    @csrf

                    {{-- Input Nomor WhatsApp (Disembunyikan saat masuk mode PIN agar clean & mobile-native) --}}
                    <div x-show="step !== 'pin'">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="whatsapp_number" class="block text-xs font-medium uppercase tracking-wider text-[#18181B]">
                                Nomor WhatsApp / Telepon
                            </label>
                            <button type="button"
                                    x-show="step !== 'phone'"
                                    x-cloak
                                    @click="resetToPhone()"
                                    class="text-xs text-[#EA580C] hover:underline cursor-pointer">
                                Ganti Nomor
                            </button>
                        </div>
                        <div class="flex items-center h-12 rounded-xl border border-[#E4E4E7] focus-within:border-[#EA580C] focus-within:ring-2 focus-within:ring-[#FED7AA] overflow-hidden transition"
                             :class="step !== 'phone' ? 'bg-[#FAFAFA]' : 'bg-white'">
                            <span class="px-3.5 h-full bg-[#F4F4F5] text-sm font-medium text-[#52525B] flex items-center border-r border-[#E4E4E7]">+62</span>
                            <input id="whatsapp_number"
                                   x-ref="phoneInput"
                                   name="whatsapp_number"
                                   type="tel"
                                   inputmode="numeric"
                                   required
                                   :readonly="step !== 'phone'"
                                   x-model="phone"
                                   autofocus
                                   class="w-full h-full px-3.5 text-sm sm:text-[15px] font-normal text-[#18181B] bg-transparent outline-none">
                        </div>
                    </div>

                    {{-- Sumber Informasi (Kenal sistem ini dari mana ala Pesanvo) --}}
                    <div x-show="step === 'phone' && needsAcquisitionSource"
                         class="rounded-2xl border border-[#E4E4E7] bg-[#FAFAFA] p-4 space-y-3">
                        <div>
                            <label for="acquisition_source" class="block text-xs font-medium uppercase tracking-wider text-[#18181B] mb-1.5">
                                Dari mana Anda mengenal Rinciin? <span class="text-[#DC2626]">*</span>
                            </label>
                            <select id="acquisition_source"
                                    x-ref="acquisitionSelect"
                                    name="acquisition_source"
                                    x-model="acquisitionSource"
                                    class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] focus:ring-2 focus:ring-[#FED7AA] bg-white text-sm text-[#18181B] outline-none transition">
                                <option value="">-- Pilih salah satu --</option>
                                @foreach (\App\Models\User::acquisitionSourceLabels() as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('acquisition_source')
                                <p class="mt-1.5 text-xs text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="acquisitionSource === 'other'" x-cloak>
                            <label for="acquisition_source_other" class="block text-xs font-medium uppercase tracking-wider text-[#18181B] mb-1.5">
                                Sebutkan sumber lainnya <span class="text-[#DC2626]">*</span>
                            </label>
                            <input id="acquisition_source_other"
                                   x-ref="acquisitionOtherInput"
                                   name="acquisition_source_other"
                                   type="text"
                                   maxlength="150"
                                   x-model="acquisitionSourceOther"
                                   class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] focus:ring-2 focus:ring-[#FED7AA] bg-white text-sm text-[#18181B] outline-none transition">
                            <p class="mt-1 text-[11px] text-[#71717A]">Contoh: Podcast, Grup WA, Flyer, atau Iklan.</p>
                            @error('acquisition_source_other')
                                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- UI Khusus PIN 6 Digit: Clean tanpa kolom nomor di atasnya --}}
                    <div x-show="step === 'pin'" x-cloak class="space-y-5 py-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#18181B] tabular-nums">
                                <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                                <span x-text="phoneDisplay || phone"></span>
                            </span>
                            <button type="button"
                                    @click="resetToPhone()"
                                    class="text-xs text-[#EA580C] hover:underline cursor-pointer">
                                Ganti Nomor
                            </button>
                        </div>

                        <div class="space-y-1">
                            <h1 class="text-2xl font-medium tracking-tight text-[#18181B]">Masukkan PIN Keamanan</h1>
                            <p class="text-sm text-[#71717A]">Ketik 6 digit PIN akun Anda untuk langsung masuk.</p>
                        </div>

                        <div class="relative" @click="focusPinBox()">
                            <input x-ref="pinHidden"
                                   name="pin"
                                   type="tel"
                                   inputmode="numeric"
                                   maxlength="6"
                                   autocomplete="one-time-code"
                                   :value="pinDigits"
                                   @input="onPinInput($event)"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                   aria-label="PIN 6 digit">
                            <div class="grid grid-cols-6 gap-2 sm:gap-2.5 pointer-events-none select-none">
                                @for ($i = 0; $i < 6; $i++)
                                    <div class="h-14 rounded-2xl border flex items-center justify-center transition"
                                         :class="pinDigits.length === {{ $i }}
                                             ? 'border-[#EA580C] ring-2 ring-[#FED7AA] bg-[#FFF7ED]/40'
                                             : (pinDigits.length > {{ $i }}
                                                 ? 'border-[#18181B] bg-[#FAFAFA]'
                                                 : 'border-[#E4E4E7] bg-white')">
                                        <span x-show="pinDigits.length > {{ $i }}" class="w-3 h-3 rounded-full bg-[#18181B]"></span>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Password muncul tepat di bawah input nomor --}}
                    <div x-show="step === 'password'" x-cloak class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="login_password" class="block text-xs font-medium uppercase tracking-wider text-[#18181B]">
                                Password Akun
                            </label>
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="text-xs text-[#EA580C] cursor-pointer"
                                    x-text="showPassword ? 'Sembunyikan' : 'Lihat Password'"></button>
                        </div>
                        <input id="login_password"
                               x-ref="passwordInput"
                               name="password"
                               :type="showPassword ? 'text' : 'password'"
                               x-model="password"
                               autocomplete="current-password"
                               class="w-full h-12 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] focus:ring-2 focus:ring-[#FED7AA] bg-white text-sm text-[#18181B] outline-none transition">
                    </div>

                    {{-- Kolom OTP WhatsApp muncul tepat di bawah input nomor --}}
                    <div x-show="step === 'otp'" x-cloak class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="login_otp" class="block text-xs font-medium uppercase tracking-wider text-[#18181B]">
                                Kode OTP WhatsApp (6 Digit)
                            </label>
                            <button type="button"
                                    @click="resendOtp()"
                                    :disabled="cooldown > 0 || loading"
                                    :class="cooldown > 0 ? 'text-[#A1A1AA] cursor-not-allowed' : 'text-[#EA580C] hover:underline cursor-pointer'"
                                    class="text-xs">
                                <span x-show="cooldown > 0" x-text="'Kirim ulang (' + cooldown + 'd)'"></span>
                                <span x-show="cooldown === 0">Kirim Ulang Kode</span>
                            </button>
                        </div>
                        <input id="login_otp"
                               x-ref="otpInput"
                               name="otp_code"
                               type="tel"
                               inputmode="numeric"
                               maxlength="6"
                               autocomplete="one-time-code"
                               x-model="otpCode"
                               class="w-full h-12 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] focus:ring-2 focus:ring-[#FED7AA] bg-white text-center text-lg tracking-[0.45em] tabular-nums text-[#18181B] outline-none transition">
                    </div>

                    <button type="submit"
                            :disabled="loading"
                            class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm transition cursor-pointer disabled:opacity-60">
                        <span x-show="loading">Memproses...</span>
                        <span x-show="!loading" x-text="step === 'pin'
                            ? 'Buka Dengan PIN'
                            : (step === 'password'
                                ? 'Masuk Sekarang'
                                : (step === 'otp'
                                    ? 'Verifikasi OTP & Masuk'
                                    : @js($pendingDemo ? 'Masuk & Buka Hasil Demo' : 'Masuk Pakai WhatsApp')))"></span>
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-[#E4E4E7]">
                    <a href="{{ route('landing') }}"
                       class="inline-flex w-full h-11 items-center justify-center gap-2 rounded-xl border border-[#E4E4E7] bg-white text-sm font-medium text-[#18181B] hover:border-[#EA580C] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        <span>Kembali ke Website</span>
                    </a>
                </div>

                <div class="mt-5 flex items-center justify-center gap-3 text-xs text-[#71717A]">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Privasi</a>
                    <span>·</span>
                    <a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat</a>
                    <span>·</span>
                    <a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Bantuan</a>
                </div>
            </div>
        </div>
    </main>
</x-layouts.auth>
