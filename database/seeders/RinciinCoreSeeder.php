<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\CashflowUnit;
use App\Models\DocsArticle;
use App\Models\Platform;
use Illuminate\Database\Seeder;

class RinciinCoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPlatforms();
        $this->seedCampaigns();
        $this->seedUnits();
        $this->seedSettings();
        $this->seedDocsAndLegal();
    }

    private function seedPlatforms(): void
    {
        $rows = [
            [
                'code' => 'shopeefood',
                'name' => 'ShopeeFood',
                'commission_rate' => 0.2200,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-02',
                'audit_note' => 'Faktor potongan default mockup V1. Siap disesuaikan dengan statement payout resmi.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'grabfood',
                'name' => 'GrabFood',
                'commission_rate' => 0.2350,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-02',
                'audit_note' => 'Faktor potongan default mockup V1. Siap dicek berkala.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'gofood',
                'name' => 'GoFood',
                'commission_rate' => 0.2250,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-01',
                'audit_note' => 'Faktor potongan default mockup V1.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'maxim',
                'name' => 'Maxim Food',
                'commission_rate' => 0.1500,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-01',
                'audit_note' => 'Faktor potongan default mockup V1.',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($rows as $row) {
            Platform::query()->updateOrCreate(['code' => $row['code']], $row);
        }
    }

    private function seedCampaigns(): void
    {
        $rows = [
            [
                'code' => 'platform_mandatory',
                'platform_id' => null,
                'label' => 'Potongan Platform',
                'description' => 'Otomatis terkunci aktif di kalkulator merchant',
                'is_mandatory' => true,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'voucher_standar',
                'platform_id' => null,
                'label' => 'Subsidi Voucher Eksklusif Standar',
                'description' => 'Subsidi promo default Rp 2.000 per porsi',
                'is_mandatory' => false,
                'subsidy_idr' => 2000,
                'promo_rate' => 0.0000,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'voucher_premium',
                'platform_id' => null,
                'label' => 'Subsidi Voucher Eksklusif Premium+',
                'description' => 'Subsidi promo lanjutan Rp 4.000 per porsi',
                'is_mandatory' => false,
                'subsidy_idr' => 4000,
                'promo_rate' => 0.0000,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'flash_sale',
                'platform_id' => null,
                'label' => 'Flash Sale Menu',
                'description' => 'Simulasi batas aman harga diskon Rp 3.000',
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($rows as $row) {
            Campaign::query()->updateOrCreate(['code' => $row['code']], $row);
        }
    }

    private function seedUnits(): void
    {
        $coreUnits = [
            'Kg', 'Ons', 'Gram', 'Bungkus', 'Ikat', 'Liter',
            'Botol', 'Pcs', 'Pack', 'Dus', 'Tabung', 'Galon', 'Porsi',
        ];

        foreach ($coreUnits as $index => $unit) {
            CashflowUnit::query()->updateOrCreate(
                ['name' => $unit],
                ['is_core' => true, 'is_active' => true, 'sort_order' => $index + 1]
            );
        }
    }

    private function seedSettings(): void
    {
        $defaults = [
            'subscription_price_idr' => 12000,
            'free_calc_quota' => 2,
            'new_wa_registration_locked' => false,
            'active_qris_gateway' => config('services.qris.default_gateway', 'manual_static'),
            'demo_blur_config' => [
                'product_name' => 'Ayam Geprek Sambal Matah',
                'hpp_idr' => 14000,
                'offline_idr' => 20000,
                'platform' => 'shopeefood',
            ],
        ];

        foreach ($defaults as $key => $val) {
            if (AppSetting::query()->find($key) === null) {
                AppSetting::setValue($key, $val);
            }
        }
    }

    private function seedDocsAndLegal(): void
    {
        $articles = [
            [
                'slug' => 'masuk-via-whatsapp',
                'section' => 'mulai',
                'title' => 'Masuk Pakai Nomor WhatsApp',
                'summary' => 'Masuk langsung cukup dengan nomor WhatsApp aktif tanpa kode OTP, tanpa form daftar panjang, dan profil usaha otomatis.',
                'read_minutes' => 2,
                'sort_order' => 1,
                'body_markdown' => <<<'MD'
## 1. Tanpa Form Daftar Panjang & Tanpa OTP
Anda cukup memasukkan nomor telepon atau WhatsApp aktif yang terpasang di HP. Nomor baru langsung aktif dan masuk seketika tanpa perlu menunggu kode OTP, membuat username, atau mengingat password.

## 2. Profil Usaha Otomatis & Siap Pakai
Begitu masuk pertama kali, sistem otomatis menyiapkan profil usaha awal Anda tanpa produk contoh agar daftar menu tetap bersih dan siap diisi produk warung Anda sendiri.

## 3. Lengkapi Nama & Usaha Belakangan
Nama pemilik, email, dan nama warung bersifat opsional dan dapat dilengkapi kapan saja lewat tombol **Profil** di kanan atas header.
MD,
            ],
            [
                'slug' => 'demo-kalkulator-blur',
                'section' => 'mulai',
                'title' => 'Cara Pakai Demo Kalkulator Blur',
                'summary' => 'Coba simulasi harga di halaman depan sebelum masuk agar langsung melihat hasil terbuka sesudah masuk pakai nomor WhatsApp.',
                'read_minutes' => 2,
                'sort_order' => 2,
                'body_markdown' => <<<'MD'
## 1. Simulasi Langsung di Halaman Depan
Pilih menu contoh, platform pengantaran, dan promo yang biasa Anda pakai. Hasil simulasi akan ditahan di balik kartu kunci agar data tetap rapi.

## 2. Buka Hasil Penuh Tanpa Memotong Jatah Gratis
Setelah memasukkan nomor WhatsApp Anda, hasil simulasi tadi langsung terbuka penuh tanpa mengurangi jatah 2 kali hitung gratis Anda.
MD,
            ],
            [
                'slug' => 'hitung-cepat-4-platform',
                'section' => 'menu',
                'title' => 'Hitung Cepat 4 Platform',
                'summary' => 'Cara memilih produk, 1 platform tujuan, promo aktif, dan membaca uang bersih masuk kantong dalam Rupiah.',
                'read_minutes' => 4,
                'sort_order' => 3,
                'body_markdown' => <<<'MD'
## 1. Pilih Menu & 1 Platform Fokus
Pastikan menu sudah tersimpan dan berstatus aktif di Tambah Menu. Pada Menu 1 Hitung Cepat, pilih menu lalu cek harga warung di kolom sebelahnya, kemudian pilih tepat satu platform: ShopeeFood, GrabFood, GoFood, atau Maxim Food.

## 2. Centang Promo Sesuai Kebutuhan
Baris **Potongan Platform (Wajib)** selalu aktif agar perhitungan tidak menyesatkan. Anda bisa menambahkan centang pada Voucher Eksklusif Standar, Voucher Eksklusif Premium+, atau Flash Sale Menu sesuai promo yang diikuti warung.

## 3. Membaca Uang Bersih Masuk Kantong & Alarm Boncos
Semua angka tampil dalam Rupiah bulat tanpa tanda persen. Jika uang bersih masuk kantong lebih kecil dari modal HPP, kartu hasil langsung menyalakan peringatan merah **Alarm Boncos**.
MD,
            ],
            [
                'slug' => 'produk-dan-rincian-hpp',
                'section' => 'menu',
                'title' => 'Tambah Menu & Rincian HPP',
                'summary' => 'Membuat kategori menu sendiri dari awal, menyusun bahan per porsi dan kemasan lengkap dengan takaran & satuan, serta membaca Alarm Boncos.',
                'read_minutes' => 4,
                'sort_order' => 4,
                'body_markdown' => <<<'MD'
## 1. Tambah Kategori Dulu, Lalu Tambah Menu
Sebelum menyimpan menu baru, buat minimal 1 kategori menu usaha Anda terlebih dahulu. Setelah itu isi Nama Menu, pilih Kategori, dan masukkan Harga Offline di warung. Menu yang sedang habis atau tidak dijual sementara bisa dinonaktifkan pakai toggle tanpa dihapus.

## 2. Rincian Bahan per Porsi & Kemasan (Gratis 2x Simpan)
Buka tombol **Detail** pada daftar menu lalu pilih **Atur Rincian HPP** untuk mengisi **1. Rincian Bahan per Porsi** dan **2. Kemasan & Bungkus** lengkap dengan nama item, takaran serta satuan, dan biaya per porsi (atau tempel langsung dari catatan HP). Rincian HPP tidak memakai pilihan platform supaya modal warung tetap murni.

## 3. Deteksi Alarm Boncos Otomatis
Apabila total modal HPP lebih besar dari Harga Offline warung, menu langsung diberi tanda merah **Boncos** agar Anda bisa segera menyesuaikan harga atau takaran.
MD,
            ],
            [
                'slug' => 'penjualan-dan-refund',
                'section' => 'menu',
                'title' => 'Penjualan & Daftar Refund',
                'summary' => 'Mencatat omzet terjual harian, menu direfund per nomor order, serta pendapatan omzet harian setelah potongan operasional.',
                'read_minutes' => 4,
                'sort_order' => 5,
                'body_markdown' => <<<'MD'
## 1. Catat Porsi & Omzet Terjual Harian
Klik tombol **+ Tambah** atau isi formulir di Menu Penjualan, pilih menu dari daftar, lalu atur jumlah porsi terjual. Sistem mengunci nilai harga offline dan HPP pada saat dicatat sehingga perubahan resep di masa depan tidak merusak catatan hari ini.

## 2. Catat Menu Direfund & Potongan Operasional
Pesanan yang dibatalkan atau direfund dicatat melalui bagian **Menu Direfund** bersama transaksi harian dengan mengisi Nama Menu, Nama Customer, Nomor Order, dan Nominal Refund manual.

## 3. Pendapatan Omzet Harian Anti Dobel Potong
Pendapatan Omzet Harian menghitung Omzet Masuk dikurangi Modal HPP Terpakai, Total Refund, dan Biaya Operasional non-bahan dari Arus Kas.
MD,
            ],
            [
                'slug' => 'arus-kas-per-satuan',
                'section' => 'menu',
                'title' => 'Arus Kas per Qty & Satuan',
                'summary' => 'Mencatat uang masuk dan keluar harian memakai Kg, Ons, Gram, Tabung, Dus, Porsi hingga satuan manual.',
                'read_minutes' => 4,
                'sort_order' => 6,
                'body_markdown' => <<<'MD'
## 1. Saldo Kas Awal & Carry-Over Otomatis
Saldo Awal hari ini otomatis meneruskan Saldo Kas Akhir dari hari sebelumnya. Anda juga bisa mengetuk angka Saldo Awal apabila ingin menyesuaikan isi laci secara manual.

## 2. Pilih Jenis Transaksi, Platform & Keperluan
Pilih **(+) Uang Masuk** (ditandai warna hijau) atau **(-) Uang Keluar** (ditandai warna merah), lalu pilih platform atau sumber transaksi (`Offline / Warung`, `ShopeeFood`, `GrabFood`, `GoFood`, `Maxim Food`, atau `Umum / Lainnya`). Saat mencatat uang keluar, pilih apakah pengeluaran tersebut untuk **Operasional / Gas / Lainnya** atau **Belanja Bahan Baku / Stok** agar saldo uang laci akurat tanpa memotong laba dua kali di atas HPP per porsi.

## 3. 13 Satuan Terkunci + Lainnya & Unduh Rekap
Pilih satuan dari 13 satuan pokok warung (Kg, Ons, Gram, Bungkus, Ikat, Liter, Botol, Pcs, Pack, Dus, Tabung, Galon, Porsi) atau pilih **Lainnya** untuk mengetik satuan sendiri, lalu unduh rekap harian berbentuk PDF atau CSV.
MD,
            ],
            [
                'slug' => 'multi-profil-dan-pengaturan',
                'section' => 'akun',
                'title' => 'Multi-Profil & Pengaturan Setting',
                'summary' => 'Cara menambah cabang usaha, membuka menu Setting di navigasi bawah atau avatar atas, dan memperbarui data pemilik.',
                'read_minutes' => 3,
                'sort_order' => 7,
                'body_markdown' => <<<'MD'
## 1. Membuka Setting Profil Usaha
Anda bisa membuka halaman Setting profil dan cabang usaha langsung lewat tombol **Setting** di navigasi bawah maupun lewat ikon avatar profil di pojok kanan atas header.

## 2. Kelola Beberapa Usaha dalam Satu Nomor WA
Klik **+ Tambah Profil Usaha** untuk membuat cabang kedua atau usaha baru. Satu langganan aktif berlaku untuk seluruh profil usaha di akun WhatsApp Anda.
MD,
            ],
            [
                'slug' => 'langganan-dan-qris',
                'section' => 'akun',
                'title' => 'Uji Coba Gratis & Langganan QRIS',
                'summary' => 'Penjelasan kuota 2 kali hitung gratis, aktivasi paket tanpa batas Rp 12.000 per bulan via QRIS, dan konfirmasi manual.',
                'read_minutes' => 3,
                'sort_order' => 8,
                'body_markdown' => <<<'MD'
## 1. Uji Coba Gratis 2x di Setiap Fitur
Semua 4 menu utama terbuka langsung untuk dicoba. Akun baru dapat mencoba **2 kali Hitung Cepat, 2 kali simpan Rincian HPP, 2 kali catat Penjualan/Refund, dan 2 kali input Arus Kas** secara gratis, serta bebas mengelola daftar produk dasar.

## 2. Aktivasi Pro Rp 12.000 per Bulan via QRIS
Saat menekan klik/simpan ke-3 pada fitur yang kuota gratisnya habis, muncul halaman pembayaran QRIS Rp 12.000 untuk membuka akses penuh tanpa batas di semua menu selama 30 hari.

## 3. Simpan QRIS & Tombol Saya Sudah Bayar
Anda bisa menyimpan gambar QRIS ke galeri HP lalu membayarnya lewat GoPay, DANA, OVO, atau m-Banking. Klik **Saya Sudah Bayar** untuk memeriksa status lunas secara instan.
MD,
            ],
            [
                'slug' => 'kebijakan-privasi',
                'section' => 'hukum',
                'title' => 'Kebijakan Privasi',
                'summary' => 'Pengumpulan data, enkripsi, hak pemilik data berdasarkan UU PDP No. 27 Tahun 2022, dan penghapusan akun.',
                'version' => '1.0',
                'effective_date' => '2026-12-01',
                'read_minutes' => 4,
                'sort_order' => 9,
                'body_markdown' => <<<'MD'
Kebijakan ini menjelaskan bagaimana penyelenggara Rinciin (`rinciin.com`) mengumpulkan, melindungi, memproses, dan menghapus data pribadi serta catatan usaha F&B Anda.

> **Komitmen Rinciin:** Rinciin tidak menjual data resep, modal HPP, margin keuntungan, atau buku kas warung Anda kepada pihak lain maupun kompetitor mana pun.

## 1. Data yang Kami Kumpulkan
- **Nomor WhatsApp:** Digunakan sebagai identitas akun untuk masuk langsung tanpa form daftar panjang dan pengiriman pengingat layanan.
- **Nama, Email & Nama Bisnis (Opsional):** Diisi secara sukarela di menu Profil Setting untuk membedakan cabang atau profil usaha.
- **Data Produk, HPP, Penjualan & Arus Kas:** Disimpan hanya untuk menampilkan hitungan harga jual dan rekap usaha milik Anda sendiri.
- **Status Transaksi QRIS:** Disimpan untuk mengaktifkan status langganan tanpa menyimpan PIN atau kredensial rekening bank Anda.

## 2. Tujuan & Dasar Pemrosesan Data
- Pelaksanaan Layanan: login nomor WhatsApp, hitung cepat 4 platform, rincian HPP & buku kas.
- Keamanan & Log Audit: melindungi sesi login, mencegah penyalahgunaan, serta verifikasi pembayaran QRIS.
- Kewajiban Pembukuan: menyimpan riwayat invoice langganan sesuai aturan perpajakan yang berlaku.

## 3. Keamanan, Penyimpanan & Berbagi Data
Seluruh koneksi Rinciin dienkripsi (TLS) dan data hanya diteruskan sebatas kepada infrastruktur server serta penyedia pembayaran QRIS resmi untuk mengonfirmasi transaksi. Saat Anda meminta penghapusan akun, data usaha dihapus atau dianonimkan secara permanen.

## 4. Hak Pemilik Data & Kontak Resmi
Sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP), Anda berhak mengakses, mengubah nama/email/nama bisnis melalui Profil Setting di header, maupun meminta penghapusan data permanen lewat halaman **Pusat Bantuan** di `rinciin.com/bantuan`.
MD,
            ],
            [
                'slug' => 'syarat-ketentuan',
                'section' => 'hukum',
                'title' => 'Syarat & Ketentuan',
                'summary' => 'Aturan akun WhatsApp, uji coba gratis, langganan QRIS, tanggung jawab hitungan, dan hukum RI.',
                'version' => '1.0',
                'effective_date' => '2026-12-01',
                'read_minutes' => 4,
                'sort_order' => 10,
                'body_markdown' => <<<'MD'
Dokumen ini mengatur ketentuan penggunaan layanan kalkulator harga jual, rincian HPP, pencatatan penjualan, dan arus kas harian Rinciin oleh pelaku usaha maupun pengelola cabang.

> **Perhatian Penting:** Hasil perhitungan Rinciin bergantung pada modal bahan, harga offline, dan promo yang Anda pilih, dan wajib dicek ulang terhadap tarif platform resmi masing-masing.

## 1. Ruang Lingkup Akun & Penggunaan
- **Akses Nomor WhatsApp:** Masuk langsung tanpa form daftar panjang dan tanpa kode OTP; pemilik akun menjaga keamanan perangkat dan nomor yang digunakan.
- **Kelengkapan Profil:** Nama lengkap, email, dan nama bisnis bersifat opsional dan dapat diisi kapan saja di menu Profil Header.
- **Simulasi Harga & HPP:** Output Rupiah tanpa angka persen dihitung sesuai input HPP & promo yang Anda centang.
- **Verifikasi Platform:** Merchant disarankan tetap mengecek ulang potongan aktual di aplikasi mitra ShopeeFood, GrabFood, GoFood, maupun Maxim Food.

## 2. Uji Coba Gratis, Langganan & QRIS
- Semua 4 menu utama dapat dibuka dan dicoba gratis hingga 2 kali transaksi/simpan pada masing-masing fitur sebelum mengaktifkan paket penuh.
- Akses tanpa batas pada seluruh fitur aktif otomatis setelah pembayaran QRIS terkonfirmasi.
- Pembayaran yang telah berhasil diproses tidak dapat dikembalikan kecuali terjadi kendala aktivasi sistem yang terverifikasi.

## 3. Tanggung Jawab Perhitungan & Ketersediaan
Rinciin menyajikan perhitungan Rupiah tanpa angka persen dan Alarm Boncos sebagai alat bantu keputusan usaha. Perubahan kebijakan komisi sepihak oleh aplikasi pesan-antar pihak ketiga berada di luar kendali Rinciin.

## 4. Penghentian Akun & Hukum yang Berlaku
Anda dapat keluar atau menghentikan pemakaian layanan kapan saja. Syarat & Ketentuan ini tunduk dan ditafsirkan berdasarkan hukum yang berlaku di Republik Indonesia.
MD,
            ],
        ];

        foreach ($articles as $row) {
            DocsArticle::query()->updateOrCreate(['slug' => $row['slug']], $row);
        }
    }
}
