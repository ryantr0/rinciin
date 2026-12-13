@php
    $isLoggedIn = ($inApp ?? false) || auth()->check();
    $loginUrl = route('login');

    $chapters = [
        [
            'id' => 'bab-1',
            'num' => '1',
            'tab' => 'Akses Website',
            'title' => 'Akses Website Rinciin',
            'ctaLabel' => $isLoggedIn ? 'Buka Hitung Cepat' : 'Buka Halaman Login',
            'ctaUrl' => $isLoggedIn ? route('app.calculator.index') : $loginUrl,
            'steps' => [
                [
                    'num' => 1,
                    'text' => 'Membuka website',
                    'linkText' => 'https://rinciin.com',
                    'linkUrl' => route('landing'),
                    'images' => [
                        ['file' => 'image17.png', 'alt' => 'Tampilan website Rinciin', 'eager' => true],
                    ],
                ],
                [
                    'num' => 2,
                    'text' => 'Memilih menu Login.',
                    'images' => [
                        ['file' => 'image15.jpg', 'alt' => 'Tombol Login di header website Rinciin'],
                    ],
                ],
                [
                    'num' => 3,
                    'text' => 'Masukkan No WhatsApp',
                    'images' => [
                        ['file' => 'image30.jpg', 'alt' => 'Form masuk dengan nomor WhatsApp'],
                    ],
                ],
                [
                    'num' => 4,
                    'text' => 'Mengikuti proses masuk ke akun.',
                ],
            ],
        ],
        [
            'id' => 'bab-2',
            'num' => '2',
            'tab' => 'Profil Usaha',
            'title' => 'Pengaturan Profil Usaha',
            'ctaLabel' => 'Buka Setting & Profil',
            'ctaUrl' => $isLoggedIn ? route('app.profile.edit') : $loginUrl,
            'steps' => [
                [
                    'num' => 1,
                    'text' => 'Membuka menu Profil & Pengaturan Akun.',
                    'images' => [
                        ['file' => 'image24.jpg', 'alt' => 'Halaman Profil & Pengaturan Akun'],
                    ],
                ],
                [
                    'num' => 2,
                    'text' => 'Mengisi informasi nama usaha.',
                    'images' => [
                        ['file' => 'image3.jpg', 'alt' => 'Tombol Tambah Profil Usaha'],
                    ],
                ],
                [
                    'num' => 3,
                    'text' => 'Mengatur profil usaha.',
                    'note' => '*contoh',
                    'images' => [
                        ['file' => 'image10.jpg', 'alt' => 'Contoh pengisian profil usaha bagian atas'],
                        ['file' => 'image14.jpg', 'alt' => 'Contoh pengisian profil usaha bagian bawah'],
                    ],
                ],
                [
                    'num' => 4,
                    'text' => 'Menyimpan informasi.',
                    'images' => [
                        ['file' => 'image39.jpg', 'alt' => 'Tombol Buat & Aktifkan Usaha Ini'],
                    ],
                ],
            ],
        ],
        [
            'id' => 'bab-3',
            'num' => '3',
            'tab' => 'Produk & HPP',
            'title' => 'Pengelolaan Produk dan HPP',
            'ctaLabel' => 'Buka Tambah Menu',
            'ctaUrl' => $isLoggedIn ? route('app.products.index') : $loginUrl,
            'steps' => [
                [
                    'num' => 1,
                    'text' => 'Membuka menu Tambah Menu (Produk).',
                    'images' => [
                        ['file' => 'image37.jpg', 'alt' => 'Halaman Tambah Menu'],
                    ],
                ],
                [
                    'num' => 2,
                    'text' => 'Mengisi Nama menu, Kategori, Harga offline, dan Modal HPP per Porsi (Opsional).',
                    'note' => '*contoh',
                    'images' => [
                        ['file' => 'image1.jpg', 'alt' => 'Contoh pengisian data menu baru'],
                    ],
                ],
                [
                    'num' => 3,
                    'text' => 'Lalu Simpan Menu.',
                    'images' => [
                        ['file' => 'image25.jpg', 'alt' => 'Tombol Simpan Menu'],
                    ],
                ],
                [
                    'num' => 4,
                    'text' => 'Klik menu tersimpan.',
                    'images' => [
                        ['file' => 'image33.jpg', 'alt' => 'Daftar Menu Tersimpan'],
                    ],
                ],
                [
                    'num' => 5,
                    'text' => 'Lalu atur rincian HPP.',
                    'images' => [
                        ['file' => 'image11.jpg', 'alt' => 'Halaman Detail Menu & tombol Atur Rincian HPP'],
                    ],
                ],
                [
                    'num' => 6,
                    'text' => 'Isi rincian bahan per porsi serta kemasan & bungkus.',
                    'note' => '*contoh',
                    'images' => [
                        ['file' => 'image8.png', 'alt' => 'Form Rincian HPP Lengkap kosong'],
                        ['file' => 'image29.jpg', 'alt' => 'Contoh isi Rincian Bahan per Porsi'],
                        ['file' => 'image34.jpg', 'alt' => 'Contoh isi Kemasan & Bungkus'],
                    ],
                ],
                [
                    'num' => 7,
                    'text' => 'Hasil akan muncul lalu klik Simpan.',
                    'images' => [
                        ['file' => 'image6.jpg', 'alt' => 'Ringkasan Total Modal HPP & tombol Simpan Rincian HPP'],
                    ],
                ],
            ],
        ],
        [
            'id' => 'bab-4',
            'num' => '4',
            'tab' => 'Harga Jual',
            'title' => 'Perhitungan Harga Jual Online',
            'ctaLabel' => 'Buka Hitung Cepat',
            'ctaUrl' => $isLoggedIn ? route('app.calculator.index') : $loginUrl,
            'steps' => [
                [
                    'num' => 1,
                    'text' => 'Membuka menu Hitung Cepat.',
                    'images' => [
                        ['file' => 'image13.jpg', 'alt' => 'Halaman Hitung Cepat Harga Jual'],
                    ],
                ],
                [
                    'num' => 2,
                    'text' => 'Memilih produk yang ingin dihitung.',
                    'images' => [
                        ['file' => 'image22.jpg', 'alt' => 'Memilih toko dan menu pada Hitung Cepat'],
                    ],
                ],
                [
                    'num' => 3,
                    'text' => 'Memilih platform delivery:',
                    'subItems' => ['a. ShopeeFood', 'b. GrabFood', 'c. GoFood', 'd. Maxim Food'],
                    'note' => '*contoh',
                    'images' => [
                        ['file' => 'image12.jpg', 'alt' => 'Pilihan platform delivery'],
                    ],
                ],
                [
                    'num' => 4,
                    'text' => 'Memasukkan informasi campaign, voucher, atau promo yang diikuti.',
                    'images' => [
                        ['file' => 'image20.jpg', 'alt' => 'Daftar campaign, voucher, dan promo platform'],
                    ],
                ],
                [
                    'num' => 5,
                    'text' => 'Memasukkan promo atau biaya layanan tambahan apabila ada.',
                ],
                [
                    'num' => 6,
                    'text' => 'Memilih tombol Buatkan Estimasi Harga Jual.',
                    'images' => [
                        ['file' => 'image35.jpg', 'alt' => 'Promo tambahan opsional dan tombol Buatkan Estimasi Harga Jual'],
                    ],
                ],
                [
                    'num' => 7,
                    'text' => 'Lalu hasil Estimasi Harga Jual akan muncul.',
                    'images' => [
                        ['file' => 'image28.jpg', 'alt' => 'Ringkasan hasil Estimasi Harga Jual'],
                        ['file' => 'image9.jpg', 'alt' => 'Rincian lengkap potongan platform dan estimasi untung bersih'],
                    ],
                ],
            ],
        ],
        [
            'id' => 'bab-5',
            'num' => '5',
            'tab' => 'Penjualan & Refund',
            'title' => 'Pencatatan Penjualan dan Refund',
            'ctaLabel' => 'Buka Penjualan',
            'ctaUrl' => $isLoggedIn ? route('app.sales.index') : $loginUrl,
            'steps' => [
                [
                    'num' => 1,
                    'text' => 'Membuka menu Penjualan.',
                    'images' => [
                        ['file' => 'image18.jpg', 'alt' => 'Halaman Penjualan & Pendapatan Harian'],
                    ],
                ],
                [
                    'num' => 2,
                    'text' => 'Memilih produk yang terjual dan memasukkan jumlah produk yang terjual.',
                    'images' => [
                        ['file' => 'image16.jpg', 'alt' => 'Form Catat Terjual memilih toko dan menu'],
                    ],
                ],
                [
                    'num' => 3,
                    'text' => 'Memilih channel penjualan (offline atau online).',
                    'images' => [
                        ['file' => 'image4.jpg', 'alt' => 'Pilihan platform penjualan & tombol Simpan Menu Terjual'],
                    ],
                ],
                [
                    'num' => 4,
                    'text' => 'Menyimpan data penjualan.',
                    'images' => [
                        ['file' => 'image19.jpg', 'alt' => 'Rekap ringkasan omzet terjual berhasil dicatat'],
                        ['file' => 'image23.jpg', 'alt' => 'Rincian Pendapatan per Platform & Catatan Omzet Terjual'],
                    ],
                ],
                [
                    'num' => 5,
                    'text' => 'Membuka menu Refund apabila terdapat pesanan yang dikembalikan.',
                    'images' => [
                        ['file' => 'image2.jpg', 'alt' => 'Tombol Tambah Terjual / Refund'],
                    ],
                ],
                [
                    'num' => 6,
                    'text' => 'Memasukkan informasi pesanan yang direfund.',
                    'images' => [
                        ['file' => 'image36.jpg', 'alt' => 'Form Menu Direfund bagian atas'],
                        ['file' => 'image32.jpg', 'alt' => 'Form Menu Direfund platform, nominal, & Simpan Produk Direfund'],
                    ],
                ],
                [
                    'num' => 7,
                    'text' => 'Melihat rekap penjualan dan refund.',
                    'images' => [
                        ['file' => 'image26.jpg', 'alt' => 'Rekap Catatan Omzet Terjual dan Menu Direfund'],
                    ],
                ],
            ],
        ],
        [
            'id' => 'bab-6',
            'num' => '6',
            'tab' => 'Arus Kas',
            'title' => 'Pengelolaan Arus Kas',
            'ctaLabel' => 'Buka Arus Kas',
            'ctaUrl' => $isLoggedIn ? route('app.cashflow.index') : $loginUrl,
            'steps' => [
                [
                    'num' => 1,
                    'text' => 'Membuka menu Arus Kas.',
                    'images' => [
                        ['file' => 'image38.jpg', 'alt' => 'Halaman Arus Kas Harian'],
                    ],
                ],
                [
                    'num' => 2,
                    'text' => 'Menambahkan pemasukan.',
                    'images' => [
                        ['file' => 'image21.jpg', 'alt' => 'Form Input Arus Kas Uang Masuk bagian atas'],
                    ],
                ],
                [
                    'num' => 3,
                    'text' => 'Mengisi keterangan dan nominal pemasukan.',
                    'images' => [
                        ['file' => 'image5.jpg', 'alt' => 'Mengisi keterangan & nominal pemasukan'],
                    ],
                ],
                [
                    'num' => 4,
                    'text' => 'Menyimpan transaksi.',
                ],
                [
                    'num' => 5,
                    'text' => 'Menambahkan transaksi pengeluaran.',
                    'images' => [
                        ['file' => 'image31.jpg', 'alt' => 'Form Input Arus Kas Uang Keluar bagian atas'],
                    ],
                ],
                [
                    'num' => 6,
                    'text' => 'Mengisi keterangan dan nominal pengeluaran.',
                    'images' => [
                        ['file' => 'image27.jpg', 'alt' => 'Mengisi keterangan & nominal pengeluaran'],
                    ],
                ],
                [
                    'num' => 7,
                    'text' => 'Menyimpan transaksi.',
                ],
                [
                    'num' => 8,
                    'text' => 'Melihat saldo dan rekap arus kas.',
                    'images' => [
                        ['file' => 'image7.jpg', 'alt' => 'Rekap Pemasukan Hari Ini & Pengeluaran Hari Ini di Arus Kas'],
                    ],
                ],
            ],
        ],
    ];
@endphp

<div class="space-y-5"
     x-data="{
         activeChapter: 'bab-1',
         jumpTo(id) {
             this.activeChapter = id;
             const el = document.getElementById(id);
             if (el) {
                 el.scrollIntoView({ behavior: 'smooth', block: 'start' });
             }
         }
     }">

    {{-- Header Panduan & Navigasi Bab --}}
    <section class="rinciin-orange-card rounded-3xl p-5 sm:p-7 text-white space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1.5 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/18 border border-white/25 text-[11px] font-medium tracking-wide uppercase">
                    Panduan Penggunaan Rinciin
                </span>
                <h2 class="text-xl sm:text-2xl font-medium tracking-tight leading-snug">
                    Tutorial Lengkap Rinciin
                </h2>
                <p class="text-xs sm:text-sm text-white/90 leading-relaxed">
                    Ikuti langkah-langkah penggunaan Rinciin berikut beserta tampilan aplikasinya, mulai dari buka website sampai rekap arus kas.
                </p>
            </div>

            <a href="{{ $isLoggedIn ? route('app.calculator.index') : $loginUrl }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-white text-[#C2410C] hover:bg-[#FFF7ED] text-xs sm:text-sm font-medium transition whitespace-nowrap shrink-0 shadow-xs">
                <span>{{ $isLoggedIn ? 'Buka Hitung Cepat' : 'Login Aplikasi' }}</span>
                <span>›</span>
            </a>
        </div>

        <div class="pt-2 border-t border-white/20 space-y-2">
            <div class="text-[11px] text-white/80">Pilih bagian tutorial:</div>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 sm:flex-wrap">
                @foreach ($chapters as $ch)
                    <a href="#{{ $ch['id'] }}"
                       @click.prevent="jumpTo('{{ $ch['id'] }}')"
                       :class="activeChapter === '{{ $ch['id'] }}' ? 'bg-white text-[#C2410C] border-white' : 'bg-white/15 text-white border-white/30 hover:bg-white/25'"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-medium transition whitespace-nowrap shrink-0">
                        <span class="tabular-nums">{{ $ch['num'] }}.</span>
                        <span>{{ $ch['tab'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Semua Bab & Screenshot Asli dari Dokumen Tutorial --}}
    @foreach ($chapters as $ch)
        <section id="{{ $ch['id'] }}" class="scroll-mt-24 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
                <div class="space-y-1">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] font-medium text-[#C2410C] tabular-nums">
                        Bagian {{ $ch['num'] }}
                    </span>
                    <h3 class="text-lg sm:text-xl font-medium text-[#18181B]">{{ $ch['title'] }}</h3>
                </div>
                <a href="{{ $ch['ctaUrl'] }}"
                   class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-[#FFF7ED] hover:bg-[#FFEDD5] border border-[#FED7AA] text-xs font-medium text-[#C2410C] transition shrink-0">
                    <span>{{ $ch['ctaLabel'] }}</span>
                    <span>›</span>
                </a>
            </div>

            <div class="space-y-6">
                @foreach ($ch['steps'] as $step)
                    <div class="space-y-3 {{ ! $loop->last ? 'pb-6 border-b border-[#E4E4E7]' : '' }}">
                        <div class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs font-medium flex items-center justify-center shrink-0 mt-0.5 tabular-nums">
                                {{ $step['num'] }}
                            </span>
                            <div class="space-y-1.5 min-w-0 flex-1">
                                <div class="text-sm sm:text-[15px] font-medium text-[#18181B] leading-relaxed">
                                    <span>{{ $step['text'] }}</span>
                                    @if (! empty($step['linkUrl']))
                                        <a href="{{ $step['linkUrl'] }}" class="text-[#EA580C] hover:underline break-all">{{ $step['linkText'] }}</a>.
                                    @endif
                                </div>

                                @if (! empty($step['subItems']))
                                    <ul class="pl-1 space-y-0.5 text-xs sm:text-sm text-[#52525B]">
                                        @foreach ($step['subItems'] as $sub)
                                            <li>{{ $sub }}</li>
                                        @endforeach
                                    </ul>
                                @endif

                                @if (! empty($step['note']))
                                    <div class="text-xs font-medium text-[#DC2626]">{{ $step['note'] }}</div>
                                @endif
                            </div>
                        </div>

                        @if (! empty($step['images']))
                            @php $imgCount = count($step['images']); @endphp
                            <div class="pl-0 sm:pl-9">
                                <div class="grid gap-3 {{ $imgCount >= 3 ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 max-w-4xl' : ($imgCount === 2 ? 'grid-cols-1 sm:grid-cols-2 max-w-2xl' : 'grid-cols-1 max-w-[360px]') }}">
                                    @foreach ($step['images'] as $img)
                                        <div class="rounded-2xl border border-[#E4E4E7] bg-white overflow-hidden shadow-2xs">
                                            <img src="{{ asset('images/tutorial/'.$img['file']) }}"
                                                 alt="{{ $img['alt'] }}"
                                                 class="w-full h-auto block">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Komunitas & Support WA --}}
    <section class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <h3 class="text-base font-medium text-[#18181B]">Masih Butuh Bantuan?</h3>
            <p class="text-xs text-[#52525B]">Gabung grup komunitas resmi Rinciin atau chat Support WhatsApp ({{ \App\Support\RinciinContact::supportWhatsappDisplay() }}).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ \App\Support\RinciinContact::communityWhatsappUrl() }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-medium transition">
                <span>Grup WA Komunitas</span>
            </a>
            @if (\App\Support\RinciinContact::communityFacebookUrl())
                <a href="{{ \App\Support\RinciinContact::communityFacebookUrl() }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] hover:border-[#FED7AA] text-xs font-medium text-[#18181B] transition">
                    <span>Grup Facebook</span>
                </a>
            @endif
            <a href="{{ route('support.index') }}"
               class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-xl bg-[#FFF7ED] hover:bg-[#FFEDD5] border border-[#FED7AA] text-xs font-medium text-[#C2410C] transition">
                <span>Pusat Bantuan</span>
            </a>
        </div>
    </section>
</div>
