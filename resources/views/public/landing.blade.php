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

    {{-- HERO: Editorial Orange Gradient -> Clean White --}}
    <section class="rinciin-hero-gradient relative overflow-hidden">
        {{-- Top Nav --}}
        <header class="max-w-7xl mx-auto px-4 lg:px-8 pt-5 pb-4 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <span class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Logo Rinciin" class="w-full h-full object-contain">
                </span>
                <span class="font-extrabold text-xl text-white tracking-tight">Rinciin</span>
            </a>

            <div class="hidden md:flex items-center gap-8 text-xs text-white/90">
                <div>
                    <div class="text-white/70">Kategori</div>
                    <div class="font-semibold">Kalkulator & Kas F&B</div>
                </div>
                <div>
                    <div class="text-white/70">Platform</div>
                    <div class="font-semibold">Shopee · Grab · GoFood · Maxim</div>
                </div>
            </div>

            <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
               class="inline-flex items-center justify-center h-10 px-4 sm:px-5 rounded-full bg-white text-[#C2410C] font-bold text-xs sm:text-sm shadow-sm hover:bg-[#FFF7ED] transition whitespace-nowrap">
                {{ auth()->check() ? 'Buka Aplikasi' : 'Masuk via WhatsApp' }}
            </a>
        </header>

        {{-- Hero Body + Interactive Demo Blur --}}
        <div class="max-w-7xl mx-auto px-4 lg:px-8 pt-6 pb-14 lg:pb-20"
             x-data="landingDemo({
                 productName: @js($demoConfig['product_name'] ?? 'Ayam Geprek Sambal Matah'),
                 hppIdr: {{ (int) ($demoConfig['hpp_idr'] ?? 14000) }},
                 offlineIdr: {{ (int) ($demoConfig['offline_idr'] ?? 20000) }},
                 platformCode: @js($demoConfig['platform'] ?? 'shopeefood'),
                 campaignIds: @js($campaigns->whereIn('code', ['platform_mandatory', 'voucher_standar'])->pluck('id')->values()),
                 mandatoryIds: @js($campaigns->where('is_mandatory', true)->pluck('id')->values()),
             })">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                {{-- Left Title (Desktop & Mobile Top) --}}
                <div class="lg:col-span-4 text-white space-y-4">
                    <h1 class="text-4xl sm:text-5xl font-extrabold leading-[1.08] tracking-tight">
                        Hitung harga jual tanpa nombok
                    </h1>
                    <p class="text-sm sm:text-base text-white/90 leading-relaxed lg:hidden">
                        Cek ShopeeFood, GrabFood, GoFood, dan Maxim plus modal HPP & kas warung.
                    </p>
                    <div class="lg:hidden pt-1">
                        <a href="{{ route('login') }}" class="inline-flex w-full h-12 rounded-2xl bg-white text-[#C2410C] font-bold text-sm items-center justify-center shadow-sm">
                            Masuk Pakai WhatsApp
                        </a>
                    </div>
                    <div class="hidden lg:block pt-8 text-xs text-white/85 space-y-1">
                        <div class="font-bold">Rinciin · rinciin.com</div>
                        <div>Kalkulator Harga Jual · Hasil Terkunci Blur</div>
                    </div>
                </div>

                {{-- Center Interactive Demo Card (Desktop Inside Phone Frame + Hand Cutout, Mobile Direct Card) --}}
                <div class="lg:col-span-5 relative flex justify-center">
                    <div class="w-full max-w-md bg-white rounded-[28px] border border-[#FED7AA] shadow-2xl p-5 space-y-4 relative z-10">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] p-1 flex items-center justify-center">
                                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                                </span>
                                <span class="font-bold text-sm text-[#18181B]">Demo Kalkulator Langsung</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Hasil Di-Blur</span>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1">Menu Contoh</label>
                                <input type="text" x-model="productName" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-semibold text-[#18181B] focus:border-[#EA580C] outline-none">
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-[#52525B] mb-1">Modal HPP</label>
                                    <div class="flex items-center h-10 rounded-xl border border-[#E4E4E7] px-2.5 bg-[#FAFAFA]">
                                        <span class="text-xs font-bold text-[#71717A] mr-1.5">Rp</span>
                                        <input type="number" x-model.number="hppIdr" min="0" step="500" class="w-full text-sm font-bold bg-transparent outline-none tabular-nums">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-[#52525B] mb-1">Harga Warung</label>
                                    <div class="flex items-center h-10 rounded-xl border border-[#E4E4E7] px-2.5 bg-[#FAFAFA]">
                                        <span class="text-xs font-bold text-[#71717A] mr-1.5">Rp</span>
                                        <input type="number" x-model.number="offlineIdr" min="500" step="500" class="w-full text-sm font-bold bg-transparent outline-none tabular-nums">
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#52525B] mb-1.5">Pilih 1 Platform</label>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($platforms as $pl)
                                        <button type="button"
                                                @click="platformCode = '{{ $pl->code }}'"
                                                :class="platformCode === '{{ $pl->code }}' ? 'border-[#EA580C] bg-[#FFF7ED]' : 'border-[#E4E4E7] bg-white'"
                                                class="h-10 px-2.5 rounded-xl border flex items-center gap-2 text-xs font-bold transition">
                                            <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-5 h-5 object-contain shrink-0">
                                            <span class="truncate">{{ $pl->name }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                @foreach ($campaigns as $camp)
                                    <label class="flex items-center justify-between px-3 py-2 rounded-xl border text-xs font-medium cursor-pointer {{ $camp->is_mandatory ? 'bg-[#F4F4F5] border-[#E4E4E7]' : 'bg-white border-[#E4E4E7]' }}">
                                        <span class="flex items-center gap-2">
                                            <input type="checkbox"
                                                   value="{{ $camp->id }}"
                                                   {{ $camp->is_mandatory ? 'checked disabled' : '' }}
                                                   x-model="campaignIds"
                                                   class="rounded border-[#E4E4E7] text-[#EA580C] focus:ring-[#EA580C]">
                                            <span>{{ $camp->label }}</span>
                                        </span>
                                        @if ($camp->is_mandatory)
                                            <span class="px-2 py-0.5 rounded-full bg-[#EA580C] text-white text-[10px] font-bold">Wajib</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Blurred Result Gate Card --}}
                        <div class="relative rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] p-4 overflow-hidden">
                            <div class="select-none blur-md opacity-70 pointer-events-none space-y-2">
                                <div class="text-xs font-semibold text-[#C2410C]">Harga Jual Disarankan</div>
                                <div class="text-3xl font-extrabold tabular-nums text-[#18181B]">Rp 28.500</div>
                                <div class="text-xs text-[#52525B]">Masuk kantong Rp 20.200 · Untung +Rp 6.200</div>
                            </div>

                            <div class="relative z-10 -mt-14 bg-white/95 backdrop-blur rounded-2xl border border-[#FED7AA] p-3.5 text-center space-y-2 shadow-sm">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] text-[10px] font-bold">
                                    HASIL DI-BLUR
                                </div>
                                <div class="text-sm font-bold text-[#18181B]">Masuk pakai WhatsApp buat buka hasil</div>
                                <button type="button"
                                        @click="submitDemo()"
                                        :disabled="loading"
                                        class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold transition cursor-pointer">
                                    <span x-show="!loading">Masuk via WhatsApp</span>
                                    <span x-show="loading" x-cloak>Menyiapkan simulasi...</span>
                                </button>
                                <div class="text-[11px] text-[#71717A]">Tanpa daftar · Langsung masuk pakai nomor WA</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Copy CTA (Desktop) --}}
                <div class="hidden lg:block lg:col-span-3 text-white space-y-5">
                    <p class="text-sm leading-relaxed text-white/95">
                        Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim. Hitung modal HPP, penjualan harian, sampai arus kas warung dalam satu aplikasi.
                    </p>
                    <button type="button" @click="submitDemo()" class="px-6 h-12 rounded-full bg-white text-[#C2410C] font-bold text-sm shadow-sm hover:bg-[#FFF7ED] transition cursor-pointer">
                        Masuk Pakai WhatsApp
                    </button>
                    <div class="text-xs text-white/80">Tanpa form daftar · Data usaha dilengkapi di Profil</div>
                    <div class="pt-6 text-xs text-white/90 space-y-1 border-t border-white/20">
                        <div class="font-bold">4 Menu Utama:</div>
                        <div>Hitung Cepat · Tambah Produk & HPP · Penjualan & Refund · Arus Kas Detail</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 01: Menu Dalam Rinciin + Showcase --}}
    <section class="bg-[#FFFFFF] py-14 lg:py-24 border-b border-[#E4E4E7]">
        <div class="max-w-7xl mx-auto px-4 lg:px-8">
            <div class="text-center max-w-2xl mx-auto space-y-3 mb-12">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">HPP, Penjualan & Arus Kas</span>
                <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-[#18181B]">
                    Masih kira-kira untung harian? Cek modal HPP, penjualan, refund, dan kas dalam satu aplikasi.
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-3 space-y-3 text-sm text-[#52525B]">
                    <div class="text-xs font-bold text-[#EA580C]">Selain Hitung Cepat</div>
                    <p class="leading-relaxed">
                        Pecah rincian bahan dan kemasan di menu HPP, pantau porsi terjual plus kartu refund terpisah, sampai rekap arus kas per Kg, Tabung, atau Porsi.
                    </p>
                </div>

                <div class="lg:col-span-6 flex justify-center">
                    <div class="w-full max-w-sm rounded-[36px] border-8 border-[#18181B]/10 bg-white shadow-xl p-5 space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-[#18181B]">Penjualan & Kas</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] font-semibold">Sinkron Harian</span>
                        </div>
                        <div class="rinciin-orange-card rounded-2xl p-4 text-white grid grid-cols-2 gap-3">
                            <div>
                                <div class="text-[10px] uppercase opacity-80">Terjual Hari Ini</div>
                                <div class="text-xl font-extrabold tabular-nums">40 Porsi</div>
                            </div>
                            <div class="text-right">
                                <div class="text-[10px] uppercase opacity-80">Pendapatan Bersih</div>
                                <div class="text-xl font-extrabold tabular-nums">+Rp 137.500</div>
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-[#18181B]">Ayam Geprek Sambal Matah</div>
                                <div class="text-[#71717A]">25 porsi · Offline Rp 20.000</div>
                            </div>
                            <span class="font-bold tabular-nums text-[#C2410C]">+Rp 150.000</span>
                        </div>
                        <div class="p-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-[#DC2626]">Produk Direfund</div>
                                <div class="text-[#991B1B]">Budi Santoso · #ORD-241202-08</div>
                            </div>
                            <span class="font-bold tabular-nums text-[#DC2626]">-Rp 20.000</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-[#E4E4E7] space-y-1">
                            <div class="text-[10px] uppercase font-bold text-[#71717A]">Saldo Kas Akhir Hari Ini</div>
                            <div class="text-lg font-extrabold tabular-nums text-[#18181B]">Rp 637.500</div>
                            <div class="text-[11px] text-[#71717A]">Catat Kg, Ons, Gram, Tabung, Porsi</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-xs font-semibold text-[#DC2626]">
                            Alarm Boncos: Nasi Goreng Rugi Rp 1.500/porsi
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-3 flex flex-col gap-3">
                    <div class="p-4 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] text-xs font-semibold text-[#DC2626]">
                        Deteksi Otomatis Alarm Boncos saat Modal HPP melebihi Harga Warung
                    </div>
                    <div class="p-4 rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] text-xs font-semibold text-[#C2410C]">
                        + Input Arus Kas per 13 Satuan Pokok Warung & Lainnya
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 02: Laptop Web Dashboard Showcase --}}
    <section class="bg-[#FAFAFA] py-14 lg:py-24 border-b border-[#E4E4E7]">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-5 space-y-6">
                <div class="text-xs font-bold uppercase tracking-wider text-[#EA580C]">02 / Web Desktop & Laptop</div>
                <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-[#18181B]">
                    Kelola dapur dan kas lebih lega di layar laptop.
                </h2>
                <p class="text-sm text-[#52525B] leading-relaxed">
                    Satu akun WhatsApp untuk HP kasir maupun web desktop. Pantau HPP bahan, order direfund, dan buku kas warung dalam tampilan penuh.
                </p>

                <div class="divide-y divide-[#E4E4E7] border-y border-[#E4E4E7]">
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-bold text-[#EA580C]">01</span>
                        <div>
                            <div class="font-bold text-sm text-[#18181B]">Hitung Cepat 4 Platform</div>
                            <div class="text-xs text-[#71717A]">ShopeeFood, GrabFood, GoFood, Maxim otomatis.</div>
                        </div>
                    </div>
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-bold text-[#EA580C]">02</span>
                        <div>
                            <div class="font-bold text-sm text-[#18181B]">Produk & Rincian HPP</div>
                            <div class="text-xs text-[#71717A]">Pecah bahan + kemasan dengan Alarm Boncos.</div>
                        </div>
                    </div>
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-bold text-[#EA580C]">03</span>
                        <div>
                            <div class="font-bold text-sm text-[#18181B]">Penjualan & Daftar Refund</div>
                            <div class="text-xs text-[#71717A]">Pisahkan omzet bersih & pesanan direfund.</div>
                        </div>
                    </div>
                    <div class="py-3 flex gap-3">
                        <span class="text-xs font-bold text-[#EA580C]">04</span>
                        <div>
                            <div class="font-bold text-sm text-[#18181B]">Arus Kas per Qty & Satuan</div>
                            <div class="text-xs text-[#71717A]">Catat Kg, Ons, Gram, Tabung, Dus & Porsi.</div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center h-12 px-6 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold transition">
                        Masuk via WhatsApp
                    </a>
                    <span class="text-xs text-[#71717A]">Tanpa form daftar manual</span>
                </div>
            </div>

            <div class="lg:col-span-7">
                {{-- Laptop Mockup Preview --}}
                <div class="rounded-3xl border border-[#E4E4E7] bg-white shadow-2xl overflow-hidden">
                    <div class="bg-[#F4F4F5] px-4 py-2.5 border-b border-[#E4E4E7] flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#E4E4E7]"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-[#E4E4E7]"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-[#E4E4E7]"></span>
                        </div>
                        <span class="text-[11px] font-medium text-[#71717A] bg-white px-4 py-0.5 rounded-full border border-[#E4E4E7]">rinciin.com/app</span>
                        <span class="text-[11px] font-semibold text-[#C2410C]">Sinkron Aktif</span>
                    </div>
                    <div class="p-4 grid grid-cols-12 gap-3 bg-[#FFF7ED]">
                        <div class="col-span-4 sm:col-span-3 p-2.5 space-y-2 text-xs">
                            <div class="font-bold text-[#18181B]">Warung Bu Sari</div>
                            <div class="px-2.5 py-1.5 rounded-lg bg-[#EA580C] text-white font-semibold">Hitung Cepat</div>
                            <div class="px-2.5 py-1.5 text-[#52525B]">Produk &amp; HPP</div>
                            <div class="px-2.5 py-1.5 text-[#52525B]">Penjualan</div>
                            <div class="px-2.5 py-1.5 text-[#52525B]">Arus Kas</div>
                        </div>
                        <div class="col-span-8 sm:col-span-9 bg-white rounded-2xl border border-[#E4E4E7] p-4 space-y-3 shadow-xs">
                            <div class="rinciin-orange-card rounded-2xl p-4 text-white grid grid-cols-3 gap-2">
                                <div>
                                    <div class="text-[10px] opacity-80">HARGA SHOPEEFOOD</div>
                                    <div class="text-lg font-extrabold tabular-nums">Rp 28.500</div>
                                </div>
                                <div>
                                    <div class="text-[10px] opacity-80">UNTUNG / PORSI</div>
                                    <div class="text-lg font-extrabold tabular-nums">+Rp 6.200</div>
                                </div>
                                <div>
                                    <div class="text-[10px] opacity-80">SALDO KAS</div>
                                    <div class="text-lg font-extrabold tabular-nums">Rp 637.500</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-3 space-y-2">
                                    <div class="font-bold text-[#18181B]">Rincian HPP &amp; Margin</div>
                                    <div class="p-2 rounded-xl bg-white border border-[#E4E4E7] flex justify-between">
                                        <span>Ayam Geprek</span>
                                        <span class="font-bold text-[#C2410C]">+Rp 6.000</span>
                                    </div>
                                    <div class="p-2 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] font-semibold">
                                        Alarm Boncos: Nasi Goreng -Rp 1.500
                                    </div>
                                </div>
                                <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-3 space-y-2">
                                    <div class="font-bold text-[#18181B]">Penjualan, Refund &amp; Kas</div>
                                    <div class="flex justify-between text-[#15803D]"><span>40 Porsi Terjual</span><span class="font-bold">+Rp 680.000</span></div>
                                    <div class="flex justify-between text-[#DC2626]"><span>Refund Budi</span><span class="font-bold">-Rp 20.000</span></div>
                                    <div class="flex justify-between text-[#DC2626]"><span>Belanja Ayam 5 Kg</span><span class="font-bold">-Rp 150.000</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Pre-Footer Conversion Box --}}
    <section class="bg-[#FFFFFF] py-12 lg:py-16">
        <div class="max-w-7xl mx-auto px-4 lg:px-8">
            <div class="rounded-3xl bg-[#FFF7ED] border border-[#FED7AA] p-6 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#EA580C]">Mulai Operasional Lebih Terukur</div>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-[#18181B]">Siap rapikan harga jual dan arus kas usaha F&B?</h3>
                    <p class="text-sm text-[#52525B]">Langsung masuk cukup pakai nomor WhatsApp Anda. Nama dan profil usaha dilengkapi belakangan di Profil Setting.</p>
                </div>
                <a href="{{ route('login') }}" class="shrink-0 h-12 px-7 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-sm inline-flex items-center justify-center transition">
                    Masuk Pakai WhatsApp
                </a>
            </div>
        </div>
    </section>

    {{-- 5-Column Enterprise Light Footer (ZERO prices, ZERO other brands) --}}
    <footer class="bg-[#FFFFFF] border-t border-[#E4E4E7]">
        <div class="max-w-7xl mx-auto px-4 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-8 text-sm">
            <div class="lg:col-span-1 space-y-3">
                <div class="flex items-center gap-2">
                    <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-8 h-8">
                    <span class="font-extrabold text-base text-[#18181B]">Rinciin</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] font-semibold">rinciin.com</span>
                </div>
                <p class="text-xs text-[#52525B] leading-relaxed">Platform kalkulator harga jual delivery, kontrol HPP per bahan & kemasan, pencatatan refund, serta arus kas harian untuk pelaku usaha kuliner di Indonesia.</p>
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
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Produk & Rincian HPP</a></li>
                    <li><a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="hover:text-[#EA580C]">Deteksi Alarm Boncos</a></li>
                    <li><a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="hover:text-[#EA580C]">Penjualan & Refund</a></li>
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
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Alur & Akses</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.show', 'demo-kalkulator-blur') }}" class="hover:text-[#EA580C]">Demo Kalkulator Blur</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Masuk Nomor WhatsApp</a></li>
                    <li><a href="{{ route('docs.show', 'masuk-via-whatsapp') }}" class="hover:text-[#EA580C]">Masuk Langsung Tanpa OTP</a></li>
                    <li><a href="{{ route('docs.show', 'multi-profil-dan-pengaturan') }}" class="hover:text-[#EA580C]">Multi-Profil Usaha</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#EA580C]">Tampilan Web Desktop</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#18181B] mb-3">Tata Kelola & Dukungan</h4>
                <ul class="space-y-2 text-[#52525B] text-xs">
                    <li><a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Panduan & Docs Lengkap</a></li>
                    <li><a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Pusat Bantuan</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat & Ketentuan</a></li>
                    <li class="pt-1">
                        <a href="{{ route('system.status') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-semibold">
                            <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span> Sistem Operasional Normal
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-[#E4E4E7] py-5 px-4 lg:px-8 max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#71717A]">
            <span>&copy; {{ date('Y') }} Rinciin · rinciin.com · Kalkulator Harga Jual & Kas Operasional F&B</span>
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
            productName: initial.productName,
            hppIdr: initial.hppIdr,
            offlineIdr: initial.offlineIdr,
            platformCode: initial.platformCode,
            campaignIds: initial.campaignIds,
            mandatoryIds: initial.mandatoryIds,
            loading: false,
            async submitDemo() {
                this.loading = true;
                try {
                    const selected = Array.from(new Set([...this.mandatoryIds, ...this.campaignIds.map(Number)]));
                    const res = await fetch('{{ route('landing.demo') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            product_name: this.productName || 'Ayam Geprek Sambal Matah',
                            hpp_idr: Math.max(0, parseInt(this.hppIdr || 0, 10)),
                            offline_idr: Math.max(500, parseInt(this.offlineIdr || 20000, 10)),
                            platform_code: this.platformCode,
                            campaign_ids: selected,
                        }),
                    });
                    const json = await res.json();
                    window.location.href = json.login_url || '{{ route('login') }}';
                } catch (e) {
                    window.location.href = '{{ route('login') }}';
                } finally {
                    this.loading = false;
                }
            }
        };
    }
    </script>
</x-layouts.public>
