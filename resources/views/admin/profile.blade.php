<x-layouts.admin title="Profil & Tampilan Admin" activeTab="profile" headerTitle="Profil, Tampilan & Keamanan Admin" headerBadge="{{ strtoupper($admin->role ?? 'superadmin') }}">
    @php
        $currentMode = $admin->resolvedAppearanceMode();
        $currentTheme = $admin->resolvedThemeColor();
        $themeChoices = [
            ['key' => 'shopeefood', 'name' => 'ShopeeFood', 'colorLabel' => 'Oranye', 'hex' => '#EA580C', 'logo' => '/images/platforms/shopeefood_icon.svg'],
            ['key' => 'gofood', 'name' => 'GoFood', 'colorLabel' => 'Merah', 'hex' => '#EE2737', 'logo' => '/images/platforms/gofood_icon.svg'],
            ['key' => 'grabfood', 'name' => 'GrabFood', 'colorLabel' => 'Hijau', 'hex' => '#00B14F', 'logo' => '/images/platforms/grab_only_green.png'],
            ['key' => 'maximfood', 'name' => 'Maxim Food', 'colorLabel' => 'Kuning', 'hex' => '#F5C400', 'logo' => '/images/platforms/maxim_clean.svg'],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-5">
            <div class="flex items-center gap-3.5">
                <span class="w-12 h-12 rounded-2xl bg-[#EA580C] text-white text-sm font-medium flex items-center justify-center shrink-0">
                    {{ $admin->initials() }}
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-normal text-[#18181B] truncate">{{ $admin->name }}</h2>
                    <div class="text-xs text-[#71717A] truncate">{{ $admin->email }}</div>
                    <div class="mt-1 flex items-center gap-2 text-[11px] text-[#71717A]">
                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C]">{{ strtoupper($admin->role) }}</span>
                        <span>Login terakhir: {{ $admin->last_login_at ? $admin->last_login_at->diffForHumans() : 'Baru ini' }}</span>
                    </div>
                </div>
            </div>

            <div class="border-t border-[#E4E4E7] pt-5 space-y-4">
                <div>
                    <h3 class="text-sm font-normal text-[#18181B]">Ganti Kata Sandi Admin</h3>
                    <p class="text-xs text-[#71717A]">Minimal 8 karakter dan wajib mengisi kata sandi saat ini.</p>
                </div>

                <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="current_password" class="block text-xs text-[#52525B] mb-1">Kata Sandi Saat Ini</label>
                        <input id="current_password" type="password" name="current_password" required
                               class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>
                    <div>
                        <label for="new_password" class="block text-xs text-[#52525B] mb-1">Kata Sandi Baru</label>
                        <input id="new_password" type="password" name="new_password" required
                               class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="block text-xs text-[#52525B] mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input id="new_password_confirmation" type="password" name="new_password_confirmation" required
                               class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>
                    <button type="submit" class="h-11 px-5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal cursor-pointer">
                        Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4"
             x-data="{
                 mode: @js($currentMode),
                 theme: @js($currentTheme),
                 saving: false,
                 saved: false,
                 hexMap: { shopeefood: '#EA580C', gofood: '#EE2737', grabfood: '#00B14F', maximfood: '#F5C400' },
                 get activeHex() { return this.hexMap[this.theme] || '#EA580C'; },
                 async chooseMode(nextMode) {
                     this.mode = nextMode;
                     await this.persist();
                 },
                 async chooseTheme(nextTheme) {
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
                    <h3 class="text-base font-normal text-[#18181B]">Tampilan &amp; Tema Panel Admin</h3>
                    <p class="text-xs text-[#71717A]">Preferensi pribadi per akun admin, selaras dengan Dashboard Merchant.</p>
                </div>
                <span x-show="saved" x-cloak class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">
                    Tersimpan
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3" role="radiogroup" aria-label="Pilih Mode Tampilan Admin">
                <button type="button"
                        @click="chooseMode('light')"
                        data-appearance-mode="light"
                        :class="mode === 'light' ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25' : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                        class="rounded-2xl border p-3 text-left transition cursor-pointer space-y-2.5">
                    <div class="rounded-xl p-2 space-y-1.5 border" style="background-color: #FFFFFF; border-color: #E4E4E7;">
                        <div class="flex items-center justify-between gap-1">
                            <span class="h-2 w-8 rounded-full" :style="'background-color: ' + activeHex"></span>
                            <span class="h-2 w-2 rounded-full" style="background-color: #E4E4E7;"></span>
                        </div>
                        <div class="rounded-lg p-1.5 space-y-1 border" style="background-color: #FAFAFA; border-color: #E4E4E7;">
                            <span class="block h-1.5 w-10 rounded-full" style="background-color: #18181B; opacity: 0.78;"></span>
                            <span class="block h-1.5 w-6 rounded-full" style="background-color: #A1A1AA;"></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-[#18181B]">
                        <span>Light Mode</span>
                        <span x-show="mode === 'light'" class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                    </div>
                </button>

                <button type="button"
                        @click="chooseMode('dark')"
                        data-appearance-mode="dark"
                        :class="mode === 'dark' ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25' : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                        class="rounded-2xl border p-3 text-left transition cursor-pointer space-y-2.5">
                    <div class="rounded-xl p-2 space-y-1.5 border" style="background-color: #070708; border-color: #1A1A1E;">
                        <div class="flex items-center justify-between gap-1">
                            <span class="h-2 w-8 rounded-full" :style="'background-color: ' + activeHex"></span>
                            <span class="h-2 w-2 rounded-full" style="background-color: #27272A;"></span>
                        </div>
                        <div class="rounded-lg p-1.5 space-y-1 border" style="background-color: #0E0E11; border-color: #1A1A1E;">
                            <span class="block h-1.5 w-10 rounded-full" style="background-color: #F4F4F5; opacity: 0.85;"></span>
                            <span class="block h-1.5 w-6 rounded-full" style="background-color: #71717A;"></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-[#18181B]">
                        <span>Dark Mode</span>
                        <span x-show="mode === 'dark'" class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                    </div>
                </button>
            </div>

            <div class="space-y-2 pt-1">
                <div class="text-xs text-[#71717A]">Pilih Tema Warna</div>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach ($themeChoices as $choice)
                        <button type="button"
                                @click="chooseTheme('{{ $choice['key'] }}')"
                                data-theme-choice="{{ $choice['key'] }}"
                                :class="theme === '{{ $choice['key'] }}' ? 'border-[#EA580C] bg-[#FFF7ED]/50 ring-1 ring-[#EA580C]/25' : 'border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                                class="rounded-2xl border p-2.5 flex items-center justify-between gap-2 text-left transition cursor-pointer">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="rinciin-logo-plate w-8 h-8 rounded-xl bg-white border border-[#E4E4E7] flex items-center justify-center p-1.5 shrink-0">
                                    <img src="{{ $choice['logo'] }}" alt="{{ $choice['name'] }}" class="w-full h-full object-contain">
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs text-[#18181B] leading-tight truncate">{{ $choice['name'] }}</div>
                                    <div class="text-[11px] text-[#71717A] leading-tight">{{ $choice['colorLabel'] }}</div>
                                </div>
                            </div>
                            <span class="w-3.5 h-3.5 rounded-full shrink-0 border border-black/10" style="background-color: {{ $choice['hex'] }};"></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
