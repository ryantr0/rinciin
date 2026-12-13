<x-layouts.app title="Profil & Pengaturan Akun" activeMenu="profile" headerTitle="Profil & Pengaturan Akun" headerBadge="Setting Akun">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Multi-Profil Switcher + Form Data Akun --}}
        <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-6">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="font-normal text-base text-[#18181B]">Kelola &amp; Tambah Profil Usaha</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-[11px] text-[#52525B]">
                            {{ $maxStores === null ? $profiles->count().' Toko · Unlimited' : $profiles->count().' / '.$maxStores.' Toko' }}
                        </span>
                    </div>
                    @if ($canCreateStore ?? true)
                        <a href="{{ route('app.profile.businesses.create') }}" class="inline-flex items-center h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal">
                            + Tambah Profil Usaha
                        </a>
                    @else
                        <a href="{{ route('app.billing.paywall', ['reason' => 'store_limit', 'tier' => $user->effectivePlanTier() === 'pro_plus' ? 'pro_max' : 'pro_plus']) }}"
                           class="inline-flex items-center h-10 px-4 rounded-xl bg-[#FFF7ED] border border-[#EA580C] text-[#C2410C] text-xs font-normal">
                            Upgrade untuk Tambah Toko
                        </a>
                    @endif
                </div>

                @if (! empty($lockedStoreIds))
                    <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] px-3.5 py-2.5 text-xs text-[#C2410C] flex flex-wrap items-center justify-between gap-2">
                        <span>Cabang tambahan dikunci sementara sesuai batas paket {{ $user->planTierLabel() }}. Data menu &amp; transaksi lama tetap aman.</span>
                        <a href="{{ route('app.billing.paywall', ['reason' => 'store_locked', 'tier' => $user->effectivePlanTier() === 'pro_plus' ? 'pro_max' : 'pro_plus']) }}" class="underline shrink-0">Buka Kembali ›</a>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($profiles as $prof)
                        @php $isStoreLocked = in_array((int) $prof->id, $lockedStoreIds ?? [], true); @endphp
                        <div class="rounded-2xl border p-3.5 flex flex-col justify-between gap-3 {{ $isStoreLocked ? 'border-[#E4E4E7] bg-[#F4F4F5]/70' : ($prof->is_default ? 'border-[#FED7AA] bg-[#FFF7ED]' : 'border-[#E4E4E7] bg-[#FAFAFA]') }}">
                            <div class="flex items-start gap-3 min-w-0">
                                @if ($prof->photoUrl())
                                    <img src="{{ $prof->photoUrl() }}" alt="{{ $prof->business_name_optional }}" class="w-12 h-12 rounded-2xl object-cover border border-[#FED7AA] shrink-0">
                                @else
                                    <span class="w-12 h-12 rounded-2xl bg-white border border-[#FED7AA] text-[#EA580C] text-xs font-medium flex items-center justify-center shrink-0">
                                        {{ $prof->initials() }}
                                    </span>
                                @endif
                                <div class="space-y-0.5 min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-normal text-sm text-[#18181B] break-words">{{ $prof->business_name_optional }}</span>
                                        @if ($prof->is_default)
                                            <span class="px-2 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[10px] font-normal text-[#C2410C] shrink-0">Utama</span>
                                        @endif
                                        @if ($isStoreLocked)
                                            <span class="px-2 py-0.5 rounded-full bg-white border border-[#FECACA] text-[10px] font-normal text-[#DC2626] shrink-0">Terkunci</span>
                                        @endif
                                    </div>
                                    @if ($prof->category_optional)
                                        <div class="text-xs font-normal text-[#71717A] truncate">{{ $prof->category_optional }}</div>
                                    @endif
                                    @if ($prof->city_optional || $prof->phone_optional)
                                        <div class="text-[11px] text-[#71717A] truncate">
                                            {{ collect([$prof->city_optional, $prof->phone_optional])->filter()->implode(' · ') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-[#E4E4E7]">
                                @if ($isStoreLocked)
                                    <a href="{{ route('app.billing.paywall', ['reason' => 'store_locked', 'tier' => $user->effectivePlanTier() === 'pro_plus' ? 'pro_max' : 'pro_plus']) }}"
                                       class="text-xs font-normal text-[#C2410C] hover:underline">Upgrade untuk Buka</a>
                                @else
                                    <a href="{{ route('app.profile.businesses.edit', $prof) }}" class="text-xs font-normal text-[#18181B] hover:text-[#EA580C] hover:underline">Ubah Detail &amp; Foto</a>
                                @endif
                                @if ($profiles->count() > 1)
                                    <a href="{{ route('app.profile.businesses.delete', $prof) }}"
                                       data-swal-destroy-url="{{ route('app.profile.businesses.destroy', $prof) }}"
                                       data-swal-title="Hapus Cabang {{ $prof->business_name_optional }}?"
                                       data-swal-text="Profil cabang usaha ini beserta daftar menu dan catatannya akan dihapus permanen."
                                       data-swal-confirm-text="Ya, Hapus"
                                       class="text-xs font-normal text-[#DC2626] hover:underline">Hapus</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-[#E4E4E7] pt-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-normal text-[15px] text-[#18181B]">Detail Profil Akun</h2>
                        <p class="text-xs text-[#71717A]">Foto profil akun, nama lengkap, email, dan nomor WhatsApp.</p>
                    </div>
                </div>

                <a href="{{ route('app.profile.detail') }}"
                   class="group flex items-center justify-between gap-3 p-4 rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED]/70 border border-[#E4E4E7] hover:border-[#FED7AA] transition">
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->displayName() }}" class="w-12 h-12 rounded-full object-cover border border-[#FED7AA] shrink-0">
                        @else
                            <span class="w-12 h-12 rounded-full bg-[#EA580C] text-white text-sm font-medium flex items-center justify-center shrink-0">{{ $user->initials() }}</span>
                        @endif
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="text-sm font-normal text-[#18181B] group-hover:text-[#EA580C] transition-colors truncate">{{ $user->displayName() }}</div>
                            <div class="text-xs text-[#71717A] truncate">{{ $user->email_optional ?: $user->formattedWhatsapp() }}</div>
                            @if ($user->email_optional)
                                <div class="text-[11px] text-[#71717A] truncate">{{ $user->formattedWhatsapp() }}</div>
                            @endif
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white border border-[#FED7AA] text-xs font-normal text-[#C2410C] shrink-0">
                        <span>Ubah Profil</span>
                        <span>›</span>
                    </span>
                </a>
            </div>
        </div>

        {{-- Right Column: Tutorial + Tampilan & Tema + Produk Bisnis Lainnya + Subscription Status + Logout --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 flex items-center justify-between gap-3">
                <div class="space-y-0.5 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="font-normal text-base text-[#18181B]">Tutorial Pemakaian Rinciin</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-normal bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] shrink-0">6 Langkah</span>
                    </div>
                    <p class="text-xs text-[#71717A]">Panduan lengkap toko, HPP, hitung cepat 4 platform, penjualan &amp; arus kas.</p>
                </div>
                <a href="{{ route('app.tutorial') }}"
                   class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition whitespace-nowrap shrink-0">
                    <span>Buka Tutorial</span>
                    <span>›</span>
                </a>
            </div>
            @php
                $currentMode = $currentUser->resolvedAppearanceMode();
                $currentTheme = $currentUser->resolvedThemeColor();
                $themeChoices = [
                    [
                        'key' => 'shopeefood',
                        'name' => 'ShopeeFood',
                        'colorLabel' => 'Oranye',
                        'hex' => '#EA580C',
                        'logo' => '/images/platforms/shopeefood_icon.svg',
                    ],
                    [
                        'key' => 'gofood',
                        'name' => 'GoFood',
                        'colorLabel' => 'Merah',
                        'hex' => '#EE2737',
                        'logo' => '/images/platforms/gofood_icon.svg',
                    ],
                    [
                        'key' => 'grabfood',
                        'name' => 'GrabFood',
                        'colorLabel' => 'Hijau',
                        'hex' => '#00B14F',
                        'logo' => '/images/platforms/grab_only_green.png',
                    ],
                    [
                        'key' => 'maximfood',
                        'name' => 'Maxim Food',
                        'colorLabel' => 'Kuning',
                        'hex' => '#F5C400',
                        'logo' => '/images/platforms/maxim_clean.svg',
                    ],
                ];
            @endphp

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4"
                 x-data="{
                     mode: @js($currentMode),
                     theme: @js($currentTheme),
                     saving: false,
                     saved: false,
                     hexMap: {
                         shopeefood: '#EA580C',
                         gofood: '#EE2737',
                         grabfood: '#00B14F',
                         maximfood: '#F5C400',
                     },
                     get activeHex() {
                         return this.hexMap[this.theme] || '#EA580C';
                     },
                     async chooseMode(nextMode) {
                         if (this.mode === nextMode && !this.saving) return;
                         this.mode = nextMode;
                         await this.persist();
                     },
                     async chooseTheme(nextTheme) {
                         if (this.theme === nextTheme && !this.saving) return;
                         this.theme = nextTheme;
                         await this.persist();
                     },
                     async persist() {
                         this.saving = true;
                         this.saved = false;
                         if (typeof window.setRinciinAppearance === 'function') {
                             await window.setRinciinAppearance({ mode: this.mode, theme: this.theme });
                             this.saved = true;
                             setTimeout(() => { this.saved = false; }, 1800);
                         }
                         this.saving = false;
                     },
                 }"
                 @rinciin-appearance-changed.window="mode = $event.detail.mode; theme = $event.detail.theme">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-normal text-base text-[#18181B]">Tampilan &amp; Tema</h3>
                        <p class="text-xs text-[#71717A]">Atur mode layar dan warna aksen aplikasi.</p>
                    </div>
                    <span x-show="saved"
                          x-cloak
                          class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C] shrink-0">
                        Tersimpan
                    </span>
                </div>

                {{-- 2 Kolom Mode: Light Mode & Dark Mode --}}
                <div class="grid grid-cols-2 gap-3" role="radiogroup" aria-label="Pilih Mode Tampilan">
                    <button type="button"
                            @click="chooseMode('light')"
                            data-appearance-mode="light"
                            :aria-checked="mode === 'light'"
                            :class="mode === 'light'
                                ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25'
                                : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                            class="rounded-2xl border p-3 text-left transition cursor-pointer space-y-2.5">
                        <div class="rounded-xl p-2 space-y-1.5 border"
                             style="background-color: #FFFFFF; border-color: #E4E4E7;">
                            <div class="flex items-center justify-between gap-1">
                                <span class="h-2 w-8 rounded-full" :style="'background-color: ' + activeHex"></span>
                                <span class="h-2 w-2 rounded-full" style="background-color: #E4E4E7;"></span>
                            </div>
                            <div class="rounded-lg p-1.5 space-y-1 border" style="background-color: #FAFAFA; border-color: #E4E4E7;">
                                <span class="block h-1.5 w-10 rounded-full" style="background-color: #18181B; opacity: 0.78;"></span>
                                <span class="block h-1.5 w-6 rounded-full" style="background-color: #A1A1AA;"></span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="inline-flex items-center gap-1.5 text-xs text-[#18181B]">
                                <svg class="w-3.5 h-3.5 text-[#71717A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/></svg>
                                <span>Light Mode</span>
                            </span>
                            <span x-show="mode === 'light'" class="w-2 h-2 rounded-full bg-[#EA580C] shrink-0"></span>
                        </div>
                    </button>

                    <button type="button"
                            @click="chooseMode('dark')"
                            data-appearance-mode="dark"
                            :aria-checked="mode === 'dark'"
                            :class="mode === 'dark'
                                ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25'
                                : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                            class="rounded-2xl border p-3 text-left transition cursor-pointer space-y-2.5">
                        <div class="rounded-xl p-2 space-y-1.5 border"
                             style="background-color: #070708; border-color: #1A1A1E;">
                            <div class="flex items-center justify-between gap-1">
                                <span class="h-2 w-8 rounded-full" :style="'background-color: ' + activeHex"></span>
                                <span class="h-2 w-2 rounded-full" style="background-color: #27272A;"></span>
                            </div>
                            <div class="rounded-lg p-1.5 space-y-1 border" style="background-color: #0E0E11; border-color: #1A1A1E;">
                                <span class="block h-1.5 w-10 rounded-full" style="background-color: #F4F4F5; opacity: 0.85;"></span>
                                <span class="block h-1.5 w-6 rounded-full" style="background-color: #71717A;"></span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="inline-flex items-center gap-1.5 text-xs text-[#18181B]">
                                <svg class="w-3.5 h-3.5 text-[#71717A]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                                <span>Dark Mode</span>
                            </span>
                            <span x-show="mode === 'dark'" class="w-2 h-2 rounded-full bg-[#EA580C] shrink-0"></span>
                        </div>
                    </button>
                </div>

                {{-- 4 Pilihan Tema di Bawah Mode --}}
                <div class="space-y-2 pt-1">
                    <div class="text-xs text-[#71717A]">Pilih Tema Warna</div>
                    <div class="grid grid-cols-2 gap-2.5" role="radiogroup" aria-label="Pilih Tema Warna">
                        @foreach ($themeChoices as $choice)
                            <button type="button"
                                    @click="chooseTheme('{{ $choice['key'] }}')"
                                    data-theme-choice="{{ $choice['key'] }}"
                                    :aria-checked="theme === '{{ $choice['key'] }}'"
                                    :class="theme === '{{ $choice['key'] }}'
                                        ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25'
                                        : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                                    class="rounded-2xl border p-2 sm:p-2.5 flex items-center justify-between gap-1.5 sm:gap-2 text-left transition cursor-pointer">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="rinciin-logo-plate w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-white border border-[#E4E4E7] flex items-center justify-center p-1 sm:p-1.5 shrink-0">
                                        <img src="{{ $choice['logo'] }}" alt="{{ $choice['name'] }}" class="w-full h-full object-contain">
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-[11px] sm:text-xs text-[#18181B] leading-tight truncate">{{ $choice['name'] }}</div>
                                        <div class="text-[10px] sm:text-[11px] text-[#71717A] leading-tight">{{ $choice['colorLabel'] }}</div>
                                    </div>
                                </div>
                                <span class="w-3 h-3 sm:w-3.5 sm:h-3.5 rounded-full shrink-0 border border-black/10"
                                      style="background-color: {{ $choice['hex'] }};"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4"
                 x-data="{
                     securityMode: @js(old('security_mode', $activeSecurityMode)),
                     waOtpAvailable: @js($waOtpAvailable),
                     hasPin: @js($user->hasPin()),
                     hasPassword: @js($user->hasPassword()),
                     showPin: false,
                     showPass: false,
                 }">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-normal text-base text-[#18181B]">Keamanan Akun (Opsional)</h3>
                        <p class="text-xs text-[#71717A]">Pilih pengamanan tambahan saat masuk ke akun.</p>
                    </div>
                    @if ($activeSecurityMode !== 'none')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal shrink-0 bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">
                            {{ match ($activeSecurityMode) {
                                'pin' => 'PIN 6 Digit',
                                'password' => 'Password',
                                'otp' => 'OTP WA',
                                default => '',
                            } }}
                        </span>
                    @endif
                </div>

                <form method="POST"
                      action="{{ route('app.profile.security.update') }}"
                      data-swal-confirm="edit"
                      data-swal-title="Simpan Pengaturan Keamanan?"
                      data-swal-text="Metode keamanan login untuk nomor {{ $user->formattedWhatsapp() }} akan diperbarui."
                      data-swal-confirm-text="Ya, Simpan"
                      class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="security_mode" :value="securityMode">

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5" role="radiogroup" aria-label="Pilih Keamanan Akun">
                        <button type="button"
                                @click="securityMode = (securityMode === 'pin' ? '{{ $activeSecurityMode === 'pin' ? 'pin' : 'none' }}' : 'pin')"
                                data-security-choice="pin"
                                :class="securityMode === 'pin' ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25' : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                                class="rounded-2xl border p-3 text-left transition cursor-pointer space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs text-[#18181B]">PIN 6 Digit</span>
                                <span x-show="securityMode === 'pin'" class="w-2 h-2 rounded-full bg-[#EA580C] shrink-0"></span>
                            </div>
                            <div class="text-[11px] text-[#71717A]">6 angka cepat</div>
                        </button>

                        <button type="button"
                                @click="securityMode = (securityMode === 'password' ? '{{ $activeSecurityMode === 'password' ? 'password' : 'none' }}' : 'password')"
                                data-security-choice="password"
                                :class="securityMode === 'password' ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25' : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                                class="rounded-2xl border p-3 text-left transition cursor-pointer space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs text-[#18181B]">Password</span>
                                <span x-show="securityMode === 'password'" class="w-2 h-2 rounded-full bg-[#EA580C] shrink-0"></span>
                            </div>
                            <div class="text-[11px] text-[#71717A]">Kata sandi akun</div>
                        </button>

                        <button type="button"
                                @click="if (waOtpAvailable) securityMode = (securityMode === 'otp' ? '{{ $activeSecurityMode === 'otp' ? 'otp' : 'none' }}' : 'otp')"
                                :disabled="!waOtpAvailable"
                                data-security-choice="otp"
                                :class="!waOtpAvailable
                                    ? 'border-[#E4E4E7] bg-[#F4F4F5] opacity-60 cursor-not-allowed'
                                    : (securityMode === 'otp'
                                        ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25 cursor-pointer'
                                        : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA] cursor-pointer')"
                                class="col-span-2 sm:col-span-1 rounded-2xl border p-3 text-left transition space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs text-[#18181B]">OTP WhatsApp</span>
                                @if (! $waOtpAvailable)
                                    <span class="px-1.5 py-0.5 rounded bg-[#E4E4E7] border border-[#D4D4D8] text-[10px] text-[#52525B] shrink-0">Nonaktif</span>
                                @else
                                    <span x-show="securityMode === 'otp'" class="w-2 h-2 rounded-full bg-[#EA580C] shrink-0"></span>
                                @endif
                            </div>
                            <div class="text-[11px] text-[#71717A]">
                                {{ $waOtpAvailable ? 'Kode 6 digit via WA' : 'Butuh API Key WA di Admin' }}
                            </div>
                        </button>
                    </div>

                    @if (! $waOtpAvailable)
                        <div class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3 py-2 text-[11px] text-[#71717A]">
                            OTP WhatsApp sementara dinonaktifkan karena API Key WA Gateway belum diatur di Admin Panel. PIN 6 Digit dan Password tetap dapat digunakan kapan saja.
                        </div>
                    @endif

                    {{-- Panel Setup PIN 6 Digit --}}
                    <div x-show="securityMode === 'pin'" x-cloak class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-3.5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-[#18181B]">Atur PIN 6 Digit Angka</span>
                            <button type="button" @click="showPin = !showPin" class="text-[11px] text-[#EA580C] cursor-pointer" x-text="showPin ? 'Sembunyikan' : 'Tampilkan'"></button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] text-[#71717A] mb-1">PIN 6 Digit</label>
                                <input type="password"
                                       :type="showPin ? 'text' : 'password'"
                                       name="pin"
                                       inputmode="numeric"
                                       maxlength="6"
                                       pattern="[0-9]{6}"
                                       autocomplete="new-password"
                                       class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-sm text-[#18181B] tabular-nums tracking-[0.25em] outline-none focus:border-[#EA580C]">
                            </div>
                            <div>
                                <label class="block text-[11px] text-[#71717A] mb-1">Ulangi PIN</label>
                                <input type="password"
                                       :type="showPin ? 'text' : 'password'"
                                       name="pin_confirmation"
                                       inputmode="numeric"
                                       maxlength="6"
                                       pattern="[0-9]{6}"
                                       autocomplete="new-password"
                                       class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-sm text-[#18181B] tabular-nums tracking-[0.25em] outline-none focus:border-[#EA580C]">
                            </div>
                        </div>
                        <p x-show="hasPin" class="text-[11px] text-[#71717A]">PIN sebelumnya sudah tersimpan. Kosongkan jika tidak ingin mengganti PIN.</p>
                    </div>

                    {{-- Panel Setup Password --}}
                    <div x-show="securityMode === 'password'" x-cloak class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-3.5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-[#18181B]">Atur Password Masuk</span>
                            <button type="button" @click="showPass = !showPass" class="text-[11px] text-[#EA580C] cursor-pointer" x-text="showPass ? 'Sembunyikan' : 'Tampilkan'"></button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] text-[#71717A] mb-1">Password Minimal 6 Karakter</label>
                                <input type="password"
                                       :type="showPass ? 'text' : 'password'"
                                       name="password"
                                       autocomplete="new-password"
                                       class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-sm text-[#18181B] outline-none focus:border-[#EA580C]">
                            </div>
                            <div>
                                <label class="block text-[11px] text-[#71717A] mb-1">Ulangi Password</label>
                                <input type="password"
                                       :type="showPass ? 'text' : 'password'"
                                       name="password_confirmation"
                                       autocomplete="new-password"
                                       class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-white text-sm text-[#18181B] outline-none focus:border-[#EA580C]">
                            </div>
                        </div>
                        <p x-show="hasPassword" class="text-[11px] text-[#71717A]">Password sebelumnya sudah tersimpan. Kosongkan jika tidak ingin mengganti.</p>
                    </div>

                    {{-- Panel Info OTP WA --}}
                    <div x-show="securityMode === 'otp' && waOtpAvailable" x-cloak class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs text-[#C2410C]">
                        Saat masuk, sistem akan mengirim kode verifikasi 6 digit otomatis ke WhatsApp {{ $user->formattedWhatsapp() }}.
                    </div>

                    <button type="submit"
                            x-show="securityMode !== 'none'"
                            x-cloak
                            class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm cursor-pointer transition">
                        Simpan Keamanan Akun
                    </button>
                </form>

                @if ($activeSecurityMode !== 'none')
                    <form method="POST"
                          action="{{ route('app.profile.security.update') }}"
                          data-swal-confirm="edit"
                          data-swal-title="Matikan Pengamanan Akun?"
                          data-swal-text="Login akan kembali masuk langsung memakai nomor WhatsApp {{ $user->formattedWhatsapp() }}."
                          data-swal-confirm-text="Ya, Matikan">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="security_mode" value="none">
                        <button type="submit"
                                class="w-full h-10 rounded-xl bg-[#FAFAFA] hover:bg-[#FEF2F2] border border-[#E4E4E7] hover:border-[#FECACA] text-xs text-[#71717A] hover:text-[#DC2626] font-normal cursor-pointer transition">
                            Matikan Pengamanan Akun
                        </button>
                    </form>
                @endif
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-normal text-base text-[#18181B]">Produk Bisnis Lainnya</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Ekosistem Kami</span>
                </div>
                <p class="text-xs text-[#71717A]">Lengkapi operasional usaha Anda dengan produk lain yang saling melengkapi:</p>

                <a href="https://flustra.id" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] transition">
                    <div class="flex items-center gap-3">
                        <img src="/images/ecosystems/flustra.jpg" alt="Flustra.id" class="w-10 h-10 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">flustra.id</div>
                            <div class="text-xs text-[#71717A]">Catat keuangan pribadi &amp; usaha</div>
                        </div>
                    </div>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-[#FED7AA] text-xs font-medium text-[#C2410C] whitespace-nowrap shrink-0">Buka flustra.id ↗</span>
                </a>

                <a href="https://pesanvo.com" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] transition">
                    <div class="flex items-center gap-3">
                        <img src="/images/ecosystems/pesanvo.png" alt="Pesanvo.com" class="w-10 h-10 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">pesanvo.com</div>
                            <div class="text-xs text-[#71717A]">Bisnis CRM, data pelanggan &amp; follow-up</div>
                        </div>
                    </div>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-[#E4E4E7] text-xs font-medium text-[#18181B] whitespace-nowrap shrink-0">Buka pesanvo.com ↗</span>
                </a>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-normal text-base text-[#18181B]">Status Langganan & Keluar Akun</h3>

                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="font-normal text-sm text-[#18181B]">
                            @if ($user->isProActive())
                                Paket {{ $user->planTierLabel() }}
                                @if ($user->isTrialUnlockActive())
                                    <span class="text-xs text-[#C2410C]">(Trial 7 Hari Full Akses)</span>
                                @endif
                            @else
                                Paket Gratis ({{ $freeQuotaLimit ?? 3 }}x per Fitur)
                            @endif
                        </div>
                        <div class="text-xs text-[#C2410C]">
                            {{ $user->isProActive() ? 'Aktif sampai '.($user->pro_expires_at?->translatedFormat('d M Y') ?? '-') : 'Aktifkan Pro mulai Rp 24.999/bulan + Trial 7 hari full akses' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($user->isProActive() && ! empty($upgradeOffers))
                            <a href="{{ route('app.billing.paywall') }}"
                               class="px-3 py-1.5 rounded-xl bg-[#EA580C] text-white text-xs font-normal">
                                Upgrade
                            </a>
                        @endif
                        <a href="{{ $user->isProActive() ? route('app.billing.history') : route('app.billing.paywall') }}"
                           class="px-3 py-1.5 rounded-xl {{ $user->isProActive() && ! empty($upgradeOffers) ? 'bg-white border border-[#FED7AA] text-[#C2410C]' : 'bg-[#EA580C] text-white' }} text-xs font-normal">
                            {{ $user->isProActive() ? 'Riwayat' : 'Aktifkan Pro' }}
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <a href="{{ \App\Support\RinciinContact::communityWhatsappUrl() }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full h-11 rounded-2xl bg-[#F0FDF4] hover:bg-[#DCFCE7] border border-[#BBF7D0] text-[#15803D] font-normal text-xs sm:text-sm inline-flex items-center justify-center gap-1.5 transition">
                        <span>WA Komunitas ({{ \App\Support\RinciinContact::supportWhatsappDisplay() }})</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#FEF2F2] hover:bg-[#FEE2E2] border border-[#FECACA] text-[#DC2626] font-normal text-xs sm:text-sm cursor-pointer">
                            Keluar dari Akun (Logout)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
