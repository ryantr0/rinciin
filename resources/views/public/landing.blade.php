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
@endphp
<x-layouts.public
    title="Rinciin - Hitung Harga Jual F&B Tanpa Nombok"
    description="Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food. Hitung modal HPP bahan dan kemasan, penjualan harian, refund, hingga arus kas warung dalam satu aplikasi."
    :schema="$landingSchema">

    {{-- HERO: Full Viewport Height (Mobile & Desktop) Editorial Orange Gradient + Hand-Held iPhone Mockup --}}
    <section class="rinciin-hero-gradient relative overflow-hidden min-h-[100dvh] flex flex-col justify-between">
        {{-- Giant Translucent Watermark Behind Phone on Desktop --}}
        <div class="hidden lg:flex pointer-events-none select-none absolute inset-x-0 bottom-10 justify-center overflow-hidden z-0">
            <span class="text-[180px] xl:text-[230px] font-bold tracking-tight leading-none text-white/10">RINCIIN</span>
        </div>

        {{-- Floating Right Edge Quick Chips (Desktop Mockup) --}}
        <div class="hidden xl:flex flex-col gap-3 absolute right-6 top-1/2 -translate-y-1/2 z-20">
            <a href="#demo-hitung-cepat" title="Hitung Cepat" class="w-10 h-10 rounded-full bg-white/95 text-[#EA580C] shadow-md flex items-center justify-center hover:scale-105 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </a>
            <a href="#showcase-mobile" title="Penjualan &amp; Kas" class="w-10 h-10 rounded-full bg-white/95 text-[#EA580C] shadow-md flex items-center justify-center hover:scale-105 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </a>
            <a href="#showcase-laptop" title="Web Desktop" class="w-10 h-10 rounded-full bg-white/95 text-[#EA580C] shadow-md flex items-center justify-center hover:scale-105 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </a>
        </div>

        {{-- Top Nav (Logo Kiri, Button Masuk Kanan) --}}
        <header class="relative z-10 w-full max-w-7xl mx-auto px-4 lg:px-8 pt-5 pb-4 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
                <span class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Logo Rinciin" class="w-full h-full object-contain">
                </span>
                <span class="font-bold text-xl text-white tracking-tight">Rinciin</span>
            </a>

            <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
               class="inline-flex items-center justify-center h-10 px-4 sm:px-5 rounded-full bg-white text-[#C2410C] font-medium text-xs sm:text-sm shadow-sm hover:bg-[#FFF7ED] transition whitespace-nowrap shrink-0">
                {{ auth()->check() ? 'Buka Aplikasi' : 'Masuk via WhatsApp' }}
            </a>
        </header>

        {{-- Hero Body + Interactive Demo ala Menu 1 Hitung Cepat --}}
        <div id="demo-hitung-cepat" class="relative z-10 max-w-7xl w-full mx-auto px-4 lg:px-8 pt-2 pb-0 mt-auto"
             x-data="landingDemo({
                 demoProducts: @js($demoProducts),
                 selectedDemoId: '{{ $demoProducts[0]['id'] }}',
                 platformCode: @js($demoConfig['platform'] ?? 'shopeefood'),
                 campaignIds: @js($campaigns->whereIn('code', ['platform_mandatory', 'voucher_standar'])->pluck('id')->values()),
                 mandatoryIds: @js($campaigns->where('is_mandatory', true)->pluck('id')->values()),
                 exclusiveIds: @js($campaigns->whereIn('code', ['voucher_standar', 'voucher_premium'])->pluck('id')->values()),
             })">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-4 items-center lg:items-end">
                {{-- Left Title (Mobile tombol Masuk WA dihapus karena sudah ada di header) --}}
                <div class="lg:col-span-3 text-white space-y-3 lg:pb-24">
                    <h1 class="text-3xl sm:text-4xl xl:text-[44px] font-bold leading-[1.08] tracking-tight">
                        Hitung harga jual tanpa nombok
                    </h1>
                    <p class="text-sm text-white/90 leading-relaxed lg:hidden">
                        Cek ShopeeFood, GrabFood, GoFood, dan Maxim plus modal HPP &amp; kas warung.
                    </p>
                    <div class="hidden lg:block pt-8 text-xs text-white/85 space-y-1">
                        <div class="font-medium">Rinciin · rinciin.com</div>
                        <div>Simulasi Hitung Cepat Langsung</div>
                    </div>
                </div>

                {{-- Center Interactive Demo Screen Inside Studio Hand + iPhone Cutout (Desktop & Mobile) --}}
                <div class="lg:col-span-6 flex justify-center">
                    <div class="rinciin-hero-phone-crop lg:w-[662px] lg:h-[645px] lg:overflow-hidden">
                        <div class="rinciin-hero-phone-stage relative lg:w-[662px] lg:h-[645px] lg:-ml-8">
                            {{-- Hand + Black iPhone Cutout (Desktop & Mobile) --}}
                            <img src="/images/landing/hand-phone-cutout.png" alt="Demo Rinciin di HP"
                                 class="block w-[662px] h-[1005px] max-w-none pointer-events-none select-none">

                            {{-- Screen Overlay Container Aligned Inside iPhone Bezel --}}
                            <div class="bg-white absolute left-[305px] top-[20px] w-[285px] h-[602px] rounded-[34px] p-3.5 overflow-y-auto no-scrollbar space-y-3">
                                {{-- Simulated iPhone Status Bar --}}
                                <div class="flex items-center justify-between px-1.5 pb-1 text-[10px] font-medium text-[#18181B]">
                                    <span>9:41</span>
                                    <span class="w-16 h-3.5 rounded-full bg-[#18181B]"></span>
                                    <span>5G</span>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] p-0.5 flex items-center justify-center shrink-0">
                                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                                        </span>
                                        <span class="font-medium text-xs text-[#18181B] truncate">Demo Hitung Cepat</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] shrink-0">
                                        <span x-text="hasCalculated ? 'Hasil Di-Blur' : 'Mode Demo'"></span>
                                    </span>
                                </div>

                                {{-- Step 1: Form persis seperti Menu Hitung Cepat saat ini --}}
                                <div x-show="!hasCalculated" class="space-y-3">
                                    <div>
                                        <label class="block text-[11px] font-medium text-[#18181B] mb-1">Pilih Produk</label>
                                        <select x-model="selectedDemoId"
                                                class="w-full h-9 px-2.5 rounded-xl border border-[#EA580C] bg-white text-[11px] font-normal text-[#18181B] outline-none">
                                            <template x-for="item in demoProducts" :key="item.id">
                                                <option :value="item.id" x-text="item.name"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-medium text-[#18181B] mb-1">Pilih 1 Platform</label>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            @foreach ($platforms as $pl)
                                                <button type="button"
                                                        @click="platformCode = '{{ $pl->code }}'"
                                                        :class="platformCode === '{{ $pl->code }}' ? 'border-[#EA580C] bg-[#FFF7ED] text-[#C2410C]' : 'border-[#E4E4E7] bg-white text-[#18181B]'"
                                                        class="h-9 px-2 rounded-xl border flex items-center gap-1.5 text-[11px] font-medium transition cursor-pointer">
                                                    <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-4 h-4 object-contain shrink-0">
                                                    <span class="truncate">{{ $pl->name }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-medium text-[#18181B] mb-1">Campaign / Voucher / Promo</label>
                                        <div class="space-y-1">
                                            @foreach ($campaigns as $camp)
                                                <label class="flex items-center justify-between px-2.5 py-1.5 rounded-xl border text-[11px] font-normal cursor-pointer {{ $camp->is_mandatory ? 'bg-[#F4F4F5] border-[#E4E4E7]' : 'bg-white border-[#E4E4E7]' }}">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        @if ($camp->is_mandatory)
                                                            <input type="checkbox"
                                                                   value="{{ $camp->id }}"
                                                                   checked
                                                                   disabled
                                                                   class="rounded border-[#E4E4E7] text-[#EA580C] focus:ring-[#EA580C] shrink-0">
                                                        @else
                                                            <input type="checkbox"
                                                                   :checked="campaignIds.includes({{ $camp->id }})"
                                                                   @change="toggleDemoCampaign({{ $camp->id }}, '{{ $camp->code }}')"
                                                                   class="rounded border-[#E4E4E7] text-[#EA580C] focus:ring-[#EA580C] shrink-0">
                                                        @endif
                                                        <span class="truncate">{{ $camp->label }}</span>
                                                    </span>
                                                    @if ($camp->is_mandatory)
                                                        <span class="px-1.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[9px] font-medium shrink-0">Wajib</span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click="calculateDemo()"
                                            :disabled="loading"
                                            class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-medium transition cursor-pointer shadow-xs">
                                        <span x-show="!loading">Buatkan Harga Jual</span>
                                        <span x-show="loading" x-cloak>Menghitung harga...</span>
                                    </button>
                                </div>

                                {{-- Step 2: Muncul HANYA setelah klik "Buatkan Harga Jual" -> Blur + Login WA --}}
                                <div x-show="hasCalculated" x-cloak class="space-y-3 pt-1">
                                    <div class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] p-2.5 text-[11px] flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-medium text-[#18181B] truncate" x-text="preview?.product_name"></div>
                                            <div class="text-[#71717A]" x-text="preview?.platform_name"></div>
                                        </div>
                                        <button type="button" @click="hasCalculated = false" class="text-[11px] font-medium text-[#EA580C] underline shrink-0 cursor-pointer">Ubah</button>
                                    </div>

                                    <div class="relative rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] p-3.5 overflow-hidden space-y-2.5">
                                        <div class="select-none blur-md opacity-75 pointer-events-none space-y-2">
                                            <div class="text-[11px] text-[#C2410C]">Harga Jual Disarankan</div>
                                            <div class="text-2xl font-medium tabular-nums text-[#18181B]" x-text="preview?.masked_price || 'Rp 28.500'"></div>
                                            <div class="space-y-1 border-t border-[#FED7AA] pt-2 text-[11px] text-[#52525B]">
                                                <div class="flex justify-between"><span>Masuk Kantong</span><span x-text="preview ? 'Rp ' + Number(preview.net_payout_idr || 0).toLocaleString('id-ID') : 'Rp 20.200'"></span></div>
                                                <div class="flex justify-between"><span>Untung Bersih</span><span x-text="preview ? '+Rp ' + Number(preview.net_profit_idr || 0).toLocaleString('id-ID') : '+Rp 6.200'"></span></div>
                                            </div>
                                        </div>

                                        <div class="relative z-10 -mt-12 bg-white/95 backdrop-blur rounded-xl border border-[#FED7AA] p-3 text-center space-y-2 shadow-sm">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] text-[10px] font-medium">HASIL DI-BLUR</span>
                                            <div class="text-xs font-medium text-[#18181B]">Masuk WhatsApp untuk lihat hasil penuh</div>
                                            <a :href="loginUrl"
                                               class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-medium flex items-center justify-center transition">
                                                Masuk via WhatsApp
                                            </a>
                                            <div class="text-[10px] text-[#71717A]">Tanpa daftar · Hasil otomatis terbuka</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Copy CTA (Desktop) --}}
                <div class="hidden lg:block lg:col-span-3 text-white space-y-5 lg:pb-24">
                    <p class="text-sm leading-relaxed text-white/95">
                        Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim. Hitung modal HPP, penjualan harian, sampai arus kas warung dalam satu aplikasi.
                    </p>
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 h-11 rounded-full bg-white text-[#C2410C] font-medium text-sm shadow-sm hover:bg-[#FFF7ED] transition">
                        Masuk Pakai WhatsApp
                    </a>
                    <div class="text-xs text-white/80">Tanpa form daftar · Data usaha dilengkapi di Profil</div>
                    <div class="pt-5 text-xs text-white/90 space-y-1 border-t border-white/20">
                        <div class="font-medium">4 Menu Utama:</div>
                        <div>Hitung Cepat · Tambah Menu &amp; HPP · Penjualan &amp; Refund · Arus Kas Detail</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 01: iPhone Pro Showcase (Pure White, tanpa pill foto 1, tanpa garis pemisah) --}}
    <section id="showcase-mobile" class="bg-[#FFFFFF] py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 lg:px-8">
            <div class="text-center max-w-2xl mx-auto space-y-3 mb-12">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-tight text-[#18181B]">
                    Masih kira-kira untung harian? Cek modal HPP, penjualan, refund, dan kas dalam satu aplikasi.
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-3 space-y-2.5 text-sm text-[#52525B]">
                    <div class="text-xs font-medium text-[#EA580C]">Selain Hitung Cepat</div>
                    <p class="leading-relaxed">
                        Pecah rincian bahan dan kemasan di menu HPP, pantau porsi terjual plus kartu refund terpisah, sampai rekap arus kas per Kg, Tabung, atau Porsi.
                    </p>
                </div>

                {{-- Sleek Dark Titanium iPhone Pro Bezel Frame --}}
                <div class="lg:col-span-6 flex justify-center relative">
                    <div class="w-full max-w-[330px] rounded-[44px] bg-[#18181B] p-[10px] shadow-2xl">
                        <div class="rounded-[34px] bg-white p-4 space-y-3">
                            {{-- Dynamic Island & Status Bar --}}
                            <div class="flex items-center justify-between px-2 pt-0.5 pb-1 text-[10px] font-medium text-[#18181B]">
                                <span>9:41</span>
                                <span class="w-20 h-4 rounded-full bg-[#18181B]"></span>
                                <span>100%</span>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-[#18181B]">Penjualan &amp; Kas</span>
                                <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] font-medium">Pro Aktif</span>
                            </div>

                            <div class="rinciin-orange-card rounded-2xl p-4 text-white grid grid-cols-2 gap-3">
                                <div>
                                    <div class="text-[10px] uppercase opacity-80">Terjual Hari Ini</div>
                                    <div class="text-lg font-medium tabular-nums">40 Porsi</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[10px] uppercase opacity-80">Pendapatan Bersih</div>
                                    <div class="text-lg font-medium tabular-nums">+Rp 137.500</div>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-medium text-[#18181B]">Ayam Geprek Sambal Matah</div>
                                    <div class="text-[#15803D]">25 porsi · Offline Rp 20.000</div>
                                </div>
                                <span class="font-medium tabular-nums text-[#16A34A]">+Rp 150.000</span>
                            </div>

                            <div class="p-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-medium text-[#DC2626]">Produk Direfund</div>
                                    <div class="text-[#991B1B]">Budi Santoso · #ORD-241202-08</div>
                                </div>
                                <span class="font-medium tabular-nums text-[#DC2626]">-Rp 20.000</span>
                            </div>

                            <div class="p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1">
                                <div class="text-[10px] uppercase font-medium text-[#71717A]">Saldo Kas Akhir Hari Ini</div>
                                <div class="text-base font-medium tabular-nums text-[#18181B]">Rp 637.500</div>
                                <div class="text-[11px] text-[#71717A]">Catat Kg, Ons, Gram, Tabung, Porsi</div>
                            </div>

                            <div class="p-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-xs font-medium text-[#DC2626]">
                                Alarm Boncos: Nasi Goreng Rugi Rp 1.500/porsi
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-3 flex flex-col gap-3">
                    <div class="p-4 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] text-xs font-medium text-[#DC2626]">
                        Deteksi Otomatis Alarm Boncos saat Modal HPP melebihi Harga Warung
                    </div>
                    <div class="p-4 rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] text-xs font-medium text-[#C2410C]">
                        + Input Arus Kas per 13 Satuan Pokok Warung &amp; Platform
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 02: Laptop Web Dashboard Showcase (Uniform #FFFFFF, tanpa teks 02, dengan Bezel Laptop + Base) --}}
    <section id="showcase-laptop" class="bg-[#FFFFFF] py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-5 space-y-6">
                <h2 class="text-2xl sm:text-4xl font-bold tracking-tight text-[#18181B]">
                    Kelola dapur dan kas lebih lega di layar laptop.
                </h2>
                <p class="text-sm text-[#52525B] leading-relaxed">
                    Satu akun WhatsApp untuk HP kasir maupun web desktop. Pantau HPP bahan, order direfund, dan buku kas warung dalam tampilan penuh.
                </p>

                <div class="divide-y divide-[#E4E4E7] border-y border-[#E4E4E7]">
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-medium text-[#EA580C]">01</span>
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">Hitung Cepat 4 Platform</div>
                            <div class="text-xs text-[#71717A]">ShopeeFood, GrabFood, GoFood, Maxim otomatis.</div>
                        </div>
                    </div>
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-medium text-[#EA580C]">02</span>
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">Produk &amp; Rincian HPP</div>
                            <div class="text-xs text-[#71717A]">Pecah bahan + kemasan dengan Alarm Boncos.</div>
                        </div>
                    </div>
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-medium text-[#EA580C]">03</span>
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">Penjualan &amp; Daftar Refund</div>
                            <div class="text-xs text-[#71717A]">Pisahkan omzet bersih &amp; pesanan direfund.</div>
                        </div>
                    </div>
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-medium text-[#EA580C]">04</span>
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">Arus Kas per Qty &amp; Satuan</div>
                            <div class="text-xs text-[#71717A]">Catat Kg, Ons, Gram, Tabung, Dus &amp; Porsi.</div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center h-11 px-6 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-medium transition">
                        Masuk via WhatsApp
                    </a>
                    <span class="text-xs text-[#71717A]">Tanpa form daftar manual</span>
                </div>
            </div>

            <div class="lg:col-span-7">
                {{-- Authentic Laptop Frame Showcase (Visible Desktop & Mobile) --}}
                <div class="relative px-1 sm:px-0">
                    <div class="rounded-t-[20px] sm:rounded-t-[24px] rounded-b-none border-[6px] sm:border-[10px] border-[#18181B] bg-white shadow-2xl overflow-hidden">
                        <div class="bg-[#F4F4F5] px-3 sm:px-4 py-1.5 sm:py-2 border-b border-[#E4E4E7] flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#D4D4D8]"></span>
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#D4D4D8]"></span>
                                <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full bg-[#D4D4D8]"></span>
                            </div>
                            <span class="text-[10px] sm:text-[11px] font-medium text-[#71717A] bg-white px-3 sm:px-4 py-0.5 rounded-full border border-[#E4E4E7]">rinciin.com/app</span>
                            <span class="text-[10px] sm:text-[11px] font-medium text-[#C2410C]">Sinkron Aktif</span>
                        </div>
                        <div class="p-2.5 sm:p-4 grid grid-cols-12 gap-2 sm:gap-3 bg-[#FFF7ED]">
                            <div class="col-span-4 sm:col-span-3 p-1.5 sm:p-2.5 space-y-1.5 sm:space-y-2 text-[10px] sm:text-xs">
                                <div class="font-medium text-[#18181B]">Rinciin</div>
                                <div class="px-2 py-1 sm:px-2.5 sm:py-1.5 rounded-lg bg-[#EA580C] text-white font-medium truncate">Hitung Cepat</div>
                                <div class="px-2 py-1 sm:px-2.5 sm:py-1.5 text-[#52525B] truncate">Tambah Menu</div>
                                <div class="px-2 py-1 sm:px-2.5 sm:py-1.5 text-[#52525B] truncate">Penjualan</div>
                                <div class="px-2 py-1 sm:px-2.5 sm:py-1.5 text-[#52525B] truncate">Arus Kas</div>
                            </div>
                            <div class="col-span-8 sm:col-span-9 bg-white rounded-xl sm:rounded-2xl border border-[#E4E4E7] p-2.5 sm:p-4 space-y-2 sm:space-y-3 shadow-xs">
                                <div class="rinciin-orange-card rounded-xl p-2.5 sm:p-3.5 text-white grid grid-cols-3 gap-1.5 sm:gap-2">
                                    <div>
                                        <div class="text-[8px] sm:text-[10px] opacity-80 truncate">SHOPEEFOOD</div>
                                        <div class="text-[11px] sm:text-base font-medium tabular-nums">Rp 28.500</div>
                                    </div>
                                    <div>
                                        <div class="text-[8px] sm:text-[10px] opacity-80 truncate">UNTUNG</div>
                                        <div class="text-[11px] sm:text-base font-medium tabular-nums">+Rp 6.200</div>
                                    </div>
                                    <div>
                                        <div class="text-[8px] sm:text-[10px] opacity-80 truncate">SALDO KAS</div>
                                        <div class="text-[11px] sm:text-base font-medium tabular-nums">Rp 637.500</div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3 text-[10px] sm:text-xs">
                                    <div class="bg-[#FAFAFA] rounded-xl border border-[#E4E4E7] p-2 sm:p-3 space-y-1.5">
                                        <div class="font-medium text-[#18181B]">Rincian HPP &amp; Margin</div>
                                        <div class="p-1.5 sm:p-2 rounded-lg bg-white border border-[#E4E4E7] flex justify-between">
                                            <span>Ayam Geprek</span>
                                            <span class="font-medium text-[#C2410C]">+Rp 6.000</span>
                                        </div>
                                        <div class="p-1.5 sm:p-2 rounded-lg bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] font-medium">
                                            Alarm Boncos: Nasi Goreng -Rp 1.500
                                        </div>
                                    </div>
                                    <div class="bg-[#FAFAFA] rounded-xl border border-[#E4E4E7] p-2 sm:p-3 space-y-1.5">
                                        <div class="font-medium text-[#18181B]">Penjualan, Refund &amp; Kas</div>
                                        <div class="flex justify-between text-[#15803D]"><span>40 Porsi Terjual</span><span class="font-medium">+Rp 680.000</span></div>
                                        <div class="flex justify-between text-[#DC2626]"><span>Refund Budi</span><span class="font-medium">-Rp 20.000</span></div>
                                        <div class="flex justify-between text-[#DC2626]"><span>Belanja Ayam 5 Kg</span><span class="font-medium">-Rp 150.000</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- Laptop Hinge & Aluminum Base Lip (Desktop & Mobile) --}}
                    <div class="flex justify-center">
                        <div class="w-full sm:w-[104%] h-3 sm:h-4 rounded-b-2xl bg-gradient-to-b from-[#E4E4E7] via-[#D4D4D8] to-[#A1A1AA] shadow-md flex justify-center">
                            <div class="w-16 sm:w-20 h-1 sm:h-1.5 rounded-b-lg bg-[#71717A]/60"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 03: Pre-Footer Conversion Box (Same pure #FFFFFF, tanpa garis pemisah) --}}
    <section class="bg-[#FFFFFF] py-10 lg:py-14">
        <div class="max-w-7xl mx-auto px-4 lg:px-8">
            <div class="rounded-3xl bg-[#FFF7ED] border border-[#FED7AA] p-6 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="text-xs font-medium uppercase tracking-wider text-[#EA580C]">Mulai Operasional Lebih Terukur</div>
                    <h3 class="text-2xl sm:text-3xl font-bold text-[#18181B]">Siap rapikan harga jual dan arus kas usaha F&amp;B?</h3>
                    <p class="text-sm text-[#52525B]">Langsung masuk cukup pakai nomor WhatsApp Anda. Nama dan profil usaha dilengkapi belakangan di Profil Setting.</p>
                </div>
                <a href="{{ route('login') }}" class="shrink-0 h-11 px-7 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm inline-flex items-center justify-center transition">
                    Masuk Pakai WhatsApp
                </a>
            </div>
        </div>
    </section>

    {{-- 5-Column Enterprise Light Footer (Uniform #FFFFFF, tanpa border atas) --}}
    <footer class="bg-[#FFFFFF]">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-8 text-sm">
            <div class="lg:col-span-1 space-y-3">
                <div class="flex items-center gap-2">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-8 h-8">
                    <span class="font-bold text-base text-[#18181B]">Rinciin</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] font-medium">rinciin.com</span>
                </div>
                <p class="text-xs text-[#52525B] leading-relaxed">Platform kalkulator harga jual delivery, kontrol HPP per bahan &amp; kemasan, pencatatan refund, serta arus kas harian untuk pelaku usaha kuliner di Indonesia.</p>
                <div class="flex items-center gap-2 pt-1">
                    <img src="/images/platforms/shopeefood_icon.svg" alt="ShopeeFood" class="w-6 h-6 object-contain">
                    <img src="/images/platforms/grabfood_green.png" alt="GrabFood" class="h-4 object-contain">
                    <img src="/images/platforms/gofood_icon.svg" alt="GoFood" class="w-6 h-6 object-contain">
                    <img src="/images/platforms/maxim_badge.png" alt="Maxim Food" class="h-5 object-contain">
                    <img src="/images/platforms/warung_icon.svg" alt="Warung Offline" class="w-6 h-6 object-contain">
                </div>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Modul Produk</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="hover:text-[#EA580C]">Hitung Cepat 4 Platform</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Produk &amp; Rincian HPP</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Deteksi Alarm Boncos</a></li>
                    <li><a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="hover:text-[#EA580C]">Penjualan &amp; Refund</a></li>
                    <li><a href="{{ route('docs.show', 'arus-kas-per-satuan') }}" class="hover:text-[#EA580C]">Arus Kas per Satuan</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Solusi Channel</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator ShopeeFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator GrabFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator GoFood</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Kalkulator Maxim Food</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Harga Warung Offline</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Alur &amp; Akses</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.show', 'demo-kalkulator-blur') }}" class="hover:text-[#EA580C]">Demo Kalkulator Blur</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Masuk Nomor WhatsApp</a></li>
                    <li><a href="{{ route('docs.show', 'masuk-via-whatsapp') }}" class="hover:text-[#EA580C]">Masuk Langsung Tanpa OTP</a></li>
                    <li><a href="{{ route('docs.show', 'multi-profil-dan-pengaturan') }}" class="hover:text-[#EA580C]">Multi-Profil Usaha</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Tampilan Web Desktop</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Tata Kelola &amp; Dukungan</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Panduan &amp; Docs Lengkap</a></li>
                    <li><a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Pusat Bantuan</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat &amp; Ketentuan</a></li>
                    <li class="pt-1">
                        <a href="{{ route('system.status') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-medium">
                            <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span> Sistem Operasional Normal
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-[#E4E4E7] py-5 px-4 lg:px-8 max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#71717A]">
            <span>&copy; {{ date('Y') }} Rinciin · rinciin.com · Kalkulator Harga Jual &amp; Kas Operasional F&amp;B</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Privasi</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat Layanan</a>
                <a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi</a>
                <span class="px-2.5 py-1 rounded-lg border border-[#E4E4E7] text-[#52525B] bg-[#FAFAFA]">IDR (Rp) · Tanpa Persen</span>
            </div>
        </div>
    </footer>

    <script>
    function landingDemo(initial) {
        return {
            demoProducts: initial.demoProducts || [],
            selectedDemoId: initial.selectedDemoId,
            platformCode: initial.platformCode,
            campaignIds: (initial.campaignIds || []).map(Number),
            mandatoryIds: (initial.mandatoryIds || []).map(Number),
            exclusiveIds: (initial.exclusiveIds || []).map(Number),
            hasCalculated: false,
            loading: false,
            preview: null,
            loginUrl: '{{ route('login') }}',
            init() {
                this.$watch('platformCode', (plat) => {
                    if (plat === 'shopeefood') {
                        const picked = this.campaignIds.filter(id => this.exclusiveIds.includes(id));
                        if (picked.length > 1) {
                            const keep = picked[0];
                            this.campaignIds = this.campaignIds.filter(id => !this.exclusiveIds.includes(id) || id === keep);
                        }
                    }
                });
            },
            toggleDemoCampaign(id, code) {
                id = Number(id);
                if (this.campaignIds.includes(id)) {
                    this.campaignIds = this.campaignIds.filter(cid => cid !== id);
                    return;
                }
                let next = [...this.campaignIds];
                if (this.platformCode === 'shopeefood' && (code === 'voucher_standar' || code === 'voucher_premium')) {
                    next = next.filter(cid => !this.exclusiveIds.includes(cid));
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
                    const selected = Array.from(new Set([...this.mandatoryIds, ...this.campaignIds.map(Number)]));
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
                } catch (e) {
                    this.loginUrl = '{{ route('login') }}';
                    this.hasCalculated = true;
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>
</x-layouts.public>
