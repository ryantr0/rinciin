@php
    $landingSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'Rinciin',
        'url' => url('/'),
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web, Android, iOS',
        'inLanguage' => 'id-ID',
        'description' => 'Kalkulator harga jual F&B untuk ShopeeFood, GrabFood, GoFood, Maxim Food, rincian HPP bahan baku dan kemasan, penjualan harian, serta arus kas warung.',
    ];
    $communityWaUrl = \App\Support\RinciinContact::communityWhatsappUrl();
    $communityWaDisplay = \App\Support\RinciinContact::supportWhatsappDisplay();
    $communityFbUrl = \App\Support\RinciinContact::communityFacebookUrl();
    $supportWaUrl = \App\Support\RinciinContact::whatsappUrl('Halo Admin Rinciin, saya butuh info tentang Rinciin.');
    $pendingDemo = session('pending_demo_calc');
    $isLockedNewWa = app(\App\Services\Auth\WhatsAppOtpService::class)->isNewRegistrationLocked();
    $heroInitialStep = old('auth_step_method', 'phone');
    if (! in_array($heroInitialStep, ['phone', 'pin', 'password', 'otp'], true)) {
        $heroInitialStep = 'phone';
    }
    $heroAuthConfig = [
        'initialStep' => $heroInitialStep,
        'phone' => (string) old('whatsapp_number', ''),
        'businessName' => (string) old('business_name', ''),
        'phoneDisplay' => (string) old('auth_phone_display', ''),
        'errorMsg' => $errors->first() ?: '',
        'csrfToken' => csrf_token(),
        'checkUrl' => route('auth.login.check'),
        'directUrl' => route('auth.login.direct'),
        'resendUrl' => route('auth.login.otp.resend'),
        'defaultRedirect' => route('app.calculator.index'),
        'submitLabel' => $pendingDemo ? 'Masuk & Buka Hasil Demo' : 'Mulai Gratis',
    ];
@endphp
<x-layouts.public
    title="Rinciin Hitung Harga Jual F&B Tanpa Nombok"
    description="Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food. Hitung modal HPP bahan dan kemasan, penjualan harian, refund, hingga arus kas warung dalam satu aplikasi."
    :schema="$landingSchema">

<div data-rinciin-landing class="relative overflow-x-clip bg-white text-[#141518]">

    {{-- HEADER BIASA & BERSIH (transparan saat di paling atas Hero oranye, putih solid saat discroll) --}}
    <header data-fm-navbar
            x-data="{ mobileMenuOpen: false }"
            @keydown.escape.window="mobileMenuOpen = false"
            :class="mobileMenuOpen ? 'is-scrolled bg-white border-[#E5E3DE]' : ''"
            class="group fixed top-0 inset-x-0 z-50 w-full bg-transparent border-b border-transparent [&.is-scrolled]:bg-white/95 [&.is-scrolled]:backdrop-blur-md [&.is-scrolled]:border-[#E5E3DE] transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0 hover:opacity-85 transition-opacity">
                <span class="w-8 h-8 rounded-lg bg-white p-1 flex items-center justify-center group-[.is-scrolled]:bg-transparent group-[.is-scrolled]:p-0 transition-all">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Logo Rinciin" class="w-full h-full object-contain">
                </span>
                <span class="font-bold text-[17px] tracking-[-0.025em] text-white group-[.is-scrolled]:text-[#141518] transition-colors">Rinciin</span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-[13.5px] font-medium text-white/90 group-[.is-scrolled]:text-[#57534E] transition-colors" aria-label="Navigasi Utama">
                <a href="#demo-hitung-cepat" class="py-2 hover:text-white group-[.is-scrolled]:hover:text-[#141518] transition-colors">Simulasi</a>
                <a href="#showcase-mobile" class="py-2 hover:text-white group-[.is-scrolled]:hover:text-[#141518] transition-colors">Aplikasi HP</a>
                <a href="#fitur-bento" class="py-2 hover:text-white group-[.is-scrolled]:hover:text-[#141518] transition-colors">Fitur</a>
                <a href="#showcase-laptop" class="py-2 hover:text-white group-[.is-scrolled]:hover:text-[#141518] transition-colors">Web Desktop</a>
                <a href="{{ route('tutorial') }}" class="py-2 hover:text-white group-[.is-scrolled]:hover:text-[#141518] transition-colors">Tutorial</a>
            </nav>

            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                @auth
                    <a href="{{ route('app.calculator.index') }}"
                       class="rounded-full bg-white text-[#141518] hover:bg-[#FFF7ED] group-[.is-scrolled]:bg-[#141518] group-[.is-scrolled]:text-white group-[.is-scrolled]:hover:bg-[#EA580C] px-5 h-9.5 inline-flex items-center justify-center text-[13px] font-semibold transition-colors">
                        Buka Aplikasi
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       onclick="if (window.focusRinciinHeroLogin) { window.focusRinciinHeroLogin(); return false; }"
                       class="rounded-full px-4 h-9.5 inline-flex items-center justify-center text-[13px] font-semibold text-white hover:bg-white/15 group-[.is-scrolled]:text-[#141518] group-[.is-scrolled]:hover:bg-black/5 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('login') }}"
                       onclick="if (window.focusRinciinHeroLogin) { window.focusRinciinHeroLogin(); return false; }"
                       class="rounded-full bg-white text-[#141518] hover:bg-[#FFF7ED] group-[.is-scrolled]:bg-[#141518] group-[.is-scrolled]:text-white group-[.is-scrolled]:hover:bg-[#EA580C] px-5 h-9.5 inline-flex items-center justify-center text-[13px] font-semibold transition-colors">
                        Mulai Gratis
                    </a>
                @endauth
            </div>

            {{-- Mobile Header Actions --}}
            <div class="flex md:hidden items-center gap-2 shrink-0">
                <a href="{{ route('tutorial') }}"
                   class="h-9 px-3 rounded-full text-xs font-semibold text-white/90 hover:text-white group-[.is-scrolled]:text-[#57534E] group-[.is-scrolled]:hover:text-[#141518] inline-flex items-center justify-center whitespace-nowrap transition-colors">
                    Tutorial
                </a>
                <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                   @if (! auth()->check())
                       onclick="if (window.focusRinciinHeroLogin) { window.focusRinciinHeroLogin(); return false; }"
                   @endif
                   class="h-9 px-4 rounded-full bg-white text-[#141518] group-[.is-scrolled]:bg-[#141518] group-[.is-scrolled]:text-white text-xs font-semibold inline-flex items-center justify-center whitespace-nowrap transition-colors">
                    {{ auth()->check() ? 'Aplikasi' : 'Masuk' }}
                </a>
                <button type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        aria-label="Menu"
                        class="w-9 h-9 rounded-full border border-white/35 bg-white/12 text-white group-[.is-scrolled]:border-[#E5E3DE] group-[.is-scrolled]:bg-white group-[.is-scrolled]:text-[#141518] flex items-center justify-center cursor-pointer transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                        <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown Drawer --}}
        <div x-show="mobileMenuOpen" x-cloak class="md:hidden border-t border-[#E5E3DE] bg-white px-4 py-3 space-y-1 text-sm font-medium text-[#141518]">
            <a @click="mobileMenuOpen = false" href="#demo-hitung-cepat" class="block px-3 py-2.5 rounded-xl hover:bg-[#FAF9F7]">Simulasi Hitung Cepat</a>
            <a @click="mobileMenuOpen = false" href="#showcase-mobile" class="block px-3 py-2.5 rounded-xl hover:bg-[#FAF9F7]">Tampilan Aplikasi HP</a>
            <a @click="mobileMenuOpen = false" href="#fitur-bento" class="block px-3 py-2.5 rounded-xl hover:bg-[#FAF9F7]">Fitur Utama</a>
            <a @click="mobileMenuOpen = false" href="#showcase-laptop" class="block px-3 py-2.5 rounded-xl hover:bg-[#FAF9F7]">Web Desktop</a>
            <a @click="mobileMenuOpen = false" href="{{ route('tutorial') }}" class="block px-3 py-2.5 rounded-xl hover:bg-[#FAF9F7]">Tutorial Penggunaan</a>
        </div>
    </header>

    {{-- HERO: Orange Rinciin Background + Inline WA Signup Card + Realistic Titanium iPhone Demo --}}
    <section class="rinciin-hero-gradient relative overflow-hidden">
        <div id="demo-hitung-cepat" class="scroll-mt-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 sm:pt-28 lg:pt-28 pb-12 lg:pb-16"
             x-data="landingDemo({
                 demoProducts: @js($demoProducts),
                 selectedDemoId: '{{ $demoProducts[0]['id'] }}',
                 platformCode: @js($demoConfig['platform'] ?? 'shopeefood'),
                 campaignIds: @js($campaigns->where('is_active', true)->filter(fn ($c) => $c->platform?->code === ($demoConfig['platform'] ?? 'shopeefood'))->filter(fn ($c) => $c->is_mandatory || $c->code === 'voucher_premium')->pluck('id')->values()),
                 mandatoryIds: @js($campaigns->where('is_active', true)->where('is_mandatory', true)->pluck('id')->values()),
                 campaignMeta: @js($campaigns->where('is_active', true)->map(fn ($c) => ['id' => (int) $c->id, 'code' => $c->code, 'platform' => $c->platform?->code, 'campaign_group' => $c->campaign_group ?? 'co_funding', 'exclusive_group' => $c->exclusive_group, 'is_mandatory' => (bool) $c->is_mandatory])->values()),
             })">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                {{-- Left Column: Headline + Inline WA Register/Login Card (Above the Fold) --}}
                <div class="lg:col-span-6 space-y-6">
                    <div class="space-y-3.5 max-w-xl">
                        <h1 data-fm-hero-item class="text-[32px] sm:text-[42px] xl:text-[48px] font-bold leading-[1.06] tracking-[-0.035em] text-white">
                            Jangan sampai orderanmu boncos, daftar sekarang!
                        </h1>

                        <p data-fm-hero-item class="text-[15px] sm:text-base text-white/90 leading-relaxed">
                            Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim dengan hitungan bersih masuk kantong serta buku kas warung.
                        </p>
                    </div>

                    {{-- Inline Register / Login Card right inside Hero --}}
                    <div id="daftar-hero"
                         data-fm-hero-item
                         class="scroll-mt-24 rounded-2xl bg-white text-[#141518] p-5 sm:p-6 shadow-[0_24px_56px_-20px_rgba(124,45,18,0.45)] max-w-md w-full">
                        @if (auth()->check())
                            <div class="space-y-3">
                                <div class="text-xs font-mono uppercase tracking-wider text-[#EA580C]">Akun Aktif</div>
                                <div>
                                    <div class="text-lg font-semibold text-[#141518]">Kamu sudah masuk</div>
                                    <p class="text-xs text-[#57534E] mt-1">Langsung lanjut hitung harga jual, HPP, dan buku kas warungmu.</p>
                                </div>
                                <a href="{{ route('app.calculator.index') }}"
                                   class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-semibold text-sm inline-flex items-center justify-center transition-colors">
                                    Buka Aplikasi
                                </a>
                            </div>
                        @else
                            @include('auth.partials.quick-login-script')
                            <div x-data="rinciinQuickAuth(@js($heroAuthConfig))" class="space-y-4">
                                <div x-show="step !== 'pin'" class="space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-[17px] font-bold tracking-[-0.02em] text-[#141518]">Daftar atau Masuk</div>
                                        <span class="text-[11px] font-mono text-[#EA580C]">Tanpa OTP</span>
                                    </div>
                                    <p class="text-xs text-[#57534E]">Masukkan nomor WhatsApp aktif untuk langsung pakai Rinciin.</p>
                                </div>

                                @if ($isLockedNewWa)
                                    <div x-show="step === 'phone'" class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3 py-2 text-xs text-[#991B1B]">
                                        Pendaftaran nomor baru sedang ditutup sementara. Nomor lama tetap bisa masuk.
                                    </div>
                                @endif

                                @if ($pendingDemo)
                                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] px-3 py-2 text-xs flex items-center justify-between gap-2">
                                        <span class="font-semibold text-[#C2410C]">Hasil demo siap dibuka</span>
                                        <span class="text-[#57534E] truncate">{{ $pendingDemo['platform_name'] ?? 'ShopeeFood' }}</span>
                                    </div>
                                @endif

                                <div x-show="errorMsg" x-cloak class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3 py-2.5 text-xs text-[#DC2626]" x-text="errorMsg"></div>
                                <div x-show="infoMsg" x-cloak class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] px-3 py-2.5 text-xs text-[#C2410C]" x-text="infoMsg"></div>

                                <form x-ref="loginForm" method="POST" action="{{ route('auth.login.direct') }}" @submit.prevent="submitForm()" class="space-y-3.5">
                                    @csrf

                                    {{-- Field 1: Nomor WhatsApp --}}
                                    <div x-show="step !== 'pin'">
                                        <div class="mb-1.5 flex items-center justify-between gap-2">
                                            <label for="hero_whatsapp_number" class="block text-xs font-semibold text-[#141518]">
                                                Nomor WhatsApp
                                            </label>
                                            <button type="button"
                                                    x-show="step !== 'phone'"
                                                    x-cloak
                                                    @click="resetToPhone()"
                                                    class="text-xs font-medium text-[#EA580C] hover:underline cursor-pointer">
                                                Ganti Nomor
                                            </button>
                                        </div>
                                        <div class="flex items-center h-11.5 rounded-xl border border-[#D6D3CD] focus-within:border-[#EA580C] focus-within:ring-2 focus-within:ring-[#EA580C]/15 overflow-hidden transition"
                                             :class="step !== 'phone' ? 'bg-[#FAF9F7]' : 'bg-white'">
                                            <span class="px-3.5 h-full bg-[#F5F4F0] text-xs font-mono font-semibold text-[#57534E] flex items-center border-r border-[#D6D3CD]">+62</span>
                                            <input id="hero_whatsapp_number"
                                                   x-ref="phoneInput"
                                                   name="whatsapp_number"
                                                   type="tel"
                                                   inputmode="numeric"
                                                   required
                                                   :readonly="step !== 'phone'"
                                                   x-model="phone"
                                                   class="w-full h-full px-3 text-sm font-medium text-[#141518] bg-transparent outline-none">
                                        </div>
                                    </div>

                                    {{-- Field 2: Nama Toko (Opsional) --}}
                                    <div x-show="step === 'phone'">
                                        <label for="hero_business_name" class="block text-xs font-semibold text-[#141518] mb-1.5">
                                            Nama Toko <span class="text-[#78716C] font-normal">(Opsional)</span>
                                        </label>
                                        <input id="hero_business_name"
                                               name="business_name"
                                               type="text"
                                               maxlength="120"
                                               x-model="businessName"
                                               class="w-full h-11.5 px-3.5 rounded-xl border border-[#D6D3CD] focus:border-[#EA580C] focus:ring-2 focus:ring-[#EA580C]/15 bg-white text-sm text-[#141518] outline-none transition">
                                        <p class="mt-1 text-[11px] text-[#78716C]">Bisa dikosongkan dan diubah kapan saja di Pengaturan.</p>
                                    </div>

                                    {{-- Challenge PIN 6 Digit --}}
                                    <div x-show="step === 'pin'" x-cloak class="space-y-3 py-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FAF9F7] border border-[#E5E3DE] text-xs font-mono text-[#141518]">
                                                <span x-text="phoneDisplay || phone"></span>
                                            </span>
                                            <button type="button" @click="resetToPhone()" class="text-xs font-medium text-[#EA580C] hover:underline cursor-pointer">
                                                Ganti Nomor
                                            </button>
                                        </div>
                                        <div>
                                            <div class="text-base font-bold text-[#141518]">Masukkan PIN Keamanan</div>
                                            <div class="text-xs text-[#78716C]">Ketik 6 digit PIN akun Anda.</div>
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
                                            <div class="grid grid-cols-6 gap-1.5 pointer-events-none select-none">
                                                @for ($i = 0; $i < 6; $i++)
                                                    <div class="h-12 rounded-xl border flex items-center justify-center transition"
                                                         :class="pinDigits.length === {{ $i }}
                                                             ? 'border-[#EA580C] ring-2 ring-[#EA580C]/20 bg-[#FFF7ED]/50'
                                                             : (pinDigits.length > {{ $i }}
                                                                 ? 'border-[#141518] bg-[#FAF9F7]'
                                                                 : 'border-[#E5E3DE] bg-white')">
                                                        <span x-show="pinDigits.length > {{ $i }}" class="w-2.5 h-2.5 rounded-full bg-[#141518]"></span>
                                                    </div>
                                                @endfor
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Challenge Password --}}
                                    <div x-show="step === 'password'" x-cloak class="space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="hero_login_password" class="block text-xs font-semibold text-[#141518]">
                                                Password Akun
                                            </label>
                                            <button type="button" @click="showPassword = !showPassword" class="text-xs font-medium text-[#EA580C] cursor-pointer" x-text="showPassword ? 'Sembunyikan' : 'Lihat'"></button>
                                        </div>
                                        <input id="hero_login_password"
                                               x-ref="passwordInput"
                                               name="password"
                                               :type="showPassword ? 'text' : 'password'"
                                               x-model="password"
                                               autocomplete="current-password"
                                               class="w-full h-11.5 px-3.5 rounded-xl border border-[#D6D3CD] focus:border-[#EA580C] focus:ring-2 focus:ring-[#EA580C]/15 bg-white text-sm text-[#141518] outline-none transition">
                                    </div>

                                    {{-- Challenge OTP --}}
                                    <div x-show="step === 'otp'" x-cloak class="space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="hero_login_otp" class="block text-xs font-semibold text-[#141518]">
                                                Kode OTP WhatsApp
                                            </label>
                                            <button type="button"
                                                    @click="resendOtp()"
                                                    :disabled="cooldown > 0 || loading"
                                                    :class="cooldown > 0 ? 'text-[#A8A29E] cursor-not-allowed' : 'text-[#EA580C] hover:underline cursor-pointer'"
                                                    class="text-xs font-medium">
                                                <span x-show="cooldown > 0" x-text="'Ulang (' + cooldown + 'd)'"></span>
                                                <span x-show="cooldown === 0">Kirim Ulang</span>
                                            </button>
                                        </div>
                                        <input id="hero_login_otp"
                                               x-ref="otpInput"
                                               name="otp_code"
                                               type="tel"
                                               inputmode="numeric"
                                               maxlength="6"
                                               autocomplete="one-time-code"
                                               x-model="otpCode"
                                               class="w-full h-11.5 px-3.5 rounded-xl border border-[#D6D3CD] focus:border-[#EA580C] focus:ring-2 focus:ring-[#EA580C]/15 bg-white text-center text-base font-mono tracking-[0.4em] text-[#141518] outline-none transition">
                                    </div>

                                    <button type="submit"
                                            :disabled="loading"
                                            class="w-full h-11.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-semibold text-sm transition-colors cursor-pointer disabled:opacity-60">
                                        <span x-show="loading">Memproses...</span>
                                        <span x-show="!loading" x-text="ctaButtonLabel">{{ $pendingDemo ? 'Masuk & Buka Hasil Demo' : 'Mulai Gratis' }}</span>
                                    </button>
                                </form>

                                <p class="text-[11px] text-[#78716C] text-center">
                                    Nomor baru otomatis jadi akun · Tanpa password · Gratis coba
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Quiet Trust Meta on Orange Hero: Supported by Pradipa Group + Join Komunitas link --}}
                    <div data-fm-hero-item class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                        <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-white text-[#141518] shadow-xs">
                            <span class="text-[#57534E]">Supported by <strong class="font-semibold text-[#0B2249]">Pradipa Group</strong></span>
                            <span class="h-4 w-px bg-[#E5E3DE]"></span>
                            <img src="/images/rinciin/pradipa-group.png" alt="Supported by Pradipa Group" class="h-5 w-auto object-contain">
                        </div>
                        <button type="button"
                                @click="$dispatch('rinciin-open-community', { channel: '' })"
                                class="h-8 px-3.5 rounded-full border border-white/40 bg-white/12 hover:bg-white/22 text-white font-semibold transition-colors cursor-pointer">
                            Join Komunitas
                        </button>
                    </div>
                </div>

                {{-- Right Column: Flustra-Grade Brushed Titanium iPhone Holding Live Interactive Demo --}}
                <div class="lg:col-span-6 flex justify-center lg:justify-end">
                    <div data-fm-hero-phone class="rinciin-real-phone w-[296px] sm:w-[322px] lg:w-[336px] shrink-0">
                        <span class="rinciin-phone-bt a" aria-hidden="true"></span>
                        <span class="rinciin-phone-bt v1" aria-hidden="true"></span>
                        <span class="rinciin-phone-bt v2" aria-hidden="true"></span>
                        <span class="rinciin-phone-bt p" aria-hidden="true"></span>

                        <div class="rinciin-phone-scr">
                            {{-- Realistic iOS Status Bar --}}
                            <div class="rinciin-phone-statusbar">
                                <span class="font-mono text-[10.5px]">9:41</span>
                                <div class="flex items-center gap-1" aria-hidden="true">
                                    <svg class="w-3.5 h-2.5 fill-[#141518]" viewBox="0 0 18 12"><rect x="0" y="8" width="3" height="4" rx="0.8"/><rect x="4.5" y="5.5" width="3" height="6.5" rx="0.8"/><rect x="9" y="3" width="3" height="9" rx="0.8"/><rect x="13.5" y="0" width="3" height="12" rx="0.8"/></svg>
                                    <svg class="w-5 h-2.5" viewBox="0 0 25 12" fill="none"><rect x="0.75" y="0.75" width="20.5" height="10.5" rx="2.5" stroke="#141518" stroke-opacity="0.45" stroke-width="1.2"/><rect x="2.5" y="2.5" width="14.5" height="7" rx="1.2" fill="#141518"/><path d="M23 4v4a1.5 1.5 0 000-4z" fill="#141518" fill-opacity="0.45"/></svg>
                                </div>
                            </div>

                            {{-- Authentic Mini App Header --}}
                            <div class="px-3 pb-2.5">
                                <div class="h-10 px-2.5 rounded-full bg-[#EA580C] text-white flex items-center justify-between gap-2 shadow-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-white p-0.5 flex items-center justify-center shrink-0">
                                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                                        </span>
                                        <span class="text-[11.5px] font-semibold truncate">Hitung Cepat</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-white/20 text-[9.5px] font-medium shrink-0"
                                          x-text="hasCalculated ? 'Di-Blur' : 'Demo'"></span>
                                </div>
                            </div>

                            {{-- Interactive Screen Body --}}
                            <div class="flex-1 overflow-y-auto no-scrollbar px-3 pb-3 space-y-2.5">
                                {{-- Step 1: Real interactive calculator inputs --}}
                                <div x-show="!hasCalculated" x-ref="demoStep1" class="space-y-2.5">
                                    <div class="rounded-2xl bg-white border border-[#E5E3DE] p-3 space-y-2.5">
                                        <div>
                                            <label class="block text-[10.5px] font-semibold text-[#141518] mb-1">Pilih Menu</label>
                                            <select x-model="selectedDemoId"
                                                    class="w-full h-9 px-2.5 rounded-xl border border-[#D6D3CD] bg-[#FAF9F7] text-[11px] font-medium text-[#141518] outline-none focus:border-[#EA580C]">
                                                <template x-for="item in demoProducts" :key="item.id">
                                                    <option :value="item.id" x-text="item.name"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[10.5px] font-semibold text-[#141518] mb-1">Pilih 1 Platform</label>
                                            <div class="grid grid-cols-2 gap-1.5">
                                                @foreach ($platforms as $pl)
                                                    <button type="button"
                                                            @click="platformCode = '{{ $pl->code }}'; window.rinciinPulseEl?.($el)"
                                                            :class="platformCode === '{{ $pl->code }}' ? 'border-[#EA580C] bg-[#FFF7ED] text-[#C2410C]' : 'border-[#E5E3DE] bg-white text-[#141518] hover:border-[#D6D3CD]'"
                                                            class="h-8.5 px-2 rounded-xl border flex items-center gap-1.5 text-[10.5px] font-medium transition cursor-pointer">
                                                        <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-4 h-4 object-contain shrink-0">
                                                        <span class="truncate">{{ $pl->name }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1">
                                                <label class="text-[10.5px] font-semibold text-[#141518]">Campaign / Promo</label>
                                                <span x-show="platformCode === 'shopeefood' || platformCode === 'gofood'"
                                                      x-cloak
                                                      class="text-[9px] text-[#C2410C] font-medium"
                                                      x-text="platformCode === 'gofood' ? 'Maks 1' : 'Pilih 1'"></span>
                                            </div>
                                            <div class="space-y-1">
                                                @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => $c->is_mandatory || $c->campaign_group === 'co_funding') as $camp)
                                                    @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                                    <label x-show="isCampaignForPlatform('{{ $campPlatformCode }}')"
                                                           x-cloak
                                                           class="flex items-center justify-between gap-1.5 px-2 py-1.5 rounded-xl border text-[10.5px] cursor-pointer {{ $camp->is_mandatory ? 'bg-[#F5F4F0] border-[#E5E3DE]' : 'bg-white border-[#E5E3DE] hover:border-[#EA580C]/60' }} transition">
                                                        <span class="flex items-center gap-1.5 min-w-0">
                                                            @if ($camp->is_mandatory)
                                                                <input type="checkbox" value="{{ $camp->id }}" checked disabled class="rounded border-[#D6D3CD] text-[#EA580C] shrink-0">
                                                            @else
                                                                <input type="checkbox" :checked="campaignIds.includes({{ $camp->id }})" @change="toggleDemoCampaign({{ $camp->id }})" class="rounded border-[#D6D3CD] text-[#EA580C] shrink-0">
                                                            @endif
                                                            <span class="truncate">{{ $camp->label }}</span>
                                                        </span>
                                                        @if ($camp->is_mandatory)
                                                            <span class="px-1.5 py-0.5 rounded bg-[#EA580C] text-white text-[8.5px] font-semibold shrink-0">Wajib</span>
                                                        @elseif ($camp->exclusive_group)
                                                            <span class="px-1.5 py-0.5 rounded bg-[#FFF7ED] text-[#C2410C] text-[8.5px] font-semibold shrink-0">Pilih 1</span>
                                                        @endif
                                                    </label>
                                                @endforeach
                                            </div>

                                            <div x-show="hasExtendedForPlatform()" x-cloak class="mt-1.5 space-y-1">
                                                <button type="button"
                                                        @click="showExtendedPromos = !showExtendedPromos"
                                                        class="w-full h-7.5 px-2 rounded-lg border border-[#E5E3DE] bg-[#FAF9F7] flex items-center justify-between text-[10px] font-medium text-[#57534E] cursor-pointer">
                                                    <span class="flex items-center gap-1 min-w-0">
                                                        <span class="truncate">Iklan &amp; Layanan Lainnya</span>
                                                        <span x-show="extendedCount > 0" class="px-1 rounded bg-[#FFF7ED] text-[#C2410C]" x-text="extendedCount"></span>
                                                    </span>
                                                    <span x-text="showExtendedPromos ? '−' : '+'"></span>
                                                </button>
                                                <div x-show="showExtendedPromos" x-cloak class="space-y-1 pt-0.5">
                                                    @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => ! $c->is_mandatory && in_array($c->campaign_group, ['ads', 'other'], true)) as $camp)
                                                        @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                                        <label x-show="isCampaignForPlatform('{{ $campPlatformCode }}')"
                                                               x-cloak
                                                               class="flex items-center justify-between px-2 py-1.5 rounded-xl border bg-white border-[#E5E3DE] text-[10.5px] cursor-pointer">
                                                            <span class="flex items-center gap-1.5 min-w-0">
                                                                <input type="checkbox" :checked="campaignIds.includes({{ $camp->id }})" @change="toggleDemoCampaign({{ $camp->id }})" class="rounded border-[#D6D3CD] text-[#EA580C] shrink-0">
                                                                <span class="truncate">{{ $camp->label }}</span>
                                                            </span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>

                                        <button type="button"
                                                @click="calculateDemo()"
                                                :disabled="loading"
                                                class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                            <span x-show="!loading">Buatkan Estimasi Harga Jual</span>
                                            <span x-show="loading" x-cloak>Menghitung estimasi...</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Step 2: Real Blurred Result Inside Phone --}}
                                <div x-show="hasCalculated" x-ref="demoStep2" x-cloak class="space-y-2.5">
                                    <div class="rounded-xl bg-white border border-[#E5E3DE] px-3 py-2 text-[11px] flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[#141518] truncate" x-text="preview?.product_name"></div>
                                            <div class="text-[10px] text-[#78716C]" x-text="preview?.platform_name"></div>
                                        </div>
                                        <button type="button" @click="backToStep1()" class="text-[10.5px] font-semibold text-[#EA580C] underline shrink-0 cursor-pointer">Ubah</button>
                                    </div>

                                    <div class="relative rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] p-3.5 overflow-hidden space-y-3">
                                        <div class="select-none blur-md opacity-75 pointer-events-none space-y-2">
                                            <div class="text-[10.5px] text-[#C2410C]">Estimasi Harga Jual</div>
                                            <div class="text-2xl font-bold font-mono tabular-nums text-[#141518]" x-text="preview?.masked_price || 'Rp 37.500'"></div>
                                            <div class="space-y-1 border-t border-[#FED7AA] pt-2 text-[10.5px] text-[#57534E]">
                                                <div class="flex justify-between"><span>Estimasi Uang Diterima</span><span x-text="preview ? 'Rp ' + Number(preview.net_payout_idr || 0).toLocaleString('id-ID') : 'Rp 20.125'"></span></div>
                                                <div class="flex justify-between"><span>Estimasi Untung Bersih</span><span x-text="preview ? '+Rp ' + Number(preview.net_profit_idr || 0).toLocaleString('id-ID') : '+Rp 6.125'"></span></div>
                                            </div>
                                        </div>

                                        <div class="relative z-10 -mt-10 bg-white rounded-xl border border-[#E5E3DE] p-3 text-center space-y-2 shadow-sm">
                                            <div class="text-[10px] font-mono uppercase tracking-wider text-[#EA580C]">Hasil Di-Blur</div>
                                            <div class="text-xs font-semibold text-[#141518]">Masuk untuk lihat angka penuh</div>
                                            <a :href="loginUrl"
                                               onclick="if (window.focusRinciinHeroLogin) { window.focusRinciinHeroLogin(); return false; }"
                                               class="w-full h-9 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-semibold flex items-center justify-center transition-colors">
                                                Login
                                            </a>
                                            <div class="text-[10px] text-[#78716C]">Cukup nomor WA · Hasil langsung terbuka</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Authentic Mini 5-Tab Liquid Glass Bottom Dock --}}
                            <div class="px-2.5 pt-1">
                                <div class="h-11 rounded-full bg-[#EA580C] text-white flex items-center justify-around px-1 text-[8.5px] font-medium shadow-sm">
                                    <div class="h-9 px-2.5 rounded-full bg-white text-[#EA580C] font-bold flex flex-col items-center justify-center leading-tight">
                                        <span>Hitung</span>
                                    </div>
                                    <div class="flex flex-col items-center justify-center"><span>Menu</span></div>
                                    <div class="flex flex-col items-center justify-center"><span>Jual</span></div>
                                    <div class="flex flex-col items-center justify-center"><span>Kas</span></div>
                                    <div class="flex flex-col items-center justify-center"><span>Set</span></div>
                                </div>
                            </div>
                            <div class="rinciin-phone-homebar" aria-hidden="true"></div>
                        </div>

                        <div class="rinciin-phone-glass" aria-hidden="true"></div>
                        <span class="rinciin-phone-shadow" aria-hidden="true"></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- QUIET SUPPORTED PLATFORMS BAR (tanpa marquee pill warna-warni) --}}
    <div class="bg-white border-b border-[#E5E3DE]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-5">
            <span class="text-xs font-medium text-[#78716C] shrink-0">Satu rumus untuk semua channel jualan:</span>
            <div class="flex flex-wrap items-center justify-center sm:justify-end gap-x-8 gap-y-3 text-sm font-medium text-[#44403C]">
                <span class="inline-flex items-center gap-2">
                    <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-4.5 h-4.5 object-contain">
                    <span>ShopeeFood</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-4 w-auto object-contain">
                    <span class="sr-only">GrabFood</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-4.5 h-4.5 object-contain">
                    <span>GoFood</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-4 w-auto object-contain">
                    <span>Maxim Food</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <img src="/images/platforms/warung_icon.svg" alt="Warung Offline" class="w-4.5 h-4.5 object-contain">
                    <span>Warung Offline</span>
                </span>
            </div>
        </div>
    </div>

    {{-- SECTION 01: REALISTIC TITANIUM IPHONE SHOWCASE --}}
    <section id="showcase-mobile" class="scroll-mt-20 bg-white py-16 lg:py-24 border-b border-[#E5E3DE]"
             x-data="phoneShowcaseController()"
             @mouseenter="paused = true"
             @mouseleave="paused = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div data-fm-reveal class="max-w-2xl space-y-3">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-[-0.03em] leading-[1.12] text-[#141518]">
                    Bukan sekadar kalkulator. Catat HPP, penjualan, refund, dan arus kas dalam satu genggaman.
                </h2>
                <p class="text-[15px] text-[#57534E]">Tampilan ringan dan mudah dibaca di layar HP kasir maupun owner warung.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                {{-- Left Clean Editorial Selector --}}
                <div data-fm-reveal class="lg:col-span-5 divide-y divide-[#E5E3DE] border-y border-[#E5E3DE]">
                    <button type="button"
                            @click="selectScreen(0, true)"
                            class="w-full text-left py-5 px-4 transition-colors cursor-pointer space-y-1.5"
                            :class="activeScreen === 0 ? 'bg-[#FAF9F7]' : 'hover:bg-[#FAF9F7]/60'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base" :class="activeScreen === 0 ? 'text-[#141518]' : 'text-[#57534E]'">Penjualan &amp; Refund Terpisah</span>
                            <span class="text-xs font-mono" :class="activeScreen === 0 ? 'text-[#EA580C]' : 'text-[#A8A29E]'">01</span>
                        </div>
                        <p class="text-sm text-[#57534E] leading-relaxed">Catat order per platform lengkap dengan Order ID, lalu pisahkan transaksi refund agar omzet tidak rancu.</p>
                        <div class="h-0.5 w-full bg-[#E5E3DE] overflow-hidden mt-2" x-show="activeScreen === 0">
                            <div class="h-full bg-[#EA580C] transition-all duration-150" :style="`width: ${progress}%`"></div>
                        </div>
                    </button>

                    <button type="button"
                            @click="selectScreen(1, true)"
                            class="w-full text-left py-5 px-4 transition-colors cursor-pointer space-y-1.5"
                            :class="activeScreen === 1 ? 'bg-[#FAF9F7]' : 'hover:bg-[#FAF9F7]/60'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base" :class="activeScreen === 1 ? 'text-[#141518]' : 'text-[#57534E]'">Rincian HPP &amp; Alarm Boncos</span>
                            <span class="text-xs font-mono" :class="activeScreen === 1 ? 'text-[#EA580C]' : 'text-[#A8A29E]'">02</span>
                        </div>
                        <p class="text-sm text-[#57534E] leading-relaxed">Pecah biaya bumbu, daging, dan kemasan sampai gram dan ml. Langsung kelihatan menu mana yang boncos.</p>
                        <div class="h-0.5 w-full bg-[#E5E3DE] overflow-hidden mt-2" x-show="activeScreen === 1">
                            <div class="h-full bg-[#EA580C] transition-all duration-150" :style="`width: ${progress}%`"></div>
                        </div>
                    </button>

                    <button type="button"
                            @click="selectScreen(2, true)"
                            class="w-full text-left py-5 px-4 transition-colors cursor-pointer space-y-1.5"
                            :class="activeScreen === 2 ? 'bg-[#FAF9F7]' : 'hover:bg-[#FAF9F7]/60'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base" :class="activeScreen === 2 ? 'text-[#141518]' : 'text-[#57534E]'">Arus Kas &amp; Rekap Rentang</span>
                            <span class="text-xs font-mono" :class="activeScreen === 2 ? 'text-[#EA580C]' : 'text-[#A8A29E]'">03</span>
                        </div>
                        <p class="text-sm text-[#57534E] leading-relaxed">Catat pengeluaran gas, bahan, dan operasional per satuan, lalu unduh rekap PDF hitam putih atau CSV.</p>
                        <div class="h-0.5 w-full bg-[#E5E3DE] overflow-hidden mt-2" x-show="activeScreen === 2">
                            <div class="h-full bg-[#EA580C] transition-all duration-150" :style="`width: ${progress}%`"></div>
                        </div>
                    </button>
                </div>

                {{-- Right: Realistic Flustra-Grade Titanium iPhone Running Authentic Rinciin App UI --}}
                <div class="lg:col-span-7 flex justify-center">
                    <div class="rinciin-real-phone w-[292px] sm:w-[318px] shrink-0">
                        <span class="rinciin-phone-bt a" aria-hidden="true"></span>
                        <span class="rinciin-phone-bt v1" aria-hidden="true"></span>
                        <span class="rinciin-phone-bt v2" aria-hidden="true"></span>
                        <span class="rinciin-phone-bt p" aria-hidden="true"></span>

                        <div class="rinciin-phone-scr">
                            <div class="rinciin-phone-statusbar">
                                <span class="font-mono text-[10.5px]">9:41</span>
                                <div class="flex items-center gap-1" aria-hidden="true">
                                    <svg class="w-3.5 h-2.5 fill-[#141518]" viewBox="0 0 18 12"><rect x="0" y="8" width="3" height="4" rx="0.8"/><rect x="4.5" y="5.5" width="3" height="6.5" rx="0.8"/><rect x="9" y="3" width="3" height="9" rx="0.8"/><rect x="13.5" y="0" width="3" height="12" rx="0.8"/></svg>
                                    <svg class="w-5 h-2.5" viewBox="0 0 25 12" fill="none"><rect x="0.75" y="0.75" width="20.5" height="10.5" rx="2.5" stroke="#141518" stroke-opacity="0.45" stroke-width="1.2"/><rect x="2.5" y="2.5" width="14.5" height="7" rx="1.2" fill="#141518"/><path d="M23 4v4a1.5 1.5 0 000-4z" fill="#141518" fill-opacity="0.45"/></svg>
                                </div>
                            </div>

                            {{-- Real Rinciin Floating Orange Header Pill --}}
                            <div class="px-3 pb-2.5">
                                <div class="h-10 px-2.5 rounded-full bg-[#EA580C] text-white flex items-center justify-between gap-2 shadow-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-white p-0.5 flex items-center justify-center shrink-0">
                                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                                        </span>
                                        <span class="text-[11px] font-semibold truncate"
                                              x-text="activeScreen === 0 ? 'Penjualan Harian' : (activeScreen === 1 ? 'Rincian HPP' : 'Arus Kas')"></span>
                                    </div>
                                    <span class="w-6 h-6 rounded-full bg-white text-[#EA580C] text-[9.5px] font-bold flex items-center justify-center shrink-0">WK</span>
                                </div>
                            </div>

                            <div class="flex-1 overflow-y-auto no-scrollbar px-3 pb-3 space-y-2.5">
                                {{-- Screen 0: Penjualan --}}
                                <div x-show="activeScreen === 0" x-ref="screen0" data-fm-iphone-active class="space-y-2.5">
                                    <div data-fm-phone-item class="rinciin-orange-card rounded-2xl p-3.5 text-white space-y-2">
                                        <div class="flex justify-between text-[10px]">
                                            <span class="opacity-85">ESTIMASI TERJUAL</span>
                                            <span class="font-mono font-semibold" data-fm-count="40" data-fm-suffix=" Porsi">40 Porsi</span>
                                        </div>
                                        <div class="flex justify-between text-[10px]">
                                            <span class="opacity-85">ESTIMASI OMZET</span>
                                            <span class="font-mono font-semibold" data-fm-count="680000" data-fm-prefix="Rp ">Rp 680.000</span>
                                        </div>
                                        <div class="flex justify-between text-[10px] pt-1.5 border-t border-white/20">
                                            <span class="opacity-90">PENDAPATAN BERSIH</span>
                                            <span class="font-mono font-bold" data-fm-count="137500" data-fm-prefix="+Rp ">+Rp 137.500</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-xl bg-white border border-[#E5E3DE] p-2.5 space-y-1.5 text-[11px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="font-mono font-semibold text-[#141518]">#152</span>
                                                <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-3.5 h-3.5 object-contain shrink-0">
                                                <span class="text-[9.5px] text-[#15803D]">Terjual</span>
                                            </div>
                                            <span class="text-[9.5px] font-mono text-[#78716C]">20:43</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="font-medium text-[#141518] truncate">Es Kopi Susu Gula Aren</div>
                                                <div class="text-[10px] text-[#78716C]">5 porsi · HPP Rp 7.500</div>
                                            </div>
                                            <span class="font-mono font-semibold text-[#141518] shrink-0">+Rp 90.000</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-xl bg-white border border-[#E5E3DE] p-2.5 space-y-1.5 text-[11px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="font-mono font-semibold text-[#141518]">#151</span>
                                                <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-2.5 object-contain shrink-0">
                                                <span class="text-[9.5px] text-[#15803D]">Terjual</span>
                                            </div>
                                            <span class="text-[9.5px] font-mono text-[#78716C]">19:15</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="font-medium text-[#141518] truncate">Bakmi Ayam Jamur</div>
                                                <div class="text-[10px] text-[#78716C]">4 porsi · HPP Rp 11.200</div>
                                            </div>
                                            <span class="font-mono font-semibold text-[#141518] shrink-0">+Rp 100.000</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-2.5 space-y-1 text-[11px]">
                                        <div class="flex items-center justify-between">
                                            <span class="font-mono font-semibold text-[#991B1B]">#150 · Refund</span>
                                            <span class="font-mono font-semibold text-[#DC2626]">-Rp 20.000</span>
                                        </div>
                                        <div class="text-[10px] text-[#991B1B]">Ayam Geprek · Budi Santoso</div>
                                    </div>
                                </div>

                                {{-- Screen 1: HPP --}}
                                <div x-show="activeScreen === 1" x-ref="screen1" x-cloak class="space-y-2.5 text-[11px]">
                                    <div data-fm-phone-item class="rounded-2xl bg-white border border-[#E5E3DE] p-3 space-y-2">
                                        <div class="flex items-center justify-between font-semibold text-[#141518]">
                                            <span>1. Bahan per Porsi</span>
                                            <span class="font-mono text-[#C2410C]" data-fm-count="12600" data-fm-prefix="Rp ">Rp 12.600</span>
                                        </div>
                                        <div class="flex justify-between text-[10.5px] text-[#57534E] py-1 border-b border-[#F5F4F0]">
                                            <span>Ayam fillet · 80 gr</span>
                                            <span class="font-mono">Rp 4.800</span>
                                        </div>
                                        <div class="flex justify-between text-[10.5px] text-[#57534E] py-1 border-b border-[#F5F4F0]">
                                            <span>Mie basah · 120 gr</span>
                                            <span class="font-mono">Rp 2.500</span>
                                        </div>
                                        <div class="flex justify-between text-[10.5px] text-[#57534E] py-1">
                                            <span>Minyak &amp; bumbu · 15 ml</span>
                                            <span class="font-mono">Rp 5.300</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-2xl bg-white border border-[#E5E3DE] p-3 space-y-1.5">
                                        <div class="flex items-center justify-between font-semibold text-[#141518]">
                                            <span>2. Kemasan &amp; Bungkus</span>
                                            <span class="font-mono text-[#C2410C]">Rp 1.400</span>
                                        </div>
                                        <div class="flex justify-between text-[10.5px] text-[#57534E]">
                                            <span>Box ivory M · 1 pcs</span>
                                            <span class="font-mono">Rp 1.400</span>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-3 space-y-2">
                                        <div class="flex items-center justify-between font-semibold text-[#991B1B]">
                                            <span>Total Modal HPP</span>
                                            <span class="font-mono text-[#DC2626]" data-fm-count="14000" data-fm-prefix="Rp ">Rp 14.000</span>
                                        </div>
                                        <div class="h-1.5 rounded-full bg-[#FECACA] overflow-hidden">
                                            <div data-fm-bar="82%" class="h-full rounded-full bg-[#DC2626]"></div>
                                        </div>
                                        <div class="text-[10px] text-[#991B1B]">Waspada jika harga offline terlalu mepet modal.</div>
                                    </div>
                                </div>

                                {{-- Screen 2: Arus Kas --}}
                                <div x-show="activeScreen === 2" x-ref="screen2" x-cloak class="space-y-2.5 text-[11px]">
                                    <div data-fm-phone-item class="rinciin-orange-card rounded-2xl p-3.5 text-white space-y-2">
                                        <div class="flex items-center justify-between text-[9.5px] opacity-85">
                                            <span>SALDO AKHIR PERIODE</span>
                                            <span class="font-mono">Awal Rp 250.000</span>
                                        </div>
                                        <div class="text-xl font-bold font-mono" data-fm-count="621000" data-fm-prefix="Rp ">Rp 621.000</div>
                                        <div class="grid grid-cols-2 gap-1.5 text-[9.5px] font-mono">
                                            <div class="rounded-lg bg-white text-[#15803D] px-2 py-1 text-center">+Rp 690.000</div>
                                            <div class="rounded-lg bg-white text-[#DC2626] px-2 py-1 text-center">-Rp 69.000</div>
                                        </div>
                                    </div>

                                    <div data-fm-phone-item class="rounded-xl bg-[#F0FDF4] border border-[#BBF7D0] p-2.5 flex items-center justify-between">
                                        <div>
                                            <div class="font-medium text-[#141518]">Katering Kantor</div>
                                            <div class="text-[10px] text-[#15803D]">1 Paket · QRIS</div>
                                        </div>
                                        <span class="font-mono font-semibold text-[#15803D]" data-fm-count="250000" data-fm-prefix="+Rp ">+Rp 250.000</span>
                                    </div>

                                    <div data-fm-phone-item class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-2.5 flex items-center justify-between">
                                        <div>
                                            <div class="font-medium text-[#141518]">Gas Elpiji 3kg</div>
                                            <div class="text-[10px] text-[#991B1B]">2 Tabung · Operasional</div>
                                        </div>
                                        <span class="font-mono font-semibold text-[#DC2626]">-Rp 44.000</span>
                                    </div>

                                    <div data-fm-phone-item class="rounded-xl bg-[#141518] text-white px-3 py-2 flex items-center justify-between text-[10.5px]">
                                        <span>Rekap PDF &amp; CSV</span>
                                        <span class="font-mono opacity-80">Siap Unduh</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Real Bottom Dock Inside Titanium Phone --}}
                            <div class="px-2.5 pt-1">
                                <div class="h-11 rounded-full bg-[#EA580C] text-white flex items-center justify-around px-1 text-[8.5px] font-medium shadow-sm">
                                    <button type="button" @click="selectScreen(1, true)" class="h-9 px-2.5 rounded-full flex items-center justify-center cursor-pointer" :class="activeScreen === 1 ? 'bg-white text-[#EA580C] font-bold' : ''">HPP</button>
                                    <button type="button" @click="selectScreen(0, true)" class="h-9 px-3 rounded-full flex items-center justify-center cursor-pointer" :class="activeScreen === 0 ? 'bg-white text-[#EA580C] font-bold' : ''">Penjualan</button>
                                    <button type="button" @click="selectScreen(2, true)" class="h-9 px-2.5 rounded-full flex items-center justify-center cursor-pointer" :class="activeScreen === 2 ? 'bg-white text-[#EA580C] font-bold' : ''">Arus Kas</button>
                                </div>
                            </div>
                            <div class="rinciin-phone-homebar" aria-hidden="true"></div>
                        </div>

                        <div class="rinciin-phone-glass" aria-hidden="true"></div>
                        <span class="rinciin-phone-shadow" aria-hidden="true"></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FEATURE BENTO: Clean Architectural White Cards (no glow gradients, no rainbow pills) --}}
    <section id="fitur-bento" class="scroll-mt-20 bg-white py-16 lg:py-24 border-b border-[#E5E3DE]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div data-fm-reveal class="max-w-2xl space-y-2.5">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-[-0.03em] text-[#141518]">
                    Dirancang agar harga menu aman dan uang dapur rapi.
                </h2>
                <p class="text-[15px] text-[#57534E]">Setiap angka penjualan, potongan promo, dan pengeluaran bahan baku langsung terhubung.</p>
            </div>

            <div data-fm-stagger-group class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                {{-- Bento 1 (7 cols): Margin Comparison --}}
                <div data-fm-stagger-item
                     x-data="{
                         compareMode: 'rinciin',
                         userLocked: false,
                         init() {
                             setInterval(() => {
                                 if (this.userLocked) return;
                                 this.compareMode = this.compareMode === 'rinciin' ? 'manual' : 'rinciin';
                                 window.rinciinSpringThumb?.(this.$refs.compareThumb, this.compareMode === 'manual' ? 0 : 108);
                             }, 3400);
                         },
                         pickMode(next) {
                             this.userLocked = true;
                             this.compareMode = next;
                             window.rinciinSpringThumb?.(this.$refs.compareThumb, next === 'manual' ? 0 : 108);
                         }
                     }"
                     class="lg:col-span-7 rounded-2xl bg-[#FAF9F7] border border-[#E5E3DE] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1">
                            <h3 class="text-xl font-bold tracking-[-0.02em] text-[#141518]">Jangan tebak harga mark up aplikasi</h3>
                            <p class="text-sm text-[#57534E]">Bandingkan untung bersih dari tebakan biasa dengan rumus potongan channel.</p>
                        </div>
                        <div class="relative inline-grid grid-cols-2 p-1 rounded-full bg-white border border-[#E5E3DE] w-[224px] shrink-0">
                            <span x-ref="compareThumb"
                                  style="transform: translateX(108px);"
                                  class="absolute top-1 left-1 bottom-1 w-[106px] rounded-full pointer-events-none transition-colors duration-300"
                                  :class="compareMode === 'rinciin' ? 'bg-[#141518]' : 'bg-[#FEE2E2]'"></span>
                            <button type="button"
                                    @click="pickMode('manual')"
                                    :class="compareMode === 'manual' ? 'text-[#B91C1C]' : 'text-[#57534E]'"
                                    class="relative z-10 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer text-center">
                                Cara Lama
                            </button>
                            <button type="button"
                                    @click="pickMode('rinciin')"
                                    :class="compareMode === 'rinciin' ? 'text-white' : 'text-[#57534E]'"
                                    class="relative z-10 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer text-center">
                                Rumus Rinciin
                            </button>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white border border-[#E5E3DE] p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            <div>
                                <div class="text-xs text-[#78716C]">Harga Aplikasi</div>
                                <div class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-[#141518] mt-1"
                                     x-text="compareMode === 'rinciin' ? 'Rp 37.500' : 'Rp 22.000'"></div>
                            </div>
                            <div>
                                <div class="text-xs text-[#78716C]">Potongan Channel</div>
                                <div class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-[#EA580C] mt-1"
                                     x-text="compareMode === 'rinciin' ? '-Rp 17.375' : '-Rp 6.800'"></div>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <div class="text-xs text-[#78716C]">Untung Diterima</div>
                                <div class="text-xl sm:text-2xl font-bold font-mono tabular-nums mt-1 transition-colors duration-300"
                                     :class="compareMode === 'rinciin' ? 'text-[#15803D]' : 'text-[#DC2626]'"
                                     x-text="compareMode === 'rinciin' ? '+Rp 6.125' : '-Rp 2.400'"></div>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <div class="h-3 rounded-full bg-[#F5F4F0] overflow-hidden flex">
                                <div class="h-full bg-[#141518] transition-all duration-700"
                                     :style="`width: ${compareMode === 'rinciin' ? 39 : 64}%`"></div>
                                <div class="h-full bg-[#EA580C] transition-all duration-700"
                                     :style="`width: ${compareMode === 'rinciin' ? 43 : 36}%`"></div>
                                <div class="h-full bg-[#16A34A] transition-all duration-700"
                                     :style="`width: ${compareMode === 'rinciin' ? 18 : 0}%`"></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-5 text-[11px] text-[#57534E]">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#141518]"></span>Modal HPP</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>Komisi &amp; Promo</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#16A34A]"></span>Estimasi Untung</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bento 2 (5 cols): HPP Ingredient Breakdown --}}
                <div data-fm-stagger-item
                     class="lg:col-span-5 rounded-2xl bg-[#FAF9F7] border border-[#E5E3DE] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <h3 class="text-xl font-bold tracking-[-0.02em] text-[#141518]">Pecah bahan sampai gram &amp; ml</h3>
                            <p class="text-sm text-[#57534E]">Dari belanja kiloan jadi modal akurat per porsi.</p>
                        </div>
                        <span class="text-sm font-bold font-mono text-[#EA580C] shrink-0">Rp 6.800</span>
                    </div>

                    <div class="rounded-2xl bg-white border border-[#E5E3DE] divide-y divide-[#F0EFEA] text-xs">
                        <div class="px-4 py-3.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-[#141518]">Minyak Ayam Bawang</div>
                                <div class="text-[#78716C] font-mono text-[11px]">15 ml / porsi</div>
                            </div>
                            <span class="font-mono font-semibold text-[#141518]">Rp 600</span>
                        </div>
                        <div class="px-4 py-3.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-[#141518]">Ayam Fillet Dada</div>
                                <div class="text-[#78716C] font-mono text-[11px]">120 gr / porsi</div>
                            </div>
                            <span class="font-mono font-semibold text-[#141518]">Rp 4.800</span>
                        </div>
                        <div class="px-4 py-3.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-[#141518]">Box Ivory &amp; Sendok</div>
                                <div class="text-[#78716C] font-mono text-[11px]">1 pcs kemasan</div>
                            </div>
                            <span class="font-mono font-semibold text-[#141518]">Rp 1.400</span>
                        </div>
                    </div>
                </div>

                {{-- Bento 3 (5 cols): Interactive Calendar --}}
                <div data-fm-stagger-item
                     x-data="{
                         activeDay: 4,
                         omzetMap: { 2: '+Rp 410.000', 3: '+Rp 525.000', 4: '+Rp 680.000' }
                     }"
                     class="lg:col-span-5 rounded-2xl bg-[#FAF9F7] border border-[#E5E3DE] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-1">
                            <h3 class="text-xl font-bold tracking-[-0.02em] text-[#141518]">Kalender omzet harian</h3>
                            <p class="text-sm text-[#57534E]">Cek transaksi dan order refund per tanggal tanpa tertukar.</p>
                        </div>
                        <span class="text-sm font-bold font-mono text-[#15803D] shrink-0" x-text="omzetMap[activeDay]"></span>
                    </div>

                    <div class="rounded-2xl bg-white border border-[#E5E3DE] p-4 space-y-3">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#141518]">
                            <span>Desember 2026</span>
                            <span class="font-mono text-[#EA580C]">19 Porsi</span>
                        </div>
                        <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-mono">
                            <span class="py-2 rounded-lg bg-[#FAF9F7] text-[#78716C]">1</span>
                            <button type="button" @click="activeDay = 2" class="py-2 rounded-lg border transition cursor-pointer" :class="activeDay === 2 ? 'bg-[#141518] border-[#141518] text-white font-semibold' : 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]'">2</button>
                            <button type="button" @click="activeDay = 3" class="py-2 rounded-lg border transition cursor-pointer" :class="activeDay === 3 ? 'bg-[#141518] border-[#141518] text-white font-semibold' : 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]'">3</button>
                            <button type="button" @click="activeDay = 4" class="py-2 rounded-lg border transition cursor-pointer" :class="activeDay === 4 ? 'bg-[#141518] border-[#141518] text-white font-semibold' : 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]'">4</button>
                            <span class="py-2 rounded-lg bg-[#FAF9F7] text-[#A8A29E]">5</span>
                            <span class="py-2 rounded-lg bg-[#FAF9F7] text-[#A8A29E]">6</span>
                            <span class="py-2 rounded-lg bg-[#FAF9F7] text-[#A8A29E]">7</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-[#78716C]">
                            <span>Tap tanggal untuk detail</span>
                            <span class="text-[#DC2626]">1 Order Direfund</span>
                        </div>
                    </div>
                </div>

                {{-- Bento 4 (7 cols): Monochrome PDF & CSV Statement --}}
                <div data-fm-stagger-item
                     class="lg:col-span-7 rounded-2xl bg-[#FAF9F7] border border-[#E5E3DE] p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <h3 class="text-xl font-bold tracking-[-0.02em] text-[#141518]">Rekap Arus Kas Monokrom PDF &amp; CSV</h3>
                            <p class="text-sm text-[#57534E]">Pilih rentang tanggal lalu cetak laporan hitam putih bersih siap arsip pembukuan.</p>
                        </div>
                        <span class="px-3.5 py-1.5 rounded-lg bg-[#141518] text-white text-xs font-semibold shrink-0">Rekap</span>
                    </div>

                    <div class="rounded-2xl border border-[#141518] bg-white p-5 space-y-4">
                        <div class="flex items-center justify-between border-b border-[#141518] pb-3">
                            <div class="flex items-center gap-2.5">
                                <img src="/images/rinciin/rinciin-icon-192.png" alt="Logo Rinciin" class="w-5.5 h-5.5 object-contain">
                                <span class="text-xs font-bold tracking-wide text-[#141518]">LAPORAN REKAP ARUS KAS</span>
                            </div>
                            <span class="text-[11px] font-mono text-[#57534E]">Rentang 7 Hari</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5 text-xs font-mono">
                            <div class="p-3 border border-[#D6D3CD] rounded-xl">
                                <div class="text-[10px] font-sans text-[#78716C] uppercase">Pemasukan</div>
                                <div class="font-bold text-[#15803D] text-sm mt-0.5">+Rp 690.000</div>
                            </div>
                            <div class="p-3 border border-[#D6D3CD] rounded-xl">
                                <div class="text-[10px] font-sans text-[#78716C] uppercase">Pengeluaran</div>
                                <div class="font-bold text-[#B91C1C] text-sm mt-0.5">-Rp 69.000</div>
                            </div>
                            <div class="p-3 bg-[#141518] text-white rounded-xl">
                                <div class="text-[10px] font-sans text-[#D6D3CD] uppercase">Saldo Akhir</div>
                                <div class="font-bold text-sm mt-0.5">Rp 621.000</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 02: Full-Width Desktop App Workspace Showcase (gaya Pesanvo, tanpa frame laptop) --}}
    <section id="showcase-laptop" class="scroll-mt-20 bg-white py-16 lg:py-24 border-b border-[#E5E3DE]"
             x-data="laptopShowcaseController()"
             @mouseenter="paused = true"
             @mouseleave="paused = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div data-fm-reveal class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl space-y-2.5">
                    <h2 class="text-2xl sm:text-4xl font-bold tracking-[-0.03em] text-[#141518]">
                        Kelola dapur dan kas lebih lega di layar laptop.
                    </h2>
                    <p class="text-[15px] text-[#57534E] leading-relaxed">
                        Satu akun WhatsApp untuk HP kasir maupun web desktop. Pantau HPP bahan, order direfund, dan buku kas warung dalam tampilan penuh.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                       @if (! auth()->check())
                           onclick="if (window.focusRinciinHeroLogin) { window.focusRinciinHeroLogin(); return false; }"
                       @endif
                       class="inline-flex items-center justify-center h-11 px-6 rounded-full bg-[#141518] hover:bg-[#EA580C] text-white text-sm font-semibold transition-colors">
                        {{ auth()->check() ? 'Buka Aplikasi' : 'Mulai Gratis' }}
                    </a>
                </div>
            </div>

            {{-- Full-Width Real Rinciin Desktop App Shell (NO laptop bezel, NO macOS dots, NO silver base) --}}
            <div data-fm-laptop-frame
                 class="rounded-2xl border border-[#E5E3DE] bg-[#EA580C] shadow-[0_24px_64px_-32px_rgba(20,21,24,0.22)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
                {{-- Desktop App Left Orange Sidebar --}}
                <div class="lg:col-span-3 xl:col-span-2 p-4 sm:p-5 flex flex-col justify-between gap-6 text-white">
                    <div class="space-y-5">
                        <div class="flex items-center gap-2.5 px-1">
                            <span class="w-8 h-8 rounded-lg bg-white p-1 flex items-center justify-center shrink-0">
                                <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                            </span>
                            <span class="font-bold text-base tracking-tight">Rinciin</span>
                        </div>

                        <nav class="flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar text-[13px]" aria-label="Menu Pratinjau Desktop">
                            <button type="button" @click="selectLaptopTab(0, true)"
                                    :class="laptopTab === 0 ? 'bg-white text-[#EA580C] shadow-xs font-semibold' : 'text-white/90 hover:bg-white/15'"
                                    class="shrink-0 whitespace-nowrap text-left px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                                Hitung Cepat
                            </button>
                            <button type="button" @click="selectLaptopTab(1, true)"
                                    :class="laptopTab === 1 ? 'bg-white text-[#EA580C] shadow-xs font-semibold' : 'text-white/90 hover:bg-white/15'"
                                    class="shrink-0 whitespace-nowrap text-left px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                                Tambah Menu
                            </button>
                            <button type="button" @click="selectLaptopTab(2, true)"
                                    :class="laptopTab === 2 ? 'bg-white text-[#EA580C] shadow-xs font-semibold' : 'text-white/90 hover:bg-white/15'"
                                    class="shrink-0 whitespace-nowrap text-left px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                                Penjualan &amp; Refund
                            </button>
                            <button type="button" @click="selectLaptopTab(3, true)"
                                    :class="laptopTab === 3 ? 'bg-white text-[#EA580C] shadow-xs font-semibold' : 'text-white/90 hover:bg-white/15'"
                                    class="shrink-0 whitespace-nowrap text-left px-3.5 py-2.5 rounded-xl transition cursor-pointer">
                                Arus Kas
                            </button>
                        </nav>
                    </div>

                    <div class="hidden lg:flex items-center gap-2.5 pt-4 border-t border-white/20 px-1">
                        <span class="w-8 h-8 rounded-full bg-white text-[#EA580C] text-xs font-bold flex items-center justify-center shrink-0">WK</span>
                        <div class="min-w-0 text-xs leading-tight">
                            <div class="font-semibold truncate">Warung Kopi</div>
                            <div class="text-white/80 font-mono text-[10px]">+62 812-••••-8890</div>
                        </div>
                    </div>
                </div>

                {{-- Desktop App Inset White Workspace Frame --}}
                <div class="lg:col-span-9 xl:col-span-10 lg:p-2.5">
                    <div class="bg-white lg:rounded-xl border-t lg:border border-white/30 min-h-[380px] flex flex-col overflow-hidden">
                        {{-- Workspace Topbar --}}
                        <div class="h-14 px-4 sm:px-6 border-b border-[#E5E3DE] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="font-semibold text-sm sm:text-[15px] text-[#141518] truncate"
                                      x-text="laptopTab === 0 ? 'Hitung Cepat Harga Jual' : (laptopTab === 1 ? 'Daftar Menu & Modal HPP' : (laptopTab === 2 ? 'Penjualan & Pendapatan Harian' : 'Arus Kas & Rekap Periode'))"></span>
                                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] font-medium text-[#C2410C]">Warung Kopi</span>
                            </div>
                            <span class="text-[11px] font-mono text-[#78716C] shrink-0">rinciin.com/app</span>
                        </div>

                        {{-- Workspace Body --}}
                        <div x-ref="laptopScreen" class="flex-1 p-4 sm:p-6 bg-[#FAFAFA]/60">
                            {{-- Tab 0: Hitung Cepat 2-Column Desktop Layout --}}
                            <div x-show="laptopTab === 0" x-ref="lap0" class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                                <div data-fm-phone-item class="md:col-span-7 bg-white rounded-2xl border border-[#E5E3DE] p-4 sm:p-5 space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                        <div class="p-3 rounded-xl bg-[#FAF9F7] border border-[#E5E3DE]">
                                            <div class="text-[#78716C]">Menu Dipilih</div>
                                            <div class="font-semibold text-sm text-[#141518] mt-0.5">Ayam Geprek Sambal Matah</div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-[#FAF9F7] border border-[#E5E3DE]">
                                            <div class="text-[#78716C]">Harga Offline / Modal HPP</div>
                                            <div class="font-mono font-semibold text-sm text-[#141518] mt-0.5">Rp 20.000 · HPP Rp 14.000</div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                                        <div class="h-10 px-2.5 rounded-xl border-2 border-[#EA580C] bg-[#FFF7ED] text-[#C2410C] font-semibold flex items-center gap-1.5">
                                            <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-4 h-4 object-contain">
                                            <span class="truncate">ShopeeFood</span>
                                        </div>
                                        <div class="h-10 px-2.5 rounded-xl border border-[#E5E3DE] bg-white text-[#57534E] flex items-center justify-center">
                                            <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-3.5 object-contain">
                                        </div>
                                        <div class="h-10 px-2.5 rounded-xl border border-[#E5E3DE] bg-white text-[#57534E] flex items-center gap-1.5">
                                            <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-4 h-4 object-contain">
                                            <span class="truncate">GoFood</span>
                                        </div>
                                        <div class="h-10 px-2.5 rounded-xl border border-[#E5E3DE] bg-white text-[#57534E] flex items-center gap-1.5">
                                            <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-3.5 object-contain">
                                            <span class="truncate">Maxim</span>
                                        </div>
                                    </div>
                                    <div class="space-y-2 text-xs">
                                        <div class="p-3 rounded-xl bg-[#F5F4F0] border border-[#E5E3DE] flex items-center justify-between">
                                            <span>Potongan Platform ShopeeFood</span>
                                            <span class="px-2 py-0.5 rounded bg-[#EA580C] text-white text-[10px] font-semibold">Wajib</span>
                                        </div>
                                        <div class="p-3 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-between">
                                            <span class="text-[#141518] font-medium">Paket Subsidi Eksklusif Premium+</span>
                                            <span class="text-[#C2410C] font-semibold text-[10px]">Aktif</span>
                                        </div>
                                    </div>
                                </div>

                                <div data-fm-phone-item class="md:col-span-5 space-y-3">
                                    <div class="rinciin-orange-card rounded-2xl p-5 text-white space-y-3">
                                        <div class="text-[10.5px] uppercase tracking-wider opacity-85">Estimasi Harga Jual ShopeeFood</div>
                                        <div class="text-3xl font-bold font-mono" data-fm-count="37500" data-fm-prefix="Rp ">Rp 37.500</div>
                                        <div class="pt-3 border-t border-white/25 space-y-1.5 text-xs">
                                            <div class="flex justify-between"><span class="opacity-85">Uang Diterima</span><span class="font-mono font-semibold">Rp 20.125</span></div>
                                            <div class="flex justify-between"><span class="opacity-85">Modal HPP</span><span class="font-mono">Rp 14.000</span></div>
                                            <div class="flex justify-between font-bold"><span>Estimasi Untung</span><span class="font-mono" data-fm-count="6125" data-fm-prefix="+Rp ">+Rp 6.125</span></div>
                                        </div>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-white border border-[#E5E3DE] text-xs flex items-center justify-between">
                                        <span class="text-[#57534E]">Status Margin Menu</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#F0FDF4] text-[#15803D] font-semibold">Aman</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Tab 1: Daftar Menu & HPP --}}
                            <div x-show="laptopTab === 1" x-ref="lap1" x-cloak class="space-y-4 text-xs sm:text-sm">
                                <div data-fm-phone-item class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-3 py-1 rounded-full bg-[#EA580C] text-white text-xs font-medium">Semua</span>
                                        <span class="px-3 py-1 rounded-full bg-white border border-[#E5E3DE] text-[#57534E] text-xs">Makanan Berat</span>
                                        <span class="px-3 py-1 rounded-full bg-white border border-[#E5E3DE] text-[#57534E] text-xs">Minuman</span>
                                    </div>
                                    <span class="font-mono text-xs text-[#78716C]">4 menu tersimpan</span>
                                </div>
                                <div data-fm-phone-item class="bg-white rounded-2xl border border-[#E5E3DE] divide-y divide-[#F0EFEA] overflow-hidden">
                                    <div class="p-4 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-semibold text-[#141518]">Bakmi Ayam Jamur Komplit</div>
                                            <div class="text-xs text-[#78716C] font-mono mt-0.5">Offline Rp 25.000 · HPP Rp 11.200</div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="font-mono font-semibold text-[#15803D]">+Rp 13.800</span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#F0FDF4] text-[#15803D] text-xs">Aman</span>
                                        </div>
                                    </div>
                                    <div class="p-4 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-semibold text-[#141518]">Es Kopi Susu Gula Aren</div>
                                            <div class="text-xs text-[#78716C] font-mono mt-0.5">Offline Rp 18.000 · HPP Rp 7.500</div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="font-mono font-semibold text-[#15803D]">+Rp 10.500</span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#F0FDF4] text-[#15803D] text-xs">Aman</span>
                                        </div>
                                    </div>
                                    <div class="p-4 bg-[#FEF2F2]/60 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-semibold text-[#991B1B]">Nasi Goreng Spesial</div>
                                            <div class="text-xs text-[#DC2626] font-mono mt-0.5">Offline Rp 18.000 · HPP Rp 19.500</div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="font-mono font-semibold text-[#DC2626]">-Rp 1.500</span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#DC2626] text-white text-xs">Boncos</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Tab 2: Penjualan & Refund --}}
                            <div x-show="laptopTab === 2" x-ref="lap2" x-cloak class="space-y-4 text-xs sm:text-sm">
                                <div data-fm-phone-item class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <div class="text-[10.5px] uppercase opacity-80">Terjual Hari Ini</div>
                                        <div class="text-xl font-bold font-mono mt-0.5" data-fm-count="40" data-fm-suffix=" Porsi">40 Porsi</div>
                                    </div>
                                    <div>
                                        <div class="text-[10.5px] uppercase opacity-80">Omzet Masuk</div>
                                        <div class="text-xl font-bold font-mono mt-0.5" data-fm-count="680000" data-fm-prefix="Rp ">Rp 680.000</div>
                                    </div>
                                    <div class="sm:text-right">
                                        <div class="text-[10.5px] uppercase opacity-80">Pendapatan Bersih Harian</div>
                                        <div class="text-xl font-bold font-mono mt-0.5" data-fm-count="137500" data-fm-prefix="+Rp ">+Rp 137.500</div>
                                    </div>
                                </div>
                                <div data-fm-phone-item class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div class="p-4 rounded-2xl bg-white border border-[#E5E3DE] space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-mono font-semibold text-[#141518]">#152 · ShopeeFood</span>
                                            <span class="font-mono text-[#15803D] font-semibold">+Rp 90.000</span>
                                        </div>
                                        <div class="text-xs text-[#57534E]">Es Kopi Susu Gula Aren · 5 porsi</div>
                                    </div>
                                    <div class="p-4 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-mono font-semibold text-[#991B1B]">#150 · Refund</span>
                                            <span class="font-mono text-[#DC2626] font-semibold">-Rp 20.000</span>
                                        </div>
                                        <div class="text-xs text-[#991B1B]">Ayam Geprek · Budi Santoso</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Tab 3: Arus Kas --}}
                            <div x-show="laptopTab === 3" x-ref="lap3" x-cloak class="space-y-4 text-xs sm:text-sm">
                                <div data-fm-phone-item class="grid grid-cols-1 sm:grid-cols-3 gap-3 font-mono">
                                    <div class="p-4 rounded-2xl bg-white border border-[#E5E3DE]">
                                        <div class="text-[11px] font-sans text-[#78716C]">Uang Masuk (7 Hari)</div>
                                        <div class="text-lg font-bold text-[#15803D] mt-1">+Rp 690.000</div>
                                    </div>
                                    <div class="p-4 rounded-2xl bg-white border border-[#E5E3DE]">
                                        <div class="text-[11px] font-sans text-[#78716C]">Uang Keluar (7 Hari)</div>
                                        <div class="text-lg font-bold text-[#DC2626] mt-1">-Rp 69.000</div>
                                    </div>
                                    <div class="p-4 rounded-2xl bg-[#141518] text-white">
                                        <div class="text-[11px] font-sans text-[#D6D3CD]">Saldo Kas Akhir</div>
                                        <div class="text-lg font-bold mt-1" data-fm-count="621000" data-fm-prefix="Rp ">Rp 621.000</div>
                                    </div>
                                </div>
                                <div data-fm-phone-item class="bg-white rounded-2xl border border-[#E5E3DE] divide-y divide-[#F0EFEA] text-xs">
                                    <div class="p-3.5 flex items-center justify-between">
                                        <div>
                                            <div class="font-semibold text-[#141518]">Katering Kantor (QRIS)</div>
                                            <div class="text-[#78716C]">1 Paket · Pemasukan</div>
                                        </div>
                                        <span class="font-mono font-semibold text-[#15803D]">+Rp 250.000</span>
                                    </div>
                                    <div class="p-3.5 flex items-center justify-between">
                                        <div>
                                            <div class="font-semibold text-[#141518]">Gas Elpiji 3kg</div>
                                            <div class="text-[#78716C]">2 Tabung · Operasional</div>
                                        </div>
                                        <span class="font-mono font-semibold text-[#DC2626]">-Rp 44.000</span>
                                    </div>
                                    <div class="p-3.5 flex items-center justify-between">
                                        <div>
                                            <div class="font-semibold text-[#141518]">Ayam Fillet Dada</div>
                                            <div class="text-[#78716C]">5 Kg · Belanja Bahan</div>
                                        </div>
                                        <span class="font-mono font-semibold text-[#DC2626]">-Rp 150.000</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Callouts Clean ala Pesanvo --}}
            <div class="flex flex-wrap items-center justify-center gap-2.5 text-xs font-medium text-[#57534E]">
                <span class="px-3.5 py-1.5 rounded-full bg-[#FAF9F7] border border-[#E5E3DE]">Satu akun untuk HP kasir &amp; web desktop</span>
                <span class="px-3.5 py-1.5 rounded-full bg-[#FAF9F7] border border-[#E5E3DE]">Multi-toko rapi dalam satu layar</span>
                <span class="px-3.5 py-1.5 rounded-full bg-[#FAF9F7] border border-[#E5E3DE]">Rekap PDF monokrom &amp; CSV siap cetak</span>
            </div>
        </div>
    </section>

    {{-- SECTION 03: Pre-Footer CTA & Join Komunitas --}}
    <section class="bg-white py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <div data-fm-reveal
                 class="rounded-2xl bg-[#FAF9F7] border border-[#E5E3DE] p-6 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="text-xs font-mono uppercase tracking-wider text-[#EA580C]">Mulai Operasional Lebih Terukur</div>
                    <h3 class="text-2xl sm:text-3xl font-bold tracking-[-0.025em] text-[#141518]">Siap rapikan harga jual dan arus kas usaha F&amp;B?</h3>
                    <p class="text-sm text-[#57534E]">Langsung masuk cukup pakai nomor WhatsApp Anda. Nama toko opsional dan bisa diubah kapan saja di Pengaturan.</p>
                </div>
                <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                   @if (! auth()->check())
                       onclick="if (window.focusRinciinHeroLogin) { window.focusRinciinHeroLogin(); return false; }"
                   @endif
                   class="shrink-0 h-11 px-7 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white font-semibold text-sm inline-flex items-center justify-center transition-colors">
                    {{ auth()->check() ? 'Buka Aplikasi' : 'Mulai Gratis' }}
                </a>
            </div>

            {{-- Box Join Komunitas Rinciin (di bawah Hero agar Hero fokus ke konversi daftar) --}}
            <div data-fm-reveal class="rounded-2xl bg-white border border-[#E5E3DE] p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <span class="text-sm font-bold text-[#141518]">Join Komunitas Rinciin</span>
                        <button type="button"
                                @click="$dispatch('rinciin-open-community', { channel: '' })"
                                class="text-xs font-medium text-[#EA580C] hover:underline cursor-pointer">
                            Pop-up
                        </button>
                    </div>
                    <p class="text-xs text-[#57534E]">Diskusi hitungan harga delivery, tips HPP, dan update promo platform bareng sesama seller kuliner.</p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                    <a href="{{ $communityWaUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-between gap-3 px-4 h-11 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-semibold transition-colors">
                        <span class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 shrink-0 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.26-1.38c1.45.79 3.08 1.21 4.78 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2m5.79 14.07c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.02-1.3-4.99-4.35-5.14-4.55-.15-.2-1.23-1.64-1.23-3.12 0-1.48.78-2.21 1.05-2.51.28-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.52.24.59.84 2.04.91 2.19.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.31.32-.13.63.18.3.78 1.29 1.68 2.09 1.15 1.03 2.13 1.35 2.43 1.5.3.15.48.13.65-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.28.1 1.74.82 2.04.97.3.15.5.23.57.35.08.13.08.73-.17 1.41"/></svg>
                            <span class="truncate">Grup WhatsApp Komunitas</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] shrink-0">Gabung</span>
                    </a>

                    @if ($communityFbUrl)
                        <a href="{{ $communityFbUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-between gap-3 px-4 h-11 rounded-xl bg-white hover:bg-[#FAF9F7] border border-[#E5E3DE] hover:border-[#141518] text-[#141518] text-xs font-semibold transition-colors">
                            <span class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 shrink-0 fill-current text-[#1D4ED8]" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                                <span class="truncate">Grup Facebook Komunitas</span>
                            </span>
                            <span class="text-[#EA580C] text-[10px] shrink-0">Gabung</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 5-Column Clean Light Footer --}}
    <footer class="bg-white border-t border-[#E5E3DE]">
        <div data-fm-stagger-group class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-8 text-sm">
            <div data-fm-stagger-item class="lg:col-span-1 space-y-3">
                <div class="flex items-center gap-2">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-7 h-7 object-contain">
                    <span class="font-bold text-base text-[#141518]">Rinciin</span>
                </div>
                <p class="text-xs text-[#57534E] leading-relaxed">Platform kalkulator harga jual delivery, kontrol HPP per bahan &amp; kemasan, pencatatan refund, serta arus kas harian untuk pelaku usaha kuliner di Indonesia.</p>
                <div class="flex items-center gap-2.5 pt-1">
                    <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-5 h-5 object-contain">
                    <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-3.5 object-contain">
                    <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-5 h-5 object-contain">
                    <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-4 object-contain">
                    <img src="/images/platforms/warung_icon.svg" alt="Warung Offline" class="w-5 h-5 object-contain">
                </div>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#141518] mb-3">Modul Produk</h4>
                <ul class="space-y-2 text-[#57534E] text-xs">
                    <li><a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="hover:text-[#EA580C]">Hitung Cepat 4 Platform</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Produk &amp; Rincian HPP</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Deteksi Alarm Boncos</a></li>
                    <li><a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="hover:text-[#EA580C]">Penjualan &amp; Refund</a></li>
                    <li><a href="{{ route('docs.show', 'arus-kas-per-satuan') }}" class="hover:text-[#EA580C]">Arus Kas per Satuan</a></li>
                </ul>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#141518] mb-3">Solusi Channel</h4>
                <ul class="space-y-2 text-[#57534E] text-xs">
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator ShopeeFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator GrabFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator GoFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator Maxim Food</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Harga Warung Offline</a></li>
                </ul>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#141518] mb-3">Alur &amp; Akses</h4>
                <ul class="space-y-2 text-[#57534E] text-xs">
                    <li><a href="{{ route('docs.show', 'demo-kalkulator-blur') }}" class="hover:text-[#EA580C]">Demo Kalkulator Blur</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Masuk Nomor WhatsApp</a></li>
                    <li><a href="{{ route('docs.show', 'masuk-via-whatsapp') }}" class="hover:text-[#EA580C]">Masuk Langsung Tanpa OTP</a></li>
                    <li><a href="{{ route('docs.show', 'multi-profil-dan-pengaturan') }}" class="hover:text-[#EA580C]">Multi-Profil Usaha</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Tampilan Web Desktop</a></li>
                </ul>
            </div>

            <div data-fm-stagger-item>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#141518] mb-3">Tata Kelola &amp; Dukungan</h4>
                <ul class="space-y-2 text-[#57534E] text-xs">
                    <li><a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Panduan &amp; Docs Lengkap</a></li>
                    <li><a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Pusat Bantuan</a></li>
                    <li>
                        <a href="{{ $supportWaUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#EA580C]">
                            Support WA ({{ $communityWaDisplay }})
                        </a>
                    </li>
                    <li>
                        <a href="{{ $communityWaUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#EA580C]">
                            Grup WA Komunitas
                        </a>
                    </li>
                    @if ($communityFbUrl)
                        <li>
                            <a href="{{ $communityFbUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#EA580C]">
                                Grup Facebook Komunitas
                            </a>
                        </li>
                    @endif
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat &amp; Ketentuan</a></li>
                    <li class="pt-1">
                        <a href="{{ route('system.status') }}" class="inline-flex items-center gap-1.5 text-[#15803D] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span> Sistem Operasional Normal
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-[#E5E3DE] py-5 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#78716C]">
            <div class="flex flex-wrap items-center gap-2.5">
                <span>&copy; {{ date('Y') }} Rinciin · rinciin.com · Supported by Pradipa Group</span>
                <img src="/images/rinciin/pradipa-group.png" alt="Pradipa Group" class="h-4 w-auto object-contain">
            </div>
            <div class="flex items-center gap-4">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('rinciin-open-community', { detail: { channel: '' } }))" class="hover:text-[#EA580C] cursor-pointer">Join Komunitas</button>
                <a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Privasi</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat Layanan</a>
                <a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi</a>
                <span class="font-mono text-[11px] text-[#57534E]">IDR (Rp)</span>
            </div>
        </div>
    </footer>

    {{-- Pop-up Join Komunitas (WhatsApp & Facebook) --}}
    <div x-data="communityPopup()"
         x-show="open"
         x-cloak
         @rinciin-open-community.window="openModal($event.detail?.channel || '')"
         @keydown.escape.window="dismiss()"
         role="dialog"
         aria-modal="true"
         aria-labelledby="community-popup-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#141518]/60 backdrop-blur-xs">
        <div @click.outside="dismiss()"
             class="w-full max-w-md rounded-2xl bg-white border border-[#E5E3DE] p-5 sm:p-6 shadow-2xl space-y-4 text-[#141518]">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-8 h-8 object-contain shrink-0">
                    <div>
                        <div class="text-[10px] font-mono uppercase tracking-wider text-[#EA580C]">Komunitas Rinciin</div>
                        <h3 id="community-popup-title" class="text-lg font-bold text-[#141518]">Join Komunitas Seller F&amp;B</h3>
                    </div>
                </div>
                <button type="button"
                        @click="dismiss()"
                        aria-label="Tutup pop-up komunitas"
                        class="w-8 h-8 rounded-full bg-[#FAF9F7] hover:bg-[#F0EFEA] border border-[#E5E3DE] flex items-center justify-center text-sm text-[#57534E] cursor-pointer shrink-0">
                    ✕
                </button>
            </div>

            <p class="text-xs sm:text-sm text-[#57534E] leading-relaxed">
                Gabung komunitas untuk diskusi hitungan harga delivery, tips modal HPP, dan update promo platform bareng seller kuliner lain.
            </p>

            <div x-show="channelNote" x-cloak class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3 text-xs text-[#C2410C]" x-text="channelNote"></div>

            <div class="space-y-2.5">
                <a href="{{ $communityWaUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white p-3.5 flex items-center justify-between gap-3 transition-colors">
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-lg bg-white/18 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.26-1.38c1.45.79 3.08 1.21 4.78 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2m5.79 14.07c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.02-1.3-4.99-4.35-5.14-4.55-.15-.2-1.23-1.64-1.23-3.12 0-1.48.78-2.21 1.05-2.51.28-.3.6-.38.8-.38h.58c.19 0 .44-.07.69.52.24.59.84 2.04.91 2.19.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.31.32-.13.63.18.3.78 1.29 1.68 2.09 1.15 1.03 2.13 1.35 2.43 1.5.3.15.48.13.65-.08.18-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.28.1 1.74.82 2.04.97.3.15.5.23.57.35.08.13.08.73-.17 1.41"/></svg>
                        </span>
                        <span class="min-w-0 text-left">
                            <span class="block text-sm font-semibold">Grup WhatsApp Komunitas</span>
                            <span class="block text-xs text-white/90">Diskusi langsung bareng seller Rinciin</span>
                        </span>
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-white text-[#15803D] text-xs font-semibold shrink-0">Gabung WA</span>
                </a>

                @if ($communityFbUrl)
                    <a href="{{ $communityFbUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full rounded-xl bg-[#FAF9F7] hover:bg-[#FFF7ED] border border-[#E5E3DE] hover:border-[#EA580C] p-3 flex items-center justify-between gap-3 transition-colors">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                            </span>
                            <span class="min-w-0 text-left">
                                <span class="block text-sm font-semibold text-[#141518]">Facebook Komunitas</span>
                                <span class="block text-xs text-[#78716C]">Buka grup Facebook resmi Rinciin</span>
                            </span>
                        </span>
                        <span class="text-xs font-semibold text-[#EA580C] shrink-0">Buka ›</span>
                    </a>
                @else
                    <button type="button"
                            @click="selectPending('Facebook')"
                            class="w-full rounded-xl bg-[#FAF9F7] border border-[#E5E3DE] p-3 flex items-center justify-between gap-3 text-left cursor-pointer">
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4z"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-[#141518]">Facebook Komunitas</span>
                                <span class="block text-xs text-[#78716C]">Grup diskusi Facebook Rinciin</span>
                            </span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#E5E3DE] text-[11px] text-[#78716C] shrink-0">Segera Hadir</span>
                    </button>
                @endif
            </div>

            <div class="pt-2 border-t border-[#F0EFEA] flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-[11px] text-[#78716C]">
                    <span>Supported by</span>
                    <img src="/images/rinciin/pradipa-group.png" alt="Pradipa Group" class="h-4 w-auto object-contain">
                </div>
                <button type="button" @click="dismiss()" class="text-xs font-medium text-[#78716C] hover:text-[#141518] cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

    <script>
    window.focusRinciinHeroLogin = function () {
        const card = document.getElementById('daftar-hero');
        if (card) {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        setTimeout(() => {
            const input = document.getElementById('hero_whatsapp_number');
            if (input) {
                input.focus({ preventScroll: true });
            }
        }, 280);
    };

    function communityPopup() {
        const storageKey = 'rinciin_community_popup_seen_v1';
        return {
            open: false,
            channelNote: '',
            init() {
                // Buka hanya saat user klik tombol "Join Komunitas" agar tidak menutupi form daftar Hero (konversi ads).
            },
            openModal(channel = '') {
                this.channelNote = '';
                if (channel === 'facebook') {
                    this.channelNote = 'Link resmi Facebook Rinciin segera hadir. Gabung duluan lewat WhatsApp Komunitas di {{ $communityWaDisplay }}.';
                }
                this.open = true;
            },
            selectPending(label) {
                this.channelNote = 'Link resmi ' + label + ' Rinciin segera hadir. Gabung duluan lewat WhatsApp Komunitas di {{ $communityWaDisplay }}.';
            },
            dismiss() {
                this.open = false;
                try {
                    localStorage.setItem(storageKey, '1');
                } catch (e) {}
            },
        };
    }

    function phoneShowcaseController() {
        return {
            activeScreen: 0,
            paused: false,
            progress: 0,
            init() {
                setInterval(() => {
                    if (this.paused) return;
                    this.progress += 4;
                    if (this.progress >= 100) {
                        this.progress = 0;
                        this.selectScreen((this.activeScreen + 1) % 3, false);
                    }
                }, 180);
            },
            selectScreen(idx, manual = false) {
                if (manual) {
                    this.paused = true;
                }
                this.progress = 0;
                this.activeScreen = idx;
                this.$nextTick(() => {
                    window.rinciinAnimatePhoneScreen?.(this.$refs[`screen${idx}`]);
                });
            },
        };
    }

    function laptopShowcaseController() {
        return {
            laptopTab: 0,
            paused: false,
            init() {
                setInterval(() => {
                    if (this.paused) return;
                    this.selectLaptopTab((this.laptopTab + 1) % 4, false);
                }, 4600);
            },
            selectLaptopTab(idx, manual = false) {
                if (manual) {
                    this.paused = true;
                }
                this.laptopTab = idx;
                this.$nextTick(() => {
                    window.rinciinAnimatePhoneScreen?.(this.$refs[`lap${idx}`]);
                });
            },
        };
    }

    function landingDemo(initial) {
        return {
            demoProducts: initial.demoProducts || [],
            selectedDemoId: initial.selectedDemoId,
            platformCode: initial.platformCode,
            campaignIds: (initial.campaignIds || []).map(Number),
            mandatoryIds: (initial.mandatoryIds || []).map(Number),
            campaignMeta: initial.campaignMeta || [],
            showExtendedPromos: false,
            hasCalculated: false,
            loading: false,
            preview: null,
            loginUrl: '{{ route('login') }}',
            isCampaignForPlatform(campPlatform) {
                return !campPlatform || campPlatform === this.platformCode;
            },
            hasExtendedForPlatform() {
                return this.campaignMeta.some(c =>
                    !c.is_mandatory && (c.campaign_group === 'ads' || c.campaign_group === 'other') && this.isCampaignForPlatform(c.platform)
                );
            },
            get extendedCount() {
                const extIds = new Set(
                    this.campaignMeta
                        .filter(c => !c.is_mandatory && (c.campaign_group === 'ads' || c.campaign_group === 'other') && this.isCampaignForPlatform(c.platform))
                        .map(c => c.id)
                );
                return this.campaignIds.filter(id => extIds.has(id)).length;
            },
            enforceExclusiveGroups() {
                const seen = new Set();
                const cleaned = [];
                for (const id of this.campaignIds) {
                    const meta = this.campaignMeta.find(c => c.id === id);
                    if (meta && meta.exclusive_group) {
                        if (seen.has(meta.exclusive_group)) continue;
                        seen.add(meta.exclusive_group);
                    }
                    cleaned.push(id);
                }
                this.campaignIds = cleaned;
            },
            init() {
                this.$watch('platformCode', (plat) => {
                    const allowed = new Set(
                        this.campaignMeta
                            .filter(c => !c.is_mandatory && (!c.platform || c.platform === plat))
                            .map(c => c.id)
                    );
                    this.campaignIds = this.campaignIds.filter(id => allowed.has(id));
                    this.enforceExclusiveGroups();
                    this.showExtendedPromos = false;
                });
                this.enforceExclusiveGroups();
            },
            backToStep1() {
                this.hasCalculated = false;
                this.$nextTick(() => window.rinciinAnimateSwap?.(this.$refs.demoStep1, -1));
            },
            toggleDemoCampaign(id) {
                id = Number(id);
                if (this.campaignIds.includes(id)) {
                    this.campaignIds = this.campaignIds.filter(cid => cid !== id);
                    return;
                }
                const meta = this.campaignMeta.find(c => c.id === id);
                let next = [...this.campaignIds];
                if (meta && meta.exclusive_group) {
                    const siblings = this.campaignMeta
                        .filter(c => c.exclusive_group === meta.exclusive_group)
                        .map(c => c.id);
                    next = next.filter(cid => !siblings.includes(cid));
                }
                next.push(id);
                this.campaignIds = next;
            },
            get currentProduct() {
                return this.demoProducts.find(p => p.id === this.selectedDemoId) || this.demoProducts[0] || {
                    name: 'Ayam Geprek Sambal Matah',
                    offline_idr: 20000,
                    hpp_idr: 14000,
                };
            },
            async calculateDemo() {
                this.loading = true;
                try {
                    const p = this.currentProduct;
                    const allowed = new Set(
                        this.campaignMeta
                            .filter(c => !c.platform || c.platform === this.platformCode)
                            .map(c => c.id)
                    );
                    const selected = Array.from(new Set([...this.mandatoryIds, ...this.campaignIds.map(Number)]))
                        .filter(id => allowed.has(id));
                    const res = await fetch('{{ route('landing.demo') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            product_name: p.name,
                            hpp_idr: Math.max(0, parseInt(p.hpp_idr || 0, 10)),
                            offline_idr: Math.max(500, parseInt(p.offline_idr || 20000, 10)),
                            platform_code: this.platformCode,
                            campaign_ids: selected,
                        }),
                    });
                    const json = await res.json();
                    this.preview = json.blurred_preview || null;
                    this.loginUrl = json.login_url || '{{ route('login') }}';
                    this.hasCalculated = true;
                    window.rinciinTrackEvent?.('ViewContent', {
                        content_name: p.name,
                        platform: this.platformCode,
                    });
                    this.$nextTick(() => window.rinciinAnimateSwap?.(this.$refs.demoStep2, 1));
                } catch (e) {
                    this.loginUrl = '{{ route('login') }}';
                    this.hasCalculated = true;
                    this.$nextTick(() => window.rinciinAnimateSwap?.(this.$refs.demoStep2, 1));
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>
</x-layouts.public>
