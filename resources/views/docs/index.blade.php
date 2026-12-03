@php
    $docsSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => 'Dokumentasi Lengkap Rinciin',
        'url' => route('docs.index'),
        'inLanguage' => 'id-ID',
    ];
@endphp
<x-layouts.docs title="Dokumentasi Lengkap Rinciin - Panduan 4 Menu F&B" :grouped="$grouped" :schema="$docsSchema">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Left Sidebar Desktop --}}
        <aside class="hidden lg:block lg:col-span-3 space-y-5">
            <div class="p-4 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] space-y-2">
                <div class="font-bold text-sm text-[#18181B]">Panduan 4 Menu Rinciin</div>
                <p class="text-xs text-[#C2410C]">Hitung Cepat, HPP & Arus Kas tanpa angka persen.</p>
            </div>
            @include('docs.partials.sidebar-links', ['grouped' => $grouped, 'activeSlug' => ''])
        </aside>

        {{-- Center Content --}}
        <div class="lg:col-span-9 space-y-8">
            <div class="rounded-3xl bg-white border border-[#FED7AA] p-6 sm:p-8 space-y-4">
                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-[#18181B]">Dokumentasi Lengkap Rinciin</h1>
                <p class="text-sm sm:text-base text-[#52525B] max-w-2xl">
                    Panduan lengkap pemakaian 4 menu Rinciin untuk pedagang F&B: Hitung Cepat 4 platform, Rincian HPP tanpa persen, Penjualan & Refund harian, sampai Arus Kas per satuan.
                </p>

                <button type="button" @click="openModal()"
                        class="w-full max-w-xl h-12 px-4 rounded-2xl border border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#EA580C] flex items-center justify-between text-sm text-[#71717A] transition">
                    <span class="flex items-center gap-2.5 truncate">
                        <svg class="w-4 h-4 text-[#EA580C] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                        Cari panduan (mis: Hitung Cepat, Alarm Boncos, Refund, Arus Kas)...
                    </span>
                    <kbd class="hidden sm:inline px-2 py-0.5 text-xs font-mono bg-white border border-[#E4E4E7] rounded">Ctrl + K</kbd>
                </button>

                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Hitung Cepat</a>
                    <a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#FAFAFA] text-[#52525B] border border-[#E4E4E7] hover:border-[#EA580C]">Produk & HPP</a>
                    <a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#FAFAFA] text-[#52525B] border border-[#E4E4E7] hover:border-[#EA580C]">Penjualan & Kas</a>
                    <a href="{{ route('legal.privacy') }}" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#FAFAFA] text-[#52525B] border border-[#E4E4E7] hover:border-[#EA580C]">Privasi & Syarat</a>
                </div>
            </div>

            {{-- 4 Quick Topic Cards --}}
            <div class="space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider text-[#71717A]">Langkah Cepat & Topik Utama</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('docs.show', 'masuk-via-whatsapp') }}" class="bg-white rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] p-5 flex flex-col justify-between gap-4 transition">
                        <div class="space-y-2">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C]">Tanpa Daftar</span>
                            <h2 class="font-bold text-base text-[#18181B]">Masuk WhatsApp</h2>
                            <p class="text-xs text-[#52525B]">Cukup nomor WA aktif. Data usaha dilengkapi belakangan di Profil.</p>
                        </div>
                        <span class="text-xs font-bold text-[#EA580C]">Buka Panduan -></span>
                    </a>
                    <a href="{{ route('docs.show', 'hitung-cepat-4-platform') }}" class="bg-white rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] p-5 flex flex-col justify-between gap-4 transition">
                        <div class="space-y-2">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C]">4 Platform</span>
                            <h2 class="font-bold text-base text-[#18181B]">Hitung Cepat</h2>
                            <p class="text-xs text-[#52525B]">Pilih ShopeeFood, GrabFood, GoFood, atau Maxim lalu centang promo.</p>
                        </div>
                        <span class="text-xs font-bold text-[#EA580C]">Buka Panduan -></span>
                    </a>
                    <a href="{{ route('docs.show', 'produk-dan-rincian-hpp') }}" class="bg-white rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] p-5 flex flex-col justify-between gap-4 transition">
                        <div class="space-y-2">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EA580C] text-white">Wajib Pro</span>
                            <h2 class="font-bold text-base text-[#18181B]">Produk & HPP</h2>
                            <p class="text-xs text-[#52525B]">Pecah bahan baku & kemasan agar Alarm Boncos mendeteksi rugi.</p>
                        </div>
                        <span class="text-xs font-bold text-[#EA580C]">Buka Panduan -></span>
                    </a>
                    <a href="{{ route('docs.show', 'penjualan-dan-refund') }}" class="bg-white rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] p-5 flex flex-col justify-between gap-4 transition">
                        <div class="space-y-2">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C]">Harian</span>
                            <h2 class="font-bold text-base text-[#18181B]">Penjualan & Kas</h2>
                            <p class="text-xs text-[#52525B]">Catat porsi laku, order direfund, dan belanja per Kg atau Tabung.</p>
                        </div>
                        <span class="text-xs font-bold text-[#EA580C]">Buka Panduan -></span>
                    </a>
                </div>
            </div>

            {{-- 4 Menu Utama --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-[#18181B]">4 Menu Utama Rinciin</h2>
                    <span class="text-xs text-[#71717A]">{{ ($grouped['menu'] ?? collect())->count() }} artikel</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach (($grouped['menu'] ?? collect()) as $item)
                        <a href="{{ route('docs.show', $item->slug) }}" class="bg-white rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] p-5 flex items-center justify-between gap-4 transition">
                            <div>
                                <div class="font-bold text-sm text-[#18181B]">{{ $item->title }}</div>
                                <div class="text-xs text-[#52525B] mt-1">{{ $item->summary }}</div>
                            </div>
                            <span class="w-8 h-8 rounded-full border border-[#E4E4E7] flex items-center justify-center text-[#EA580C] shrink-0">></span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Akun & Hukum --}}
            <div class="space-y-3">
                <h2 class="text-lg font-extrabold text-[#18181B]">Akun WhatsApp & Dokumen Hukum</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach (($grouped['mulai'] ?? collect())->merge($grouped['akun'] ?? collect()) as $item)
                        <a href="{{ route('docs.show', $item->slug) }}" class="bg-white rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] p-5 flex items-center justify-between gap-4 transition">
                            <div>
                                <div class="font-bold text-sm text-[#18181B]">{{ $item->title }}</div>
                                <div class="text-xs text-[#52525B] mt-1">{{ $item->summary }}</div>
                            </div>
                            <span class="w-8 h-8 rounded-full border border-[#E4E4E7] flex items-center justify-center text-[#EA580C] shrink-0">></span>
                        </a>
                    @endforeach
                    <a href="{{ route('legal.privacy') }}" class="bg-white rounded-2xl border border-[#FED7AA] hover:border-[#EA580C] p-5 flex items-center justify-between gap-4 transition">
                        <div>
                            <div class="font-bold text-sm text-[#C2410C]">Kebijakan Privasi</div>
                            <div class="text-xs text-[#52525B] mt-1">Pengumpulan data, enkripsi, hak akses UU PDP, dan retensi data usaha.</div>
                        </div>
                        <span class="w-8 h-8 rounded-full border border-[#FED7AA] flex items-center justify-center text-[#EA580C] shrink-0">></span>
                    </a>
                    <a href="{{ route('legal.terms') }}" class="bg-white rounded-2xl border border-[#FED7AA] hover:border-[#EA580C] p-5 flex items-center justify-between gap-4 transition">
                        <div>
                            <div class="font-bold text-sm text-[#C2410C]">Syarat & Ketentuan</div>
                            <div class="text-xs text-[#52525B] mt-1">Aturan akun WhatsApp, langganan QRIS, tanggung jawab hitungan, & hukum RI.</div>
                        </div>
                        <span class="w-8 h-8 rounded-full border border-[#FED7AA] flex items-center justify-center text-[#EA580C] shrink-0">></span>
                    </a>
                </div>
            </div>

            {{-- Contoh Hitungan Rupiah Tanpa Persen --}}
            <div class="rounded-3xl bg-white border border-[#E4E4E7] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">CONTOH HITUNGAN RUPIAH</span>
                        <span class="text-xs sm:text-sm font-bold text-[#18181B]">Ayam Geprek Sambal Matah · ShopeeFood (Potongan Wajib + Voucher Standar)</span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]">Tanpa Persen</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7]">
                        <div class="text-[11px] font-bold text-[#71717A]">1. MODAL HPP PER PORSI</div>
                        <div class="text-xl font-extrabold tabular-nums mt-1">Rp 14.000</div>
                        <div class="text-xs text-[#52525B] mt-1">Bahan Rp 12.000 + Kemasan Rp 2.000</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7]">
                        <div class="text-[11px] font-bold text-[#71717A]">2. TARGET MASUK KANTONG</div>
                        <div class="text-xl font-extrabold tabular-nums mt-1">Rp 20.200</div>
                        <div class="text-xs text-[#52525B] mt-1">Menyamai harga jual offline warung</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7]">
                        <div class="text-[11px] font-bold text-[#71717A]">3. HARGA JUAL SHOPEEFOOD</div>
                        <div class="text-xl font-extrabold tabular-nums mt-1">Rp 28.500</div>
                        <div class="text-xs text-[#52525B] mt-1">Potongan Rp 6.300 + Voucher Rp 2.000</div>
                    </div>
                    <div class="p-4 rounded-2xl rinciin-orange-card text-white">
                        <div class="text-[11px] font-bold opacity-85">4. UNTUNG BERSIH / PORSI</div>
                        <div class="text-xl font-extrabold tabular-nums mt-1">+Rp 6.200</div>
                        <div class="text-xs opacity-90 mt-1">Aman Untung · Tidak memicu Boncos</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.docs>
