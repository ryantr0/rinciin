# PRD Lengkap Rinciin (`rinciin.com`) - Frontend, Backend & Halaman Tambahan v1.0

| Metadata | Detail |
| :--- | :--- |
| **Versi Dokumen** | `1.0.0` (Final Baseline Siap Eksekusi) |
| **Tanggal** | 3 Desember 2026 |
| **Produk & Domain** | Rinciin (`https://rinciin.com`) |
| **Workspace** | `D:\Project - Rinciin` |
| **Co-Founders** | Ryan & Yudhis (Skema awal 50:50, entitas awal PT Perorangan) |
| **Target Server Produksi** | Server 4 (`43.173.37.221`, Coolify v4.7.10, Ubuntu 24.04) |
| **Referensi Desain & Token** | `mockups/rinciin-tokens.css`, 29 layar mockup (`M00`-`M16`, `D00`-`D09`, `A01`-`A05`, `AM01`-`AM02`), `docs/erd-dan-alur-fitur.md` |
| **Arsitektur Stack Terkunci** | **PHP 8.2+ · Laravel 12 Monolith · MySQL 8.0 · Blade + Tailwind CSS v4 + Alpine.js 3 + Vite 7 · Redis Queue/Cache** *(selaras Pesanvo/Flustra; dilarang pakai Next.js, React SPA, Fastify, atau PostgreSQL)* |

---

## Daftar Isi

1. [Ringkasan Eksekutif & Keputusan Terkunci (Decision Log)](#1-ringkasan-eksekutif--keputusan-terkunci-decision-log)
2. [Audit Kesenjangan Mockup & Daftar 18 Halaman/Modal/State Baru (Wajib Ada)](#2-audit-kesenjangan-mockup--daftar-18-halamanmodalstate-baru-wajib-ada)
3. [Arsitektur Informasi, Peta Rute Lengkap & Hak Akses](#3-arsitektur-informasi-peta-rute-lengkap--hak-akses)
4. [Spesifikasi Bisnis, Rumus Eksak & Domain Services](#4-spesifikasi-bisnis-rumus-eksak--domain-services)
5. [Arsitektur Database MySQL 8.0 Lengkap (Schema & Evolusi ERD)](#5-arsitektur-database-mysql-80-lengkap-schema--evolusi-erd)
6. [Spesifikasi Frontend Lengkap (Design System, Blade, Alpine.js & Tiap Layar)](#6-spesifikasi-frontend-lengkap-design-system-blade-alpinejs--tiap-layar)
7. [Spesifikasi Backend Lengkap (Struktur Laravel 12, Endpoint, Validasi, Jobs & State Machine)](#7-spesifikasi-backend-lengkap-struktur-laravel-12-endpoint-validasi-jobs--state-machine)
8. [Integrasi Eksternal, Keamanan, UU PDP & Deployment Server 4](#8-integrasi-eksternal-keamanan-uu-pdp--deployment-server-4)
9. [Acceptance Criteria (QA Checklist) & Fase Pembangunan](#9-acceptance-criteria-qa-checklist--fase-pembangunan)

---

## 1. Ringkasan Eksekutif & Keputusan Terkunci (Decision Log)

**Rinciin** adalah aplikasi kalkulator harga jual F&B dan catatan operasional harian untuk pelaku usaha UMKM dan pedagang non-teknis ("ramah orang tua") di Indonesia. Fokus utamanya membantu merchant mengetahui harga jual aman di **ShopeeFood, GrabFood, GoFood, dan Maxim Food**, memecah **HPP bahan + kemasan**, memisahkan **produk terjual vs refund**, serta menjaga **arus kas harian** dan **Alarm Boncos** dalam bahasa Rupiah murni tanpa simbol persen (`%`).

Seluruh keputusan berikut sudah dikunci bersama Owner (`D-01` s.d. `D-14`) dan menjadi aturan mutlak implementasi Frontend & Backend:

| ID | Keputusan Produk & Teknis | Dampak ke Sistem |
| :--- | :--- | :--- |
| **D-01** | **Single Direct WhatsApp Auth (Tanpa OTP & Tanpa Form Daftar):** Pengguna langsung masuk cukup pakai Nomor WhatsApp aktif (`POST /masuk`) tanpa kode OTP. Nomor baru otomatis membuat akun `users` dan `business_profiles` default. | Menghilangkan layar Register & layar verifikasi OTP; tabel `users` memakai `whatsapp_number` unik dan `full_name_optional`/`email_optional` diisi opsional di Profil (`M13`/`D06`). |
| **D-02** | **Auto-Seed 1 Produk Contoh Bawaan Akun Baru:** Saat akun baru dibuat dari nomor WhatsApp baru, backend otomatis menyuntikkan 1 produk sampel (*Ayam Geprek Sambal Matah (Contoh)*, Offline `Rp 20.000`, HPP `Rp 14.000` lengkap dengan rincian bahan & kemasan). | Mengatasi deadlock user Gratis yang tidak bisa membuka sub-menu Pro `Rincian HPP` sebelum bayar, sehingga 2x kuota `Hitung Cepat` langsung menghasilkan hitungan akurat. User tetap bisa edit/hapus produk contoh kapan saja. |
| **D-03** | **Semua 4 Menu Terbuka & Kuota Gratis 2x Per Fitur:** User Gratis bisa membuka dan mencoba semua 4 menu (`Hitung Cepat`, `Rincian HPP`, `Penjualan & Refund`, `Arus Kas`) dengan batas **2x simpan/hitung gratis pada masing-masing fitur** (`free_calc_used`, `free_hpp_used`, `free_sales_used`, `free_cashflow_used`). Aksi ke-3 pada fitur terkait memicu Paywall (`Rp 12.000/bulan`). | Gate dikontrol oleh `EntitlementService` di backend per fitur, dan katalog dasar `Tambah Produk` bebas dikelola. |
| **D-04** | **1 Langganan Pro Berlaku Unlimited Profil Usaha:** Pembayaran `Rp 12.000 / 30 hari` menempel pada akun `users`, otomatis mengaktifkan seluruh `business_profiles` (cabang/outlet) milik nomor WA tersebut. | Kolom `plan_status` & `pro_expires_at` berada di `users`; switcher profil di header hanya mengganti `active_business_profile_id` di session. |
| **D-05** | **Rumus V1 Mengikuti Angka Mockup `A03`/`D01`:** Perhitungan V1 memakai **Faktor Komisi x Harga Jual + Subsidi Campaign nominal (Rp)** dan dibulatkan ke atas kelipatan `Rp 500`, dengan `fixed_fee_idr = 0` dan `vat_rate = 0` sampai statement payout asli Yudhis diterima. | Schema `platforms` & `campaigns` tetap menyediakan kolom `fixed_fee_idr`, `vat_on_commission_rate`, dan `promo_rate` (default `0`) agar tinggal disetel di Admin `A03` tanpa migrasi ulang DB. |
| **D-06** | **Pemisahan Tegas Laba Bersih Usaha vs Saldo Kas Riil (Anti-Dobel-Potong):** Menu 3 menampilkan **Laba Bersih Usaha** (`Omzet - HPP Terpakai - Refund - Operasional Non-Bahan`), sedangkan Menu 4 menampilkan **Saldo Kas Riil** (`Saldo Awal + Kas Masuk - Semua Kas Keluar Riil termasuk Belanja Bahan & Refund`). | `cashflow_entries` punya field kategori (`operational` vs `cogs_purchase` untuk uang keluar) agar belanja stok bahan memotong Saldo Kas Riil tanpa memotong Laba Usaha dua kali di atas `HPP Terpakai`. |
| **D-07** | **Menu 3 Simpel Harga Offline + Saldo Awal Auto Carry-Over:** Pencatatan `Tambah Produk Terjual` di Menu 3 tetap sederhana memakai `Harga Offline` (tanpa pilihan 4 platform online per baris), dan `Saldo Kas Awal` di Menu 4 otomatis carry-over dari `Saldo Kas Akhir` hari sebelumnya dengan opsi edit manual. | Menjaga UX ramah orang tua di `M10`/`D04`, sekaligus menutup celah form input saldo awal di `M11`/`D05`. |
| **D-08** | **Notifikasi WA via VexaHost WA Gateway (`wa.vexahostcloud.my.id`):** Integrasi melalui Provider Abstraction Layer (PAL) ke `POST /api/v1/messages/text` dengan `X-Api-Key` untuk pengingat langganan H-2 dan struk Pro aktif (login merchant berlangsung instan tanpa OTP). | Admin tetap memiliki tombol uji kirim WA, pantauan akun masuk, dan saklar darurat `Kunci Akses Nomor Baru` di `A05`. |
| **D-09** | **QRIS Otomatis (Payment Gateway PAL) + Fallback Rekonsiliasi Manual Admin:** Checkout QRIS menghasilkan QR dinamis lewat gateway API + webhook otomatis; tombol `Saya Sudah Bayar` mengecek API gateway dan menandai antrean manual di `A04`/`AM01` jika webhook tertunda. | Menjamin transaksi Rp 12.000 punya MDR rendah (~0,7%) dan tidak membuat merchant menunggu bila webhook lambat. |
| **D-10** | **Arsitektur Stack Identik Pesanvo / Flustra:** Laravel 12 Monolith + MySQL 8.0 + Blade + Tailwind CSS v4 + Alpine.js 3 + Vite 7 + Redis + `barryvdh/laravel-dompdf` (export PDF struk) + CSV stream. | Konsisten dengan infrastruktur Server 4 Coolify dan kebiasaan coding tim/agent. |
| **D-11** | **Aturan Visual Mutlak (White + Orange + Red Warning Only):** Latar `#FFFFFF` / `#FAFAFA` / `#F8F9FA`, aksen `#EA580C` / `#FFF7ED`, merah `#DC2626` hanya untuk Alarm Boncos / Refund / Error. Dilarang memakai background hitam, warna hijau/kuning/cream, simbol `%`, dan tanda pisah panjang (em-dash U+2014) pada teks UI. | Berlaku di seluruh halaman termasuk halaman tambahan baru, Docs, Legal, Error page, dan Admin Panel. |
| **D-12** | **Landing Page Bersih Tanpa Harga & Tanpa Brand Lain:** Di `M00`/`D00` dilarang menampilkan nominal `Rp 12.000/bulan`, penawaran QRIS, maupun link `flustra.id`/`pesanvo.com`. Link ekosistem hanya ada di `Profil & Pengaturan` (`M13`/`D06`). | Menjaga konversi demo-blur ke WhatsApp tanpa friksi harga di awal. |
| **D-13** | **Landing Demo Continuity:** Hasil simulasi demo blur di `M00`/`D00` terbawa langsung melewati login nomor WA `M01` dan otomatis terbuka utuh di `M06`/`D01` pada pertama kali masuk **tanpa memakan jatah 2x hitung gratis**. | Mewujudkan janji banner `"DEMO SIAP DIBUKA"` dan tombol `"Masuk & Buka Hasil Demo"` di `M01`/`D00B`. |
| **D-14** | **Seluruh Halaman/Modal yang Belum Ada di Mockup Masuk Scope V1:** Semua 18 gap (`GAP-01` s.d. `GAP-18`) wajib dibangun di Frontend & Backend agar tidak ada tombol mati, route 404, atau alur backend terputus. | Daftar rincinya dijabarkan di Bagian 2 dokumen ini. |

---

## 2. Audit Kesenjangan Mockup & Daftar 18 Halaman/Modal/State Baru (Wajib Ada)

Hasil audit menyeluruh terhadap 29 file PNG mockup (`mockups/desktop/*`, `mockups/mobile/*`) dan `docs/erd-dan-alur-fitur.md` menemukan **18 halaman, modal, atau state sistem yang belum tergambar di mockup**, padahal **wajib ada** agar alur Frontend ke Backend berjalan mulus tanpa jalan buntu.

### 2.1 Ringkasan Pemetaan Gap

| ID Gap | Nama Halaman / Modal / State Hilang | Sumber Pemicu di Mockup | Masalah Jika Tidak Dibuat | Target Route / Letak |
| :--- | :--- | :--- | :--- | :--- |
| **GAP-01** | **Halaman Login Admin (`/admin/login`)** | Panel Admin `A01`-`A05` menampilkan akun `Admin Utama · Superadmin` | Tidak ada pintu masuk khusus admin yang terpisah dari OTP WA merchant. | `GET /admin/login`, `POST /admin/login`, `POST /admin/logout` |
| **GAP-02** | **Banner Mode Support (Impersonation Bar)** | Tombol `Masuk Sebagai Merchant (Support)` & `Mode Bantuan` di `A02` | Admin yang masuk ke akun merchant bisa lupa sedang mengedit data merchant lain dan tidak punya tombol keluar kembali ke `/admin`. | Sticky top bar di `layouts/app.blade.php` + `POST /admin/impersonate/exit` |
| **GAP-03** | **Desktop Paywall, Checkout QRIS, Sukses, Expired & Riwayat Tagihan** | Mobile punya `M02`, `M03`, `M04`, tapi Desktop (`D00`-`D09`) tidak punya | User desktop yang klik Hitung ke-3 atau buka menu Pro tidak punya tampilan bayar QRIS yang sesuai viewport laptop. | Modal/Page `/langganan` (`D-PAYWALL`, `D-QRIS`, `D-SUCCESS`, `D-QRIS-EXPIRED`) + `/langganan/riwayat` |
| **GAP-04** | **Edit/Hapus Produk & Sinkronisasi Field Kategori Mobile** | `D02` punya pill `Kategori` (`Makanan`, `Minuman`, `Camilan`), `M07` tidak punya; keduanya belum ada aksi Edit/Hapus | Merchant tidak bisa mengoreksi salah ketik nama/harga offline atau menghapus menu yang sudah tidak dijual. | Drawer/Modal Edit & Konfirmasi Hapus di `M07`/`D02` + pill Kategori di `M07` |
| **GAP-05** | **Form Tambah, Edit & Hapus Baris Bahan Baku & Kemasan** | Tombol `+ Tambah Bahan Baku` & `+ Tambah Biaya Kemasan` di `M08`/`D03` | Mockup baru menampilkan list statis & tombol tambah tanpa input baris atau tombol ubah/hapus item HPP. | Inline/Modal row input + icon Edit/Hapus di tiap item `M08`/`D03` |
| **GAP-06** | **Navigasi & Pemilih Tanggal Harian (`Date Picker`)** | Chip tanggal `02 Des` / `Tanggal: 02 Des 2026` di `M09`-`M12`, `D04`-`D05` | Merchant tidak bisa mencatat penjualan kemarin yang tertinggal atau mengecek buku kas tanggal sebelumnya. | Interactive Date Pill (`< Kemarin | Kalender | Hari Ini >`) di header `M09`/`M11`/`D04`/`D05` |
| **GAP-07** | **Edit & Hapus Catatan Terjual, Produk Direfund & Entri Arus Kas** | List item di `M09`, `M10`, `M11`, `D04`, `D05` | Salah input nominal (`Rp 150.000` jadi `Rp 15.000`) atau salah ketik nomor order tidak bisa dikoreksi oleh user. | Tap-to-edit modal + tombol Hapus berkonfirmasi di tiap baris transaksi |
| **GAP-08** | **Modal Atur Saldo Kas Awal + Tombol Unduh Rekap Mobile** | Badge `Saldo Awal: Rp 500.000` (`M11`/`D05`) & tombol `Unduh Rekap Harian Arus Kas` (hanya ada di `D05`) | Tidak ada form untuk mengubah saldo kas awal saat pertama kali pakai/koreksi laci, dan user HP tidak bisa unduh rekap harian. | Klik chip `Saldo Awal` membuka modal input nominal; tombol `Unduh Rekap` ditambahkan ke `M11` |
| **GAP-09** | **Modal Tambah, Edit & Hapus Profil Usaha (`+ Tambah Profil`)** | Tombol `+ Tambah Profil` & switcher card `Kopi Sebelah` di `M13`/`D06` | Tidak ada form input nama cabang baru, ubah nama cabang tertentu, atau hapus cabang yang salah buat. | Modal `+ Tambah Profil Usaha` & aksi Kelola Cabang di `M13`/`D06` |
| **GAP-10** | **Detail Artikel Panduan (`/docs/{slug}`) & Modal Pencarian `Ctrl+K`** | Link `Buka Panduan ->` dan search bar `Ctrl + K` di `D07`/`M14` | Seluruh link panduan di Docs Hub & Footer Landing Page butuh halaman artikel baca + modal search live. | `/docs/{slug}` + Alpine Command Search Modal (`Ctrl+K`) |
| **GAP-11** | **Halaman Pusat Bantuan & Form Permintaan Hapus Data UU PDP** | Link footer `Pusat Bantuan` & `Perlindungan Data UU PDP`, serta Pasal 4 di `D08` | Pasal 4 Kebijakan Privasi berjanji user bisa meminta penghapusan data lewat halaman bantuan `rinciin.com`. | `/bantuan` + `/privasi/hapus-data` (kirim request ke `data_deletion_requests` -> masuk `A05`) |
| **GAP-12** | **Layar & Banner `Kunci Akses Sementara` Login WA Baru** | Saklar `Kunci Akses Sementara` di `A05` | Jika admin menyalakan kunci akses darurat, pendaftar nomor baru di `M01`/`D00B` butuh pesan penolakan yang jelas (tidak error 500). | State banner merah lembut di `M01`/`D00B` saat `new_wa_registration_locked = true` |
| **GAP-13** | **Modal Operasional Admin (`A02`-`A04`)** | Tombol `Perpanjang Pro`, `Reset Kuota`, `Hapus UU PDP` (`A02`), `Ubah Tarif`, `Edit Campaign`, `Jadikan Standar` (`A03`), `Konfirmasi Lunas`, `Struk/Detail`, `Edit Harga`, `Ubah Kuota` (`A04`) | Tombol aksi admin di `A02`-`A04` wajib punya modal input/konfirmasi dan **kolom Alasan Audit** karena `A05` mencatat aktor + keterangan. | Modal drawer/dialog terstandar untuk semua aksi mutasi di `A02`-`A04` |
| **GAP-14** | **CMS Editor Admin (`A05`)** | Tombol `Ganti Menu` (Demo Blur), `Kelola Docs`, `Edit Pasal` di `A05` | Tanpa editor CMS, konten Docs, Kebijakan Privasi, Syarat & Ketentuan, dan menu contoh demo blur tidak bisa diubah tanpa edit kode. | Halaman/Drawer CMS di `/admin/sistem/cms/*` |
| **GAP-15** | **Layar Mobile Admin Companion yang Kurang (`AM03`-`AM05`)** | Bottom nav `AM01`-`AM02` memiliki 4 tab (`Ringkasan`, `Merchant`, `Tarif`, `QRIS`), namun tab `Tarif` terpisah, tab `QRIS`, dan menu `WA OTP` belum ada layarnya | Admin yang membuka panel dari HP hanya bisa melihat `Ringkasan` dan sebagian `Merchant`, tab `QRIS` & `Tarif` di bottom nav buntu. | `/admin` responsif penuh: `AM03` (Tab Tarif & Satuan), `AM04` (Tab QRIS Approval), `AM05` (WA OTP & Lock via Avatar Header) |
| **GAP-16** | **Status Langganan Expired, Reminder H-2, & Riwayat Hitung Cepat** | Item `Langganan Habis 2 Hari Lagi -> Kirim Info WA` (`A01`) & kartu status di `D06` | Saat `pro_expires_at` lewat, user butuh state `Expired (Baca Saja + Tombol Perpanjang)` tanpa kehilangan data lama, plus daftar riwayat hitungan terakhir di `M05`/`D01`. | Banner Expired + Modal Perpanjang di App & template pesan WA reminder di `A01` |
| **GAP-17** | **Empty States Lengkap (User Baru & Hasil Kosong)** | Dropdown produk, tabel penjualan, tabel arus kas, hasil cari merchant | User baru yang hapus produk contoh atau buka hari baru tanpa transaksi akan melihat layar kosong membingungkan jika tanpa Empty State ber-CTA. | Empty state berilustrasi ikon tipis + 1 tombol CTA utama di tiap menu |
| **GAP-18** | **Halaman Error, Rate Limit & Status Operasional** | Link footer `● Sistem Operasional Normal` (`D00`), `OTP Cooldown` (`M01B`), `404`/`500`/`503` | Error Laravel default terlihat teknis/seram bagi pedagang tua; badge status di footer butuh endpoint `/status` atau health check riil. | Blade custom `404`, `500`, `503` bergaya Rinciin + `/status` + toast error terstandar |

---

## 3. Arsitektur Informasi, Peta Rute Lengkap & Hak Akses

### 3.1 Peta Rute Web & API (`routes/web.php`, `routes/admin.php`, `routes/api.php`)

Seluruh aplikasi berjalan dalam **1 monolith Laravel 12** di `https://rinciin.com`.

#### A. Rute Publik & Dokumentasi (Middleware: `web`)
| Method | Path | Name | Deskripsi & Referensi Layar |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | `landing` | Landing Page + Kalkulator Demo Blur (`M00`, `D00`). Menangkap query/session simulasi demo. |
| `POST` | `/demo/hitung` | `landing.demo` | Endpoint AJAX hitung simulasi demo; menyimpan payload demo ke session terenkripsi sebelum login. |
| `GET` | `/docs` | `docs.index` | Hub Dokumentasi Lengkap (`D07`, `M14`). |
| `GET` | `/docs/cari` | `docs.search` | Endpoint JSON untuk modal pencarian `Ctrl + K` (`GAP-10`). |
| `GET` | `/docs/{slug}` | `docs.show` | Halaman artikel panduan detail (`GAP-10`). |
| `GET` | `/kebijakan-privasi` | `legal.privacy` | Kebijakan Privasi UU PDP No. 27/2022 (`D08`, `M15`). |
| `GET` | `/kebijakan-privasi/unduh` | `legal.privacy.download` | Download `.md` versi aktif (`Unduh .md` di `D08`/`M15`). |
| `GET` | `/syarat-ketentuan` | `legal.terms` | Syarat & Ketentuan Layanan (`D09`, `M16`). |
| `GET` | `/syarat-ketentuan/unduh` | `legal.terms.download` | Download `.md` versi aktif (`Unduh .md` di `D09`/`M16`). |
| `GET` | `/bantuan` | `support.index` | Pusat Bantuan & FAQ ringkas + Form Permintaan Hapus Data UU PDP (`GAP-11`). |
| `POST` | `/bantuan/hapus-data` | `support.deletion.store` | Submit permintaan penghapusan data UU PDP (`GAP-11`). |
| `GET` | `/status` | `system.status` | Halaman ringkas status operasional (DB, WA Gateway, QRIS Gateway) untuk link footer `D00` (`GAP-18`). |
| `GET` | `/health` | `system.health` | Health check JSON untuk Coolify/Traefik (`200 OK`). |

#### B. Rute Autentikasi WhatsApp Merchant (Middleware: `web`, `guest:web`)
| Method | Path | Name | Deskripsi & Referensi Layar |
| :--- | :--- | :--- | :--- |
| `GET` | `/masuk` | `login` | Halaman masuk nomor WhatsApp (`M01`, `D00B`, plus state `GAP-12` bila terkunci). |
| `POST` | `/masuk/kirim-kode` | `auth.otp.send` | Normalisasi nomor `628...`, cek lock WA baru (`A05`), throttle 60s, antrekan job WA OTP. |
| `GET` | `/masuk/verifikasi` | `auth.otp.form` | Layar input 4 digit OTP (`M01B`, `D00C`) + banner `"DEMO SIAP DIBUKA"` jika datang dari demo landing. |
| `POST` | `/masuk/verifikasi` | `auth.otp.verify` | Verifikasi 4 digit OTP; auto-create `users` + `business_profiles` + 1 produk contoh jika nomor baru; redirect ke `/app/hitung-cepat` (buka hasil demo jika ada). |
| `POST` | `/masuk/ganti-nomor` | `auth.otp.reset` | Reset session OTP sementara untuk ganti nomor WA. |

#### C. Rute Aplikasi Merchant (Middleware: `web`, `auth:web`, `active.profile`)
| Method | Path | Name | Akses | Referensi Layar & Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/keluar` | `logout` | Login | Logout sesi user (`M13`/`D06`). |
| `GET` | `/app` | `app.home` | Login | Redirect otomatis ke `/app/hitung-cepat`. |
| **Menu 1** | | | | |
| `GET` | `/app/hitung-cepat` | `app.calculator.index` | Free (2x) / Pro | Form & hasil `Hitung Cepat` + riwayat ringkas (`M05`, `M06`, `D01`, `GAP-17`). Jika datang dari demo landing, langsung render hasil terbuka. |
| `POST` | `/app/hitung-cepat` | `app.calculator.calculate` | Gate 2x / Pro | Eksekusi hitung harga jual & simpan ke `price_calculations`. Bila kuota >= 2 & bukan Pro, kembalikan `402` / redirect ke Paywall (`M02`/`GAP-03`). |
| **Menu 2** | | | | |
| `GET` | `/app/produk` | `app.products.index` | Bebas (Login) | Form `+ Tambah Produk Baru` + daftar produk tersimpan (`M07`, `D02`, `GAP-04`). |
| `POST` | `/app/produk` | `app.products.store` | Bebas (Login) | Simpan produk baru (`name`, `category`, `offline_price_idr`). |
| `PUT` | `/app/produk/{product}` | `app.products.update` | Bebas (Login) | Edit nama, kategori, atau harga offline + rekalkulasi status `is_boncos` (`GAP-04`). |
| `DELETE` | `/app/produk/{product}` | `app.products.destroy` | Bebas (Login) | Soft delete produk (`GAP-04`). |
| `GET` | `/app/produk/{product}/hpp` | `app.products.hpp.edit` | **Pro Only** | Halaman `Rincian HPP` bahan baku & kemasan (`M08`, `D03`, `GAP-05`). Non-Pro diarahkan ke Paywall. |
| `PUT` | `/app/produk/{product}/hpp` | `app.products.hpp.update` | **Pro Only** | Simpan massal/sinkronisasi item `product_hpp_items` + update `cached_hpp_idr` & `is_boncos`. |
| **Menu 3** | | | | |
| `GET` | `/app/penjualan` | `app.sales.index` | **Pro Only** | Dashboard `Penjualan & Pendapatan Harian` filter `?date=YYYY-MM-DD` (`M09`, `D04`, `GAP-06`). |
| `GET` | `/app/penjualan/catat` | `app.sales.create` | **Pro Only** | Halaman mobile dedicated `Catat Terjual & Refund` (`M10`, di desktop form terintegrasi kanan di `D04`). |
| `POST` | `/app/penjualan/terjual` | `app.sales.store` | **Pro Only** | Simpan entri terjual (`daily_sales` dengan snapshot harga & HPP saat simpan). |
| `PUT` | `/app/penjualan/terjual/{sale}` | `app.sales.update` | **Pro Only** | Koreksi jumlah porsi entri terjual (`GAP-07`). |
| `DELETE` | `/app/penjualan/terjual/{sale}` | `app.sales.destroy` | **Pro Only** | Hapus entri terjual (`GAP-07`). |
| `POST` | `/app/penjualan/refund` | `app.refunds.store` | **Pro Only** | Simpan entri `Produk Direfund` (`daily_refunds`). |
| `PUT` | `/app/penjualan/refund/{refund}` | `app.refunds.update` | **Pro Only** | Edit entri refund (`GAP-07`). |
| `DELETE` | `/app/penjualan/refund/{refund}` | `app.refunds.destroy` | **Pro Only** | Hapus entri refund (`GAP-07`). |
| **Menu 4** | | | | |
| `GET` | `/app/arus-kas` | `app.cashflow.index` | **Pro Only** | Halaman `Arus Kas` filter `?date=YYYY-MM-DD` (`M11`, `D05`, `GAP-06`). |
| `GET` | `/app/arus-kas/input` | `app.cashflow.create` | **Pro Only** | Halaman mobile dedicated `Input Arus Kas Detail` (`M12`, di desktop form terintegrasi kanan di `D05`). |
| `POST` | `/app/arus-kas/saldo-awal` | `app.cashflow.opening.update` | **Pro Only** | Set atau koreksi manual `opening_balance_idr` tanggal terpilih (`GAP-08`). |
| `POST` | `/app/arus-kas/entri` | `app.cashflow.store` | **Pro Only** | Simpan transaksi arus kas masuk/keluar (`cashflow_entries` dengan Qty & 13+Lainnya satuan). |
| `PUT` | `/app/arus-kas/entri/{entry}` | `app.cashflow.update` | **Pro Only** | Edit entri arus kas (`GAP-07`). |
| `DELETE` | `/app/arus-kas/entri/{entry}` | `app.cashflow.destroy` | **Pro Only** | Hapus entri arus kas (`GAP-07`). |
| `GET` | `/app/arus-kas/rekap/pdf` | `app.cashflow.export.pdf` | **Pro Only** | Download rekap harian PDF via DomPDF (`D05` & `GAP-08`). |
| `GET` | `/app/arus-kas/rekap/csv` | `app.cashflow.export.csv` | **Pro Only** | Download rekap harian CSV (`GAP-08`). |
| **Billing & Paywall** | | | | |
| `GET` | `/app/langganan` | `app.billing.paywall` | Login | Layar Paywall `Buka Akses Tanpa Batas Rp 12.000/bulan` (`M02`, `GAP-03` Desktop). |
| `POST` | `/app/langganan/qris` | `app.billing.qris.create` | Login | Buat transaksi `subscriptions` baru (`pending`) + generate QRIS payload ke gateway. |
| `GET` | `/app/langganan/qris/{subscription}` | `app.billing.qris.show` | Login | Tampilan QRIS checkout + timer 15 menit + tombol Simpan QR + Saya Sudah Bayar (`M03`, `GAP-03`). |
| `GET` | `/app/langganan/qris/{subscription}/status` | `app.billing.qris.status` | Login | Polling status pembayaran JSON (dipanggil otomatis tiap 5 detik & saat klik `Saya Sudah Bayar`). |
| `POST` | `/app/langganan/qris/{subscription}/konfirmasi-klaim` | `app.billing.qris.claim` | Login | Tandai `user_claimed_paid_at = now()` saat klik `Saya Sudah Bayar` jika webhook belum masuk, agar tampil di antrean Admin `A04`. |
| `GET` | `/app/langganan/sukses/{subscription}` | `app.billing.success` | Login | Halaman `Pembayaran Berhasil! Akun Sudah Aktif` (`M04`, `GAP-03`). |
| `GET` | `/app/langganan/riwayat` | `app.billing.history` | Login | Riwayat invoice/struk langganan user (`GAP-03`). |
| **Profil Header** | | | | |
| `GET` | `/app/profil` | `app.profile.edit` | Login | Halaman `Profil & Pengaturan` (`M13`, `D06`), hanya dibuka dari header avatar. |
| `PUT` | `/app/profil` | `app.profile.update` | Login | Update `full_name_optional`, `email_optional`, dan nama profil usaha aktif. |
| `POST` | `/app/profil/usaha` | `app.profile.businesses.store` | Login | `+ Tambah Profil Usaha` baru dan langsung switch aktif (`GAP-09`). |
| `POST` | `/app/profil/usaha/{business}/pilih` | `app.profile.businesses.switch` | Login | Ganti profil usaha aktif di session. |
| `PUT` | `/app/profil/usaha/{business}` | `app.profile.businesses.update` | Login | Edit nama profil usaha (`GAP-09`). |
| `DELETE` | `/app/profil/usaha/{business}` | `app.profile.businesses.destroy` | Login | Hapus/arsipkan profil usaha cabang (minimal harus tersisa 1 profil aktif) (`GAP-09`). |
| `POST` | `/app/impersonasi/keluar` | `app.impersonate.exit` | Support Session | Keluar dari Mode Support Admin dan kembali ke `/admin/merchant` (`GAP-02`). |

#### D. Rute Internal Admin Panel (`routes/admin.php`, Prefix `/admin`, Middleware: `web`, `auth:admin`)
| Method | Path | Name | Referensi Layar & Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/login` | `admin.login` | Halaman Login Admin (`GAP-01`, tanpa auth). |
| `POST` | `/admin/login` | `admin.login.post` | Proses login admin + cek 2FA opsional (`ADMIN_REQUIRE_2FA`). |
| `POST` | `/admin/logout` | `admin.logout` | Logout admin. |
| `GET` | `/admin` | `admin.dashboard` | `A01` Ringkasan Platform + `AM01` Mobile Ringkasan. |
| `POST` | `/admin/pengingat-wa/{user}` | `admin.reminder.wa` | Kirim pengingat langganan H-2 via VexaHost WA (`A01`). |
| `GET` | `/admin/merchant` | `admin.merchants.index` | `A02` Merchant & Multi-Profil + `AM02` Mobile Merchant. |
| `GET` | `/admin/merchant/export` | `admin.merchants.export` | `Export CSV` daftar merchant (`A02`). |
| `GET` | `/admin/merchant/{user}` | `admin.merchants.show` | Data inspeksi detail panel kanan `A02`. |
| `POST` | `/admin/merchant/{user}/impersonate` | `admin.merchants.impersonate` | `Masuk Sebagai Merchant (Support)` + log `IMPERSONATE_SUPPORT` (`A02`, `GAP-02`). |
| `POST` | `/admin/merchant/{user}/extend-pro` | `admin.merchants.extend` | `Perpanjang Pro Manual (+30 Hari)` wajib alasan audit (`GAP-13`). |
| `POST` | `/admin/merchant/{user}/reset-quota` | `admin.merchants.reset-quota` | `Reset Kuota Hitung Cepat (0/2)` wajib alasan audit (`GAP-13`). |
| `DELETE` | `/admin/merchant/{user}/hapus-pdp` | `admin.merchants.pdp-delete` | Eksekusi hapus/anonimisasi data UU PDP wajib alasan audit (`A02`, `GAP-13`). |
| `GET` | `/admin/mesin-harga` | `admin.pricing.index` | `A03` Mesin Harga Platform & Satuan Kas + `AM03` Mobile Tab Tarif (`GAP-15`). |
| `PUT` | `/admin/mesin-harga/platform/{platform}` | `admin.pricing.platform.update` | Simpan perubahan faktor komisi, fee tetap, vat, rounding, audit note (`A03`, `GAP-13`). |
| `PUT` | `/admin/mesin-harga/campaign/{campaign}` | `admin.pricing.campaign.update` | Edit nominal subsidi/promo rate/status aktif campaign global (`A03`, `GAP-13`). |
| `POST` | `/admin/mesin-harga/simulasi` | `admin.pricing.simulate` | Endpoint Sandbox Uji Rumus Admin sebelah kanan `A03`. |
| `POST` | `/admin/mesin-harga/satuan/promosi` | `admin.pricing.units.promote` | Promosikan satuan custom user (misal `"Karton"`) jadi satuan dropdown standar (`A03`). |
| `GET` | `/admin/keuangan` | `admin.billing.index` | `A04` Keuangan, Paket & Tagihan QRIS + `AM04` Mobile Tab QRIS (`GAP-15`). |
| `PUT` | `/admin/keuangan/pengaturan` | `admin.billing.settings.update` | Ubah harga paket bulanan & kuota gratis awal (`A04`, `GAP-13`). |
| `POST` | `/admin/keuangan/tagihan/{subscription}/konfirmasi` | `admin.billing.approve` | `Konfirmasi Lunas` manual QRIS + referensi mutasi + audit `APPROVE_QRIS_MANUAL` (`A04`, `GAP-13`). |
| `POST` | `/admin/keuangan/tagihan/{subscription}/kirim-ulang-qr` | `admin.billing.resend` | Buat ulang QRIS dan kirim tautan/info ke WA merchant (`A04`). |
| `GET` | `/admin/sistem` | `admin.system.index` | `A05` WhatsApp OTP, CMS & Catatan Audit + `AM05` Mobile WA & Audit (`GAP-15`). |
| `POST` | `/admin/sistem/kunci-akses` | `admin.system.toggle-lock` | Toggle `Kunci Akses Sementara` pendaftaran nomor WA baru (`A05`). |
| `POST` | `/admin/sistem/uji-otp` | `admin.system.test-otp` | Modal `Uji Kirim Kode OTP WhatsApp` ke nomor tes admin (`A05`, `GAP-13`). |
| `GET` | `/admin/sistem/cms` | `admin.cms.index` | Manajemen Demo Blur, Artikel Docs, Kebijakan Privasi & Syarat Ketentuan (`GAP-14`). |
| `PUT` | `/admin/sistem/cms/demo` | `admin.cms.demo.update` | Ubah menu sampel Demo Kalkulator Blur (`Ganti Menu` di `A05`, `GAP-14`). |
| `POST` | `/admin/sistem/cms/docs` | `admin.cms.docs.store` | Tambah artikel Docs (`GAP-14`). |
| `PUT` | `/admin/sistem/cms/docs/{article}` | `admin.cms.docs.update` | Edit artikel Docs / Pasal Privasi / Syarat & Ketentuan + naikkan versi (`GAP-14`). |
| `POST` | `/admin/sistem/pdp/{deletionRequest}/proses` | `admin.system.pdp.process` | Proses permintaan hapus data dari `/bantuan` -> `PROCESS_PDP_DELETE` (`A05`). |

#### E. Rute Webhook Eksternal (`routes/api.php` atau `webhooks.php`)
| Method | Path | Security | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/webhooks/qris/{provider}` | Signature Verification HMAC + IP/Token check | Webhook resmi Payment Gateway QRIS (idempotent via `gateway_reference` & Redis lock). |

---

## 4. Spesifikasi Bisnis, Rumus Eksak & Domain Services

### 4.1 Mesin Harga Jual 4 Platform (`PricingEngineService`)

Mendukung 4 platform delivery aktif: **ShopeeFood**, **GrabFood**, **GoFood**, dan **Maxim Food**.
Setiap platform menyimpan parameter di tabel `platforms`:
- `commission_rate` (decimal `0.2200` untuk ShopeeFood, `0.2350` GrabFood, `0.2250` GoFood, `0.1500` Maxim Food - **TIDAK PERNAH ditampilkan dengan simbol `%` di sisi merchant**)
- `fixed_fee_idr` (default `0` di V1 sesuai `D-05`; siap diisi jika statement Yudhis memakai biaya aplikasi tetap)
- `vat_on_commission_rate` (default `0` di V1 sesuai `D-05`; disiapkan `0.1100` jika PPN 11% atas komisi diaktifkan nanti)
- `rounding_step_idr` (default `500`, pembulatan ke atas ke kelipatan `Rp 500` terdekat agar harga enak dilihat di aplikasi delivery).

#### Rumus V1 (Terkunci Mengikuti Mockup `A03`, `M06`, `D01`):
Diketahui:
- `target_kantong` = `product.offline_price_idr` (atau input simulasi di demo/sandbox)
- `hpp` = `product.cached_hpp_idr`
- `total_subsidi_rp` = $\sum \text{campaigns.subsidy\_idr}$ untuk seluruh campaign bertipe nominal tetap yang dicentang (Contoh di mockup: `Voucher Eksklusif Standar = Rp 2.000`, `Voucher Eksklusif Premium+ = Rp 4.000`).
- `effective_rate` = $\text{commission\_rate} \times (1 + \text{vat\_on\_commission\_rate}) + \sum \text{campaigns.promo\_rate}$ *(di V1 default `vat = 0` dan `promo_rate = 0`, sehingga `effective_rate = commission_rate`, misal `0.220`)*.

Langkah kalkulasi integer Rupiah:
1. **Validasi Penyebut:** pastikan `effective_rate < 0.90` agar tidak division-by-zero / angka meledak.
2. **Harga Jual Mentah (`raw_price`):**
   $$\text{raw\_price} = \frac{\text{target\_kantong} + \text{total\_subsidi\_rp} + \text{fixed\_fee\_idr}}{1 - \text{effective\_rate}}$$
3. **Pembulatan Harga Rekomendasi (`recommended_price_idr`):**
   $$\text{recommended\_price\_idr} = \left\lceil \frac{\text{raw\_price}}{\text{rounding\_step\_idr}} \right\rceil \times \text{rounding\_step\_idr}$$
   *(Uji dengan sampel `D01`/`A03`: `(20.000 + 2.000 + 0) / (1 - 0.220) = 28.205,13` -> dibulatkan ke kelipatan `500` menjadi **`Rp 28.500`** - tepat sama!)*
4. **Potongan Platform Wajib (`platform_cut_idr`):**
   $$\text{platform\_cut\_idr} = \text{round}\left(\frac{\text{recommended\_price\_idr} \times \text{commission\_rate} \times (1 + \text{vat\_on\_commission\_rate})}{100}\right) \times 100 + \text{fixed\_fee\_idr}$$
   *(Uji dengan sampel `D01`/`A03`: `round(28.500 * 0.220 / 100) * 100 = round(62.7) * 100 =` **`Rp 6.300`** - tepat sama!)*
5. **Potongan Campaign/Voucher (`campaign_cut_idr`):**
   $$\text{campaign\_cut\_idr} = \sum \text{subsidy\_idr} + \sum \left(\text{round}\left(\frac{\text{recommended\_price\_idr} \times \text{promo\_rate}}{100}\right) \times 100\right)$$
   *(Uji dengan sampel `D01`/`A03`: Voucher Standar = **`Rp 2.000`**.)*
6. **Uang Bersih Masuk Kantong (`net_payout_idr`):**
   $$\text{net\_payout\_idr} = \text{recommended\_price\_idr} - \text{platform\_cut\_idr} - \text{campaign\_cut\_idr}$$
   *(Uji: `28.500 - 6.300 - 2.000 =` **`Rp 20.200`** - tepat sama!)*
7. **Untung Bersih Per Porsi (`net_profit_idr`):**
   $$\text{net\_profit\_idr} = \text{net\_payout\_idr} - \text{hpp}$$
   *(Uji: `20.200 - 14.000 =` **`+Rp 6.200`** - tepat sama!)*
8. **Deteksi Alarm Boncos (`is_loss_alert`):**
   - `is_loss_alert = true` apabila `net_profit_idr <= 0` ATAU `net_payout_idr < hpp`.
   - Jika produk baru memiliki `cached_hpp_idr == 0`, kalkulator tetap jalan tetapi UI memunculkan banner pengingat halus: *"Modal HPP produk ini masih Rp 0. Isi di Menu Rincian HPP agar hitungan untung bersih akurat."*

#### Nilai Seed Awal (`RinciinCoreSeeder`, Sesuai Mockup `A03`)
| Entitas | Kode / Nama | Nilai V1 Default | Catatan |
| :--- | :--- | :--- | :--- |
| Platform 1 | `shopeefood` (ShopeeFood) | `commission_rate = 0.2200`, `fixed_fee_idr = 0` | Pembulatan `500` |
| Platform 2 | `grabfood` (GrabFood) | `commission_rate = 0.2350`, `fixed_fee_idr = 0` | Pembulatan `500` |
| Platform 3 | `gofood` (GoFood) | `commission_rate = 0.2250`, `fixed_fee_idr = 0` | Pembulatan `500` |
| Platform 4 | `maxim` (Maxim Food) | `commission_rate = 0.1500`, `fixed_fee_idr = 0` | Pembulatan `500` |
| Campaign 1 | `platform_mandatory` | `Potongan Platform`, `is_mandatory = true` | Terkunci aktif di semua hitungan |
| Campaign 2 | `voucher_standar` | `Subsidi Voucher Eksklusif Standar`, `subsidy_idr = 2000` | Opsional checklist |
| Campaign 3 | `voucher_premium` | `Subsidi Voucher Eksklusif Premium+`, `subsidy_idr = 4000` | Opsional checklist |
| Campaign 4 | `flash_sale` | `Flash Sale Menu`, `subsidy_idr = 3000`, `promo_rate = 0` | Nominal default Rp 3.000 (bisa diubah di `A03`), otomatis menguji batas Alarm Boncos |

### 4.2 Mesin Rincian HPP (`HppService` - Pro Only)

Setiap produk memiliki baris item di `product_hpp_items` yang dikelompokkan menjadi tepat 2 grup (`group_type`):
1. `bahan_baku` (**1. Bahan Baku**)
2. `kemasan` (**2. Kemasan & Bungkus**)

Setiap kali item ditambah, diubah, atau dihapus:
- `total_bahan = SUM(cost_idr WHERE group_type = 'bahan_baku')`
- `total_kemasan = SUM(cost_idr WHERE group_type = 'kemasan')`
- `products.cached_hpp_idr = total_bahan + total_kemasan`
- `products.is_boncos = (products.cached_hpp_idr > products.offline_price_idr)`
- `untung_bersih_offline = products.offline_price_idr - products.cached_hpp_idr`

### 4.3 Konsolidasi Penjualan Harian & Arus Kas (`DailyLedgerService` - Pro Only)

Menghilangkan bug dobel potong antara HPP bahan baku dan belanja bahan kas sesuai Keputusan `D-06` dan `D-07`:

1. **Menu 3 (`Penjualan & Pendapatan Harian` per `sale_date`):**
   - `total_porsi_terjual = SUM(daily_sales.qty)`
   - `omzet_masuk = SUM(daily_sales.total_omzet_idr)` *(memakai snapshot `qty * unit_offline_price_idr` saat dicatat)*
   - `hpp_terpakai = SUM(daily_sales.qty * daily_sales.unit_hpp_idr)` *(memakai snapshot HPP saat dicatat agar ubah resep hari ini tidak merusak pembukuan bulan lalu)*
   - `total_refund = SUM(daily_refunds.manual_refund_idr)`
   - `biaya_operasional_kas = SUM(cashflow_entries.amount_idr WHERE entry_type = 'keluar' AND expense_category = 'operational')`
   - **`pendapatan_bersih_usaha = omzet_masuk - hpp_terpakai - total_refund - biaya_operasional_kas`**
     *(Catatan: Entri `cashflow_entries` berkategori `cogs_purchase` / Belanja Bahan Baku **tidak** ikut memotong Laba Usaha di Menu 3 karena nilai bahan per porsi sudah dihitung lewat `hpp_terpakai`.)*

2. **Menu 4 (`Arus Kas` per `cash_date`):**
   - **Auto Carry-Over Saldo Awal (`D-07`):** Saat user membuka tanggal $D$:
     - Jika baris `cashflow_days(business_profile_id, cash_date = D)` sudah ada, pakai `opening_balance_idr` yang tersimpan.
     - Jika belum ada, sistem menghitung secara dinamis `Saldo Kas Akhir` dari hari terakhir sebelum $D$ yang punya transaksi/saldo (`opening_balance_idr` sebelum $D$ + `kas_masuk_riil` - `kas_keluar_riil`), atau `0` jika benar-benar hari pertama merchant memakai Menu 4.
     - Merchant bisa klik chip `Saldo Awal` (`GAP-08`) untuk set/override manual `opening_balance_idr` pada tanggal $D$.
   - `total_pemasukan_kas = omzet_masuk + SUM(cashflow_entries.amount_idr WHERE entry_type = 'masuk')`
   - `total_pengeluaran_kas_riil = total_refund + SUM(cashflow_entries.amount_idr WHERE entry_type = 'keluar')` *(mencakup belanja bahan stok `cogs_purchase` + operasional `operational`, sehingga kas laci akurat)*
   - `arus_kas_bersih_hari_ini = total_pemasukan_kas - total_pengeluaran_kas_riil`
   - **`saldo_kas_akhir = opening_balance_idr + arus_kas_bersih_hari_ini`**
   - Di kartu rincian Menu 4 (`M11`/`D05`), selain total kas riil di atas, ditampilkan pula kartu/baris informasi terpisah: **`Penyisihan Modal Bahan (HPP Terpakai): Rp X`** beserta detail seluruh belanja bahan & operasional ber-Qty + Satuan agar pemilik warung melihat kas riil sekaligus tahu berapa modal bahan yang harus disisihkan untuk belanja besok.

3. **Standar 13 Satuan Terkunci + `Lainnya` (`cashflow_units`):**
   - 13 satuan inti: `Kg`, `Ons`, `Gram`, `Bungkus`, `Ikat`, `Liter`, `Botol`, `Pcs`, `Pack`, `Dus`, `Tabung`, `Galon`, `Porsi`.
   - Opsi ke-14 di dropdown: `Lainnya` -> memunculkan input teks bebas `custom_unit_name` (wajib diisi, maksimal 24 huruf).
   - Backend merekam frekuensi pemakaian satuan non-standar; di Admin `A03`, admin bisa klik **`Jadikan Standar`** untuk mempromosikan satuan baru (misal `Karton`, `Ember`) ke daftar dropdown aktif seluruh merchant.

### 4.4 Onboarding Produk Contoh & Demo Landing Page Continuity (`D-02`, `D-13`)

1. **Saat Pengunjung Mengisi Demo di Landing Page (`M00`/`D00`):**
   - Pengunjung memilih menu contoh / mengganti platform (`ShopeeFood`/`GrabFood`/`GoFood`/`Maxim`) & checkbox promo, lalu klik hitung.
   - Endpoint `POST /demo/hitung` menghitung angka asli di server **tetapi hanya mengirim preview ter-blur + ringkasan non-sensitif ke UI**, sementara payload lengkapnya (`product_name`, `platform_code`, `campaign_codes`, hasil hitungan) disimpan ke Laravel Encrypted Session (`session('pending_demo_calc')`, TTL 60 menit).
2. **Saat Verifikasi OTP WhatsApp Berhasil (`M01B`/`D00C`):**
   - Jika nomor WA belum terdaftar: `OnboardingStarterService` membuat baris `users`, `business_profiles` default (`"Usaha Saya"` jika nama bisnis belum diisi), serta **1 produk contoh bawaan (`is_sample = true`)**:
     - Nama: `Ayam Geprek Sambal Matah (Contoh)` | Kategori: `Makanan` | Harga Offline: `Rp 20.000` | HPP: `Rp 14.000`
     - Item HPP `bahan_baku`: `Ayam fillet + bumbu (Rp 7.500)`, `Nasi + sambal matah (Rp 3.500)`, `Minyak goreng + gas (Rp 1.000)`
     - Item HPP `kemasan`: `Box kraft + sendok + tisu (Rp 2.000)`
   - Jika `session('pending_demo_calc')` ada: sistem membuka halaman `/app/hitung-cepat` langsung dalam state **Hasil Terbuka (`M06`/`D01`)** menampilkan hasil demo tadi **tanpa mengurangi `free_calc_used`** (tetap `0/2` gratis!), lalu menghapus `pending_demo_calc` dari session.

---

## 5. Arsitektur Database MySQL 8.0 Lengkap (Schema & Evolusi ERD)

Seluruh tabel menggunakan engine `InnoDB`, charset `utf8mb4_unicode_ci`, primary key `BIGINT UNSIGNED AUTO_INCREMENT`, dan integer `INT` / `BIGINT` untuk seluruh nilai Rupiah (nol floating point untuk uang!).

### 5.1 Evolusi dari 13 Tabel ERD Awal Menjadi 20 Tabel Produksi

13 tabel pada `docs/erd-dan-alur-fitur.md` dipertahankan dan diperkaya kolom produksi yang dibutuhkan alur nyata, ditambah **7 tabel baru** (`whatsapp_otps`, `admins`, `admin_audit_logs`, `app_settings`, `cashflow_units`, `docs_articles`, `data_deletion_requests`, serta `payment_webhook_logs` sebagai tabel ke-21 untuk idempotensi gateway).

```mermaid
erDiagram
    users ||--o{ subscriptions : bayar_langganan_qris
    users ||--o{ business_profiles : kelola_profil_usaha
    users ||--o{ data_deletion_requests : ajukan_hapus_uupdp

    business_profiles ||--o{ products : kelola_produk
    business_profiles ||--o{ price_calculations : riwayat_hitung_cepat
    business_profiles ||--o{ daily_sales : catat_penjualan_harian
    business_profiles ||--o{ daily_refunds : catat_refund_manual
    business_profiles ||--o{ cashflow_days : saldo_awal_harian
    business_profiles ||--o{ cashflow_entries : mutasi_arus_kas_detail

    products ||--o{ product_hpp_items : rincian_bahan_kemasan
    products ||--o{ price_calculations : produk_dihitung
    products ||--o{ daily_sales : produk_terjual
    products ||--o{ daily_refunds : produk_direfund

    platforms ||--o{ campaigns : daftar_campaign_voucher
    platforms ||--o{ price_calculations : platform_dipilih
    price_calculations ||--o{ calculation_campaigns : rincian_potongan
    campaigns ||--o{ calculation_campaigns : dipakai_dalam_hitungan

    admins ||--o{ admin_audit_logs : catat_aktivitas_admin
    admins ||--o{ subscriptions : verifikasi_qris_manual
    admins ||--o{ docs_articles : sunting_konten_publik
    admins ||--o{ data_deletion_requests : proses_hapus_uupdp
    subscriptions ||--o{ payment_webhook_logs : log_callback_gateway
```

### 5.2 Spesifikasi Tabel & Kolom Eksak

#### A. Tabel Akun, Profil Usaha & Autentikasi

1. **`users`**
   - `id` `BIGINT UNSIGNED PK`
   - `whatsapp_number` `VARCHAR(20) UNIQUE NOT NULL` (format ternormalisasi `6281234567890`)
   - `full_name_optional` `VARCHAR(120) NULL`
   - `email_optional` `VARCHAR(150) UNIQUE NULL`
   - `whatsapp_verified_at` `DATETIME NULL`
   - `free_calc_used` `TINYINT UNSIGNED NOT NULL DEFAULT 0`
   - `plan_status` `ENUM('free','pro','expired') NOT NULL DEFAULT 'free'`
   - `pro_expires_at` `DATETIME NULL`
   - `deletion_requested_at` `DATETIME NULL`
   - `anonymized_at` `DATETIME NULL`
   - `remember_token` `VARCHAR(100) NULL`
   - `created_at`, `updated_at` `TIMESTAMP`
   - *Index:* `(plan_status, pro_expires_at)`

2. **`business_profiles`**
   - `id` `BIGINT UNSIGNED PK`
   - `user_id` `BIGINT UNSIGNED FK -> users.id ON DELETE CASCADE`
   - `business_name_optional` `VARCHAR(120) NOT NULL DEFAULT 'Usaha Saya'`
   - `is_default` `BOOLEAN NOT NULL DEFAULT FALSE`
   - `created_at`, `updated_at`, `deleted_at` `TIMESTAMP NULL`
   - *Catatan:* Profil aktif saat user login disimpan di Laravel Session (`active_business_profile_id`) agar tidak terjadi race condition saat login dari 2 perangkat (HP kasir + Laptop dapur).

3. **`whatsapp_otps`** *(Tabel Baru - Wajib untuk `M01`/`M01B`/`A05`)*
   - `id` `BIGINT UNSIGNED PK`
   - `whatsapp_number` `VARCHAR(20) NOT NULL`
   - `code_hash` `VARCHAR(255) NOT NULL` (Hash 4 digit OTP via `Hash::make` / HMAC-SHA256)
   - `status` `ENUM('pending','sent','verified','failed','expired') NOT NULL DEFAULT 'pending'`
   - `attempts` `TINYINT UNSIGNED NOT NULL DEFAULT 0` (maks 5x percobaan)
   - `expires_at` `DATETIME NOT NULL` (TTL 5 menit)
   - `last_sent_at` `DATETIME NULL` (untuk cooldown 60 detik dengan validasi anti-clock-skew)
   - `verified_at` `DATETIME NULL`
   - `gateway_provider` `VARCHAR(40) NOT NULL DEFAULT 'vexahost'`
   - `gateway_message_id` `VARCHAR(100) NULL`
   - `delivery_latency_ms` `INT UNSIGNED NULL`
   - `ip_address` `VARCHAR(45) NULL`
   - `created_at`, `updated_at` `TIMESTAMP`
   - *Index:* `(whatsapp_number, created_at)`

#### B. Tabel Katalog Produk, HPP & Mesin Harga

4. **`products`**
   - `id` `BIGINT UNSIGNED PK`
   - `business_profile_id` `BIGINT UNSIGNED FK -> business_profiles.id ON DELETE CASCADE`
   - `name` `VARCHAR(120) NOT NULL`
   - `category` `ENUM('Makanan','Minuman','Camilan') NOT NULL DEFAULT 'Makanan'`
   - `offline_price_idr` `INT UNSIGNED NOT NULL`
   - `cached_hpp_idr` `INT UNSIGNED NOT NULL DEFAULT 0`
   - `is_boncos` `BOOLEAN NOT NULL DEFAULT FALSE`
   - `is_sample` `BOOLEAN NOT NULL DEFAULT FALSE` *(menandai produk contoh bawaan `D-02`)*
   - `created_at`, `updated_at`, `deleted_at` `TIMESTAMP NULL`
   - *Index:* `(business_profile_id, deleted_at, is_boncos)`

5. **`product_hpp_items`**
   - `id` `BIGINT UNSIGNED PK`
   - `product_id` `BIGINT UNSIGNED FK -> products.id ON DELETE CASCADE`
   - `group_type` `ENUM('bahan_baku','kemasan') NOT NULL`
   - `item_name` `VARCHAR(120) NOT NULL`
   - `cost_idr` `INT UNSIGNED NOT NULL`
   - `sort_order` `SMALLINT UNSIGNED NOT NULL DEFAULT 0`
   - `created_at`, `updated_at` `TIMESTAMP`

6. **`platforms`**
   - `id` `BIGINT UNSIGNED PK`
   - `code` `VARCHAR(30) UNIQUE NOT NULL` (`shopeefood`, `grabfood`, `gofood`, `maxim`)
   - `name` `VARCHAR(60) NOT NULL`
   - `commission_rate` `DECIMAL(6,4) NOT NULL` (contoh `0.2200`)
   - `fixed_fee_idr` `INT UNSIGNED NOT NULL DEFAULT 0` *(0 di V1 sesuai `D-05`)*
   - `vat_on_commission_rate` `DECIMAL(6,4) NOT NULL DEFAULT 0.0000` *(0 di V1 sesuai `D-05`)*
   - `rounding_step_idr` `SMALLINT UNSIGNED NOT NULL DEFAULT 500`
   - `last_audited_at` `DATE NULL`
   - `audit_note` `VARCHAR(255) NULL`
   - `is_active` `BOOLEAN NOT NULL DEFAULT TRUE`
   - `sort_order` `TINYINT UNSIGNED NOT NULL DEFAULT 0`
   - `updated_at` `TIMESTAMP`

7. **`campaigns`**
   - `id` `BIGINT UNSIGNED PK`
   - `platform_id` `BIGINT UNSIGNED NULL FK -> platforms.id ON DELETE CASCADE` *(NULL = global template berlaku di semua platform, bisa di-override per platform jika dibutuhkan)*
   - `code` `VARCHAR(40) NOT NULL` (`platform_mandatory`, `voucher_standar`, `voucher_premium`, `flash_sale`)
   - `label` `VARCHAR(100) NOT NULL`
   - `description` `VARCHAR(160) NULL`
   - `is_mandatory` `BOOLEAN NOT NULL DEFAULT FALSE`
   - `subsidy_idr` `INT UNSIGNED NOT NULL DEFAULT 0`
   - `promo_rate` `DECIMAL(6,4) NOT NULL DEFAULT 0.0000`
   - `is_active` `BOOLEAN NOT NULL DEFAULT TRUE`
   - `sort_order` `TINYINT UNSIGNED NOT NULL DEFAULT 0`
   - `updated_at` `TIMESTAMP`

8. **`price_calculations`**
   - `id` `BIGINT UNSIGNED PK`
   - `business_profile_id` `BIGINT UNSIGNED FK -> business_profiles.id ON DELETE CASCADE`
   - `product_id` `BIGINT UNSIGNED NULL FK -> products.id ON DELETE SET NULL`
   - `platform_id` `BIGINT UNSIGNED FK -> platforms.id`
   - `product_name_snapshot` `VARCHAR(120) NOT NULL`
   - `offline_price_snapshot_idr` `INT UNSIGNED NOT NULL`
   - `hpp_snapshot_idr` `INT UNSIGNED NOT NULL`
   - `recommended_price_idr` `INT UNSIGNED NOT NULL`
   - `platform_cut_idr` `INT UNSIGNED NOT NULL`
   - `campaign_cut_idr` `INT UNSIGNED NOT NULL`
   - `net_payout_idr` `INT NOT NULL`
   - `net_profit_idr` `INT NOT NULL`
   - `is_loss_alert` `BOOLEAN NOT NULL DEFAULT FALSE`
   - `is_demo_unlock` `BOOLEAN NOT NULL DEFAULT FALSE`
   - `created_at` `TIMESTAMP`
   - *Index:* `(business_profile_id, created_at)`

9. **`calculation_campaigns`**
   - `id` `BIGINT UNSIGNED PK`
   - `calculation_id` `BIGINT UNSIGNED FK -> price_calculations.id ON DELETE CASCADE`
   - `campaign_id` `BIGINT UNSIGNED FK -> campaigns.id`
   - `label_snapshot` `VARCHAR(100) NOT NULL`
   - `deduction_idr` `INT UNSIGNED NOT NULL`

#### C. Tabel Penjualan Harian, Refund & Arus Kas

10. **`daily_sales`**
    - `id` `BIGINT UNSIGNED PK`
    - `business_profile_id` `BIGINT UNSIGNED FK -> business_profiles.id ON DELETE CASCADE`
    - `product_id` `BIGINT UNSIGNED NULL FK -> products.id ON DELETE SET NULL`
    - `product_name_snapshot` `VARCHAR(120) NOT NULL`
    - `sale_date` `DATE NOT NULL`
    - `qty` `INT UNSIGNED NOT NULL`
    - `unit_offline_price_idr` `INT UNSIGNED NOT NULL`
    - `unit_hpp_idr` `INT UNSIGNED NOT NULL`
    - `total_omzet_idr` `BIGINT UNSIGNED NOT NULL`
    - `total_profit_idr` `BIGINT NOT NULL`
    - `created_at`, `updated_at`, `deleted_at` `TIMESTAMP NULL`
    - *Index:* `(business_profile_id, sale_date, deleted_at)`

11. **`daily_refunds`**
    - `id` `BIGINT UNSIGNED PK`
    - `business_profile_id` `BIGINT UNSIGNED FK -> business_profiles.id ON DELETE CASCADE`
    - `product_id` `BIGINT UNSIGNED NULL FK -> products.id ON DELETE SET NULL`
    - `sale_date` `DATE NOT NULL`
    - `item_note` `VARCHAR(150) NOT NULL` (contoh: `Ayam Geprek Sambal Matah (1 porsi)`)
    - `qty` `SMALLINT UNSIGNED NOT NULL DEFAULT 1`
    - `customer_name` `VARCHAR(100) NOT NULL`
    - `order_number` `VARCHAR(60) NOT NULL`
    - `manual_refund_idr` `INT UNSIGNED NOT NULL`
    - `created_at`, `updated_at`, `deleted_at` `TIMESTAMP NULL`
    - *Index:* `(business_profile_id, sale_date, deleted_at)`

12. **`cashflow_days`**
    - `id` `BIGINT UNSIGNED PK`
    - `business_profile_id` `BIGINT UNSIGNED FK -> business_profiles.id ON DELETE CASCADE`
    - `cash_date` `DATE NOT NULL`
    - `opening_balance_idr` `BIGINT NOT NULL DEFAULT 0`
    - `is_opening_manual_override` `BOOLEAN NOT NULL DEFAULT FALSE`
    - `created_at`, `updated_at` `TIMESTAMP`
    - *Unique Index:* `(business_profile_id, cash_date)`

13. **`cashflow_entries`**
    - `id` `BIGINT UNSIGNED PK`
    - `business_profile_id` `BIGINT UNSIGNED FK -> business_profiles.id ON DELETE CASCADE`
    - `cash_date` `DATE NOT NULL`
    - `entry_type` `ENUM('masuk','keluar') NOT NULL`
    - `expense_category` `ENUM('operational','cogs_purchase','other_income') NOT NULL DEFAULT 'operational'` *(memisahkan kas keluar belanja bahan vs operasional di Menu 3 & 4)*
    - `platform_code` `VARCHAR(30) NOT NULL DEFAULT 'offline'` *(pilihan sumber/platform: `offline`, `shopeefood`, `grabfood`, `gofood`, `maxim`, `umum`)*
    - `description` `VARCHAR(150) NOT NULL`
    - `qty` `DECIMAL(10,2) NOT NULL DEFAULT 1.00`
    - `unit_name` `VARCHAR(40) NOT NULL`
    - `is_custom_unit` `BOOLEAN NOT NULL DEFAULT FALSE`
    - `amount_idr` `BIGINT UNSIGNED NOT NULL`
    - `created_at`, `updated_at`, `deleted_at` `TIMESTAMP NULL`
    - *Index:* `(business_profile_id, cash_date, deleted_at)`

14. **`cashflow_units`** *(Tabel Baru - Wajib untuk `A03` & dropdown `M12`)*
    - `id` `BIGINT UNSIGNED PK`
    - `name` `VARCHAR(40) UNIQUE NOT NULL`
    - `is_core` `BOOLEAN NOT NULL DEFAULT FALSE` (`TRUE` untuk 13 satuan terkunci)
    - `is_active` `BOOLEAN NOT NULL DEFAULT TRUE`
    - `sort_order` `SMALLINT UNSIGNED NOT NULL DEFAULT 100`
    - `created_at`, `updated_at` `TIMESTAMP`

#### D. Tabel Pembayaran QRIS, Admin, CMS & Kepatuhan UU PDP

15. **`subscriptions`**
    - `id` `BIGINT UNSIGNED PK`
    - `user_id` `BIGINT UNSIGNED FK -> users.id ON DELETE CASCADE`
    - `invoice_code` `VARCHAR(30) UNIQUE NOT NULL` (format `#QR-YYMMDD-XX`)
    - `plan_code` `VARCHAR(40) NOT NULL DEFAULT 'pro_monthly'`
    - `amount_idr` `INT UNSIGNED NOT NULL` (default `12000`)
    - `duration_days` `SMALLINT UNSIGNED NOT NULL DEFAULT 30`
    - `payment_method` `VARCHAR(30) NOT NULL DEFAULT 'qris'`
    - `gateway_provider` `VARCHAR(40) NOT NULL` (`midtrans`, `xendit`, `duitku`, `manual_static`)
    - `gateway_reference` `VARCHAR(120) UNIQUE NULL`
    - `qris_payload` `TEXT NULL` (EMV QRIS string atau URL gambar QR)
    - `qris_expires_at` `DATETIME NULL` (15 menit setelah create)
    - `status` `ENUM('pending','paid','expired','failed') NOT NULL DEFAULT 'pending'`
    - `user_claimed_paid_at` `DATETIME NULL` *(terisi saat user klik `Saya Sudah Bayar`, memunculkan badge Pending Rekonsiliasi di `A04`)*
    - `paid_at` `DATETIME NULL`
    - `expires_at` `DATETIME NULL`
    - `verified_by_admin_id` `BIGINT UNSIGNED NULL FK -> admins.id ON DELETE SET NULL`
    - `verification_note` `VARCHAR(255) NULL`
    - `created_at`, `updated_at` `TIMESTAMP`
    - *Index:* `(status, user_claimed_paid_at, created_at)`

16. **`payment_webhook_logs`** *(Tabel Baru - Idempotensi Webhook QRIS)*
    - `id` `BIGINT UNSIGNED PK`
    - `subscription_id` `BIGINT UNSIGNED NULL FK -> subscriptions.id ON DELETE SET NULL`
    - `provider` `VARCHAR(40) NOT NULL`
    - `external_event_id` `VARCHAR(120) UNIQUE NOT NULL`
    - `signature_valid` `BOOLEAN NOT NULL DEFAULT FALSE`
    - `payload_json` `JSON NOT NULL`
    - `processed_at` `DATETIME NULL`
    - `created_at` `TIMESTAMP`

17. **`admins`** *(Tabel Baru - Auth Admin Terpisah `GAP-01`)*
    - `id` `BIGINT UNSIGNED PK`
    - `name` `VARCHAR(100) NOT NULL`
    - `email` `VARCHAR(150) UNIQUE NOT NULL`
    - `password` `VARCHAR(255) NOT NULL`
    - `role` `ENUM('superadmin','support') NOT NULL DEFAULT 'superadmin'`
    - `two_factor_secret` `TEXT NULL` *(terenkripsi)*
    - `two_factor_confirmed_at` `DATETIME NULL`
    - `last_login_at` `DATETIME NULL`
    - `created_at`, `updated_at` `TIMESTAMP`

18. **`admin_audit_logs`** *(Tabel Baru - Wajib untuk `A05`)*
    - `id` `BIGINT UNSIGNED PK`
    - `actor_type` `ENUM('admin','system') NOT NULL`
    - `admin_id` `BIGINT UNSIGNED NULL FK -> admins.id ON DELETE SET NULL`
    - `action_code` `VARCHAR(60) NOT NULL` (`APPROVE_QRIS_MANUAL`, `IMPERSONATE_SUPPORT`, `VERIFY_PLATFORM_RATE`, `PROCESS_PDP_DELETE`, `EXTEND_PRO_MANUAL`, `RESET_QUOTA`, `TOGGLE_WA_LOCK`, `UPDATE_CMS`)
    - `target_type` `VARCHAR(60) NOT NULL`
    - `target_id` `BIGINT UNSIGNED NULL`
    - `target_label` `VARCHAR(160) NOT NULL`
    - `reason_note` `VARCHAR(255) NOT NULL`
    - `ip_address` `VARCHAR(45) NULL`
    - `created_at` `TIMESTAMP`
    - *Index:* `(action_code, created_at)`

19. **`app_settings`** *(Tabel Baru - Konfigurasi Dinamis `A04` & `A05`)*
    - `key` `VARCHAR(80) PK`
    - `value` `JSON NOT NULL`
    - `updated_by_admin_id` `BIGINT UNSIGNED NULL FK -> admins.id ON DELETE SET NULL`
    - `updated_at` `TIMESTAMP`
    - *Key bawaan:* `subscription_price_idr` (`12000`), `free_calc_quota` (`2`), `new_wa_registration_locked` (`false`), `active_qris_gateway` (`"midtrans"`), `demo_blur_config` (`{"product_name":"Ayam Geprek Sambal Matah","hpp_idr":14000,"offline_idr":20000,"platform":"shopeefood"}`).

20. **`docs_articles`** *(Tabel Baru - CMS Docs, Kebijakan Privasi & Syarat Ketentuan `D07`-`D09`, `A05`)*
    - `id` `BIGINT UNSIGNED PK`
    - `slug` `VARCHAR(100) UNIQUE NOT NULL`
    - `section` `ENUM('mulai','menu','akun','hukum') NOT NULL`
    - `title` `VARCHAR(160) NOT NULL`
    - `summary` `VARCHAR(255) NOT NULL`
    - `body_markdown` `LONGTEXT NOT NULL`
    - `version` `VARCHAR(20) NOT NULL DEFAULT '1.0'`
    - `effective_date` `DATE NULL`
    - `read_minutes` `TINYINT UNSIGNED NOT NULL DEFAULT 4`
    - `is_published` `BOOLEAN NOT NULL DEFAULT TRUE`
    - `sort_order` `SMALLINT UNSIGNED NOT NULL DEFAULT 0`
    - `updated_by_admin_id` `BIGINT UNSIGNED NULL FK -> admins.id ON DELETE SET NULL`
    - `created_at`, `updated_at` `TIMESTAMP`

21. **`data_deletion_requests`** *(Tabel Baru - Kepatuhan UU PDP No. 27/2022 `GAP-11`, `A05`)*
    - `id` `BIGINT UNSIGNED PK`
    - `user_id` `BIGINT UNSIGNED NULL FK -> users.id ON DELETE SET NULL`
    - `whatsapp_number` `VARCHAR(20) NOT NULL`
    - `requester_name` `VARCHAR(120) NULL`
    - `reason` `VARCHAR(500) NOT NULL`
    - `status` `ENUM('pending','completed','rejected') NOT NULL DEFAULT 'pending'`
    - `processed_by_admin_id` `BIGINT UNSIGNED NULL FK -> admins.id ON DELETE SET NULL`
    - `admin_note` `VARCHAR(255) NULL`
    - `processed_at` `DATETIME NULL`
    - `created_at`, `updated_at` `TIMESTAMP`


---

## 6. Spesifikasi Frontend Lengkap (Design System, Blade, Alpine.js & Tiap Layar)

### 6.1 Design System & Aturan Visual Mutlak (`mockups/rinciin-tokens.css`)

Frontend dibangun dengan **Tailwind CSS v4 (`@tailwindcss/vite`)** dan **Alpine.js 3**. Seluruh warna wajib memakai token di `mockups/rinciin-tokens.css`:

```css
/* Token Utama Rinciin (Light Only) */
--color-shell: #F8F9FA;
--color-canvas: #FAFAFA;
--color-card: #FFFFFF;
--color-soft: #F4F4F5;
--color-subtle: #E4E4E7;
--color-primary: #18181B;
--color-secondary: #52525B;
--color-muted: #71717A;
--color-orange: #EA580C;
--color-orange-bright: #F97316;
--color-orange-text: #C2410C;
--color-surface-orange-soft: #FFF7ED;
--color-border-orange-soft: #FED7AA;
--color-red: #DC2626;
--color-red-dark: #991B1B;
--color-red-bg: #FEF2F2;
--color-red-border: #FECACA;
```

**Aturan Keras UX Ramah Orang Tua & Copywriting:**
1. **Dilarang Total:** background gelap/hitam, warna hijau, kuning, krem/gold Flustra, simbol persen (`%`) di layar merchant/publik/docs, tanda pisah panjang (em-dash U+2014), serta jargon teknis (`SKU`, `COGS`, `Margin %`, `SaaS`).
2. **Bahasa Sehari-hari Pedagang:** Gunakan kata *Harga Offline*, *Modal HPP*, *Potongan Platform*, *Uang Bersih Masuk Kantong*, *Untung Bersih*, *Porsi*, *Alarm Boncos*.
3. **Ukuran Sentuh & Tipografi:**
   - Font utama: `Inter` (`sans`), angka monospaced/tabular: `tabular-nums` (`JetBrains Mono` / `Consolas` fallback untuk nominal besar).
   - Tap target tombol & radio/checkbox: minimal `min-h-[48px]` (`48px`-`56px`).
   - Input uang Rupiah memakai directive Alpine `x-rupiah` (auto-format titik ribuan saat mengetik, menyimpan integer bersih di `hidden` input / payload JSON).
4. **Asset Resmi & Aturan Kotak Putih (`#FFFFFF`):**
   - Logo Rinciin: `assets/logos/rinciin/rinciin-icon-512.png`, `rinciin-icon-192.png`, `rinciin-favicon-64.png`, `rinciin-logo-horizontal.png`. **Setiap kali logo ditempel di atas permukaan oranye atau berwarna, wajib dibungkus wadah `#FFFFFF` rounded squircle** agar kontras tetap aman.
   - Logo 4 Platform + Offline + QRIS: gunakan folder `assets/logos/platforms/clean/*` (ShopeeFood, GrabFood, GoFood, Maxim Food, Warung Offline, QRIS).
   - Foto Hero Landing Desktop: `assets/landing/hand-phone-cutout.png`.

### 6.2 Hierarki Blade Views & Komponen Alpine.js

```text
resources/views/
├── layouts/
│   ├── public.blade.php        # Landing Page M00/D00 + Footer Enterprise
│   ├── docs.blade.php          # Docs Hub, Detail Artikel, Privasi, Syarat & Bantuan
│   ├── auth.blade.php          # Login WA & Verifikasi OTP 4 digit
│   ├── app.blade.php           # Shell Merchant: Sidebar Desktop / 4-Tab Dock Mobile + Header Profil + Support Bar
│   └── admin.blade.php         # Shell Admin: Sidebar A01-A05 Desktop / 4-Tab Bottom Nav Mobile
├── components/
│   ├── rupiah-input.blade.php  # Input nominal berawalan "Rp" + format titik ribuan real-time
│   ├── date-pill.blade.php     # Pemilih tanggal harian (< Kemarin | Kalender | Hari Ini >) [GAP-06]
│   ├── paywall-banner.blade.php# Banner status Gratis (x/2), Pro Aktif, atau Expired [GAP-16]
│   ├── empty-state.blade.php   # State kosong ramah orang tua + 1 CTA [GAP-17]
│   ├── confirm-modal.blade.php # Modal konfirmasi hapus/ubah universal (Alpine)
│   └── docs-search-modal.blade.php # Modal Ctrl+K Docs Hub [GAP-10]
├── public/                     # landing.blade.php, status.blade.php
├── docs/                       # index.blade.php, show.blade.php, privacy.blade.php, terms.blade.php, help.blade.php
├── auth/                       # login.blade.php, verify.blade.php
├── app/
│   ├── calculator/index.blade.php
│   ├── products/index.blade.php, hpp.blade.php
│   ├── sales/index.blade.php, create.blade.php
│   ├── cashflow/index.blade.php, create.blade.php
│   ├── billing/paywall.blade.php, qris.blade.php, success.blade.php, history.blade.php
│   └── profile/edit.blade.php
├── admin/
│   ├── auth/login.blade.php
│   ├── dashboard.blade.php
│   ├── merchants/index.blade.php
│   ├── pricing/index.blade.php
│   ├── billing/index.blade.php
│   └── system/index.blade.php, cms.blade.php
└── errors/                     # 404.blade.php, 500.blade.php, 503.blade.php [GAP-18]
```

### 6.3 Spesifikasi Layar Eksisting & Halaman Tambahan (`GAP-01` s.d. `GAP-18`)

#### Kelompok A: Publik, Docs & Legal
1. **Landing Page + Demo Blur (`M00`, `D00`):**
   - Hero oranye (`#9A3412 -> #EA580C -> #FFEDD5`) tanpa harga langganan & tanpa link brand lain.
   - Desktop: HP di tangan (`hand-phone-cutout.png`) berisi form simulasi demo interaktif (`Pilih Menu`, `Pilih 1 Platform`, `Checklist Promo`) dengan hasil di-blur di balik overlay `Masuk via WhatsApp`; di bawahnya iPhone showcase Menu HPP/Penjualan/Kas; di bawahnya Laptop Web Dashboard showcase; strip konversi; Footer 5 kolom enterprise (`MODUL PRODUK`, `SOLUSI CHANNEL`, `ALUR & AKSES`, `TATA KELOLA & DUKUNGAN`, dan status pill `● Sistem Operasional Normal`).
   - Mobile: langsung tampil form demo interaktif tanpa mockup tangan HP, preview laptop ringkas, daftar fitur hairline, dan footer mobile ringkas.
2. **Docs Hub (`D07`, `M14`) + Detail Artikel & Pencarian `Ctrl+K` (`GAP-10`):**
   - Navbar atas sticky: Logo + badge `DOCS`, search bar `Cari panduan atau pasal... Ctrl K`, link `Dokumentasi`, `Panduan Menu`, `Kebijakan Privasi`, `Syarat & Ketentuan`, CTA `Masuk via WhatsApp`.
   - **Modal Pencarian `Ctrl+K` (`GAP-10`):** Membuka dialog terpusat dengan input autofokus, memanggil `GET /docs/cari?q=...` (debounce 200ms), menampilkan hasil per kategori (`Mulai`, `4 Menu Utama`, `Akun & Usaha`, `Hukum`) lengkap dengan keyboard navigation `↑/↓/Enter`.
   - **Halaman Detail Artikel (`/docs/{slug}` - `GAP-10`):** Mempertahankan layout 3 kolom `D08`/`D09` (Sidebar kiri daftar artikel, konten tengah terformat + contoh hitungan Rupiah tanpa `%` + kotak catatan oranye lembut + navigasi `Sebelumnya` / `Berikutnya`, TOC kanan sticky `DI HALAMAN INI`).
3. **Kebijakan Privasi (`D08`, `M15`) & Syarat Ketentuan (`D09`, `M16`):**
   - Konten di-render dari tabel `docs_articles` (bagian `hukum`) sehingga selalu sinkron dengan CMS Admin `A05`, plus tombol `Unduh .md`.
4. **Halaman Pusat Bantuan & Form Hapus Data UU PDP (`/bantuan` - `GAP-11`):**
   - Layout konsisten dengan `layouts/docs.blade.php`.
   - Bagian 1: 5 FAQ cepat ramah pedagang tua (lupa kode WA, beda kas riil vs laba, cara ubah cabang, kendala QRIS).
   - Bagian 2: Kartu kontak resmi WhatsApp Support & jam operasional.
   - Bagian 3 (Form Permintaan Hapus Akun & Data UU PDP No. 27/2022): Input `Nomor WhatsApp Terdaftar`, `Nama Usaha/Pemilik (Opsional)`, `Alasan Penghapusan`, checkbox konfirmasi `"Saya paham seluruh data produk, HPP, penjualan, dan kas akan dihapus permanen"`. Setelah submit (`POST /bantuan/hapus-data`), tampil banner konfirmasi nomor tiket & antrean masuk ke Admin `A05`.

#### Kelompok B: Auth WhatsApp, Kunci Akses & Paywall QRIS
5. **Login WhatsApp (`M01`, `D00B`) + Layar Terkunci (`GAP-12`):**
   - 1 input utama: prefix `+62` + `Nomor Telepon / WhatsApp` (hanya menerima digit, otomatis buang awalan `0`/`62`), info lembut `"Nomor baru langsung aktif tanpa daftar"`, CTA `Kirim Kode ke WhatsApp`.
   - **State Terkunci (`GAP-12`):** Bila `app_settings.new_wa_registration_locked == true`, saat nomor baru mencoba kirim OTP, tampilkan alert merah lembut (#FEF2F2): *"Pendaftaran nomor WhatsApp baru sedang ditutup sementara untuk pemeliharaan sistem. Akun lama tetap bisa masuk seperti biasa."*
6. **Verifikasi 4 Digit OTP (`M01B`, `D00C`):**
   - 4 kotak digit OTP terpisah dengan auto-focus & paste-4-digits support (`Alpine.js`).
   - Banner `"DEMO SIAP DIBUKA"` muncul otomatis jika `session('pending_demo_calc')` ada.
   - Timer mundur `Kirim ulang kode ke WhatsApp (00:59)` dari `resend_available_at`.
   - State error ramah: kode salah (`"Kode belum cocok, sisa 4 kali coba"`), kedaluwarsa (`"Kode sudah lewat 5 menit, silakan kirim ulang"`), rate limit (`"Terlalu sering salah, coba lagi dalam X menit"`).
7. **Paywall Klik ke-3, Checkout QRIS, Sukses, Expired & Riwayat (`M02`–`M04` + `GAP-03` Desktop & `GAP-16`):**
   - **Mobile & Desktop Parity (`GAP-03`):** Di Desktop, mengakses `/app/langganan` atau menu Pro saat Free/Expired menampilkan kartu terpusat max-width `520px` (atau modal fokus berlatar putih bersih) berisi ringkasan paket **`Rp 12.000 / bulan` Unlimited Semua Menu + Semua Cabang**, tombol `Bayar Rp 12.000 via QRIS` dan `Nanti Dulu`.
   - **Checkout QRIS (`M03` & Desktop):** Menampilkan kartu invoice `#QR-...`, nominal `Rp 12.000`, gambar QRIS crisp berbasis SVG/Canvas (`qrcode`), countdown masa berlaku `14:59` di bawah QR, tombol **`Simpan Gambar QRIS`** (convert canvas/SVG ke file PNG `rinciin-qris-12000.png`), tombol **`Saya Sudah Bayar`**, dan polling latar belakang setiap 5 detik.
   - **State QRIS Kedaluwarsa (`GAP-03`):** Jika timer 15 menit habis sebelum lunas, QR diganti overlay putih bersih bertuliskan *"Kode QRIS sudah kedaluwarsa"* + 1 tombol oranye **`Buat Kode QRIS Baru`**.
   - **State Langganan Expired (`GAP-16`):** Saat `plan_status == 'expired'`, banner tipis oranye-merah muncul di atas app: *"Masa Pro Anda sudah habis. Data lama tetap aman tersimpan. Perpanjang Rp 12.000/bulan untuk lanjut catat hari ini."* Data lama tetap bisa dilihat (read-only), tidak dihapus.
   - **Riwayat Tagihan (`GAP-03`):** Bisa diakses dari kartu status langganan di Profil (`D06`/`M13`), berisi daftar transaksi QRIS (`#QR-...`, tanggal, status `LUNAS`/`PENDING`/`EXPIRED`, tombol buka QR jika masih pending).

#### Kelompok C: 4 Menu Utama Merchant + Profil Header
8. **Menu 1 - Hitung Cepat (`M05`, `M06`, `D01` + `GAP-17`):**
   - Desktop 2 kolom (Kiri: Atur Pilihan Hitung; Kanan: Kartu Hasil Fokus 1 Platform + Hero Orange Top Bar). Mobile 2 langkah bersih (`M05` -> `M06` + tombol `Hitung Ulang / Ganti Pilihan`).
   - Wajib `Pilih Produk` -> `Pilih 1 Platform` (ShopeeFood, GrabFood, GoFood, Maxim Food) -> `Campaign / Voucher / Promo` (baris 1 `Potongan Platform` otomatis aktif & disabled dengan badge `Wajib`).
   - **Riwayat Hitung Terakhir (`GAP-17`):** Kartu ringkas 3-5 hitungan terakhir di bawah/bawah hasil agar user tua tidak perlu membuang kuota hanya untuk melihat ulang angka kemarin.
   - **Empty State (`GAP-17`):** Jika semua produk (termasuk contoh) dihapus user, dropdown diganti kotak ramah dengan tombol `+ Tambah Produk Pertama`.
9. **Menu 2 - Tambah Produk & Rincian HPP (`M07`, `M08`, `D02`, `D03` + `GAP-04`, `GAP-05`):**
   - **Konsistensi Mobile & Desktop (`GAP-04`):** Tambahkan pill `Kategori` (`Makanan`, `Minuman`, `Camilan`) di `M07` Mobile menyamai `D02` Desktop.
   - **Aksi Edit & Hapus Produk (`GAP-04`):** Pada tiap baris `Produk Tersimpan`, tambahkan tombol ikon halus `Ubah` (membuka modal edit `Nama`, `Kategori`, `Harga Offline`) dan `Hapus` (modal konfirmasi: *"Hapus produk ini? Catatan penjualan lama tidak ikut hilang."*).
   - **CRUD Item HPP (`GAP-05` di `M08`/`D03`):** Klik `+ Tambah Bahan Baku` / `+ Tambah Biaya Kemasan` membuka baris/modal input (`Nama Bahan`, `Harga per Porsi Rp`). Tiap item memiliki aksi tap-to-edit dan tombol ikon hapus (`×`), dengan kalkulasi live Total Bahan + Kemasan + Deteksi `Alarm Boncos` sebelum klik `Simpan Rincian HPP`.
10. **Menu 3 - Penjualan & Pendapatan Harian (`M09`, `M10`, `D04` + `GAP-06`, `GAP-07`):**
    - **Pemilih Tanggal (`GAP-06`):** Chip tanggal di header (`02 Des`) interaktif (< tombol mundur 1 hari, klik tanggal buka date picker, > maju maksimal hari ini).
    - **Pemisahan Jelas:** Hero card menampilkan `Terjual (Porsi)`, `Omzet Masuk`, dan **`Pendapatan Bersih Usaha`** (`Omzet - HPP Terpakai - Refund - Operasional Non-Bahan`).
    - **Edit & Hapus Catatan Terjual & Produk Direfund (`GAP-07`):** Ketuk baris `Ayam Geprek (25 porsi)` atau kartu `Produk Direfund` untuk membuka modal edit jumlah/customer/nomor order/nominal manual atau tombol `Hapus Catatan`.
11. **Menu 4 - Arus Kas & Input Detail (`M11`, `M12`, `D05` + `GAP-06`, `GAP-07`, `GAP-08`):**
    - **Modal Set / Koreksi Saldo Awal (`GAP-08`):** Chip `Saldo Awal: Rp 500.000` di dalam hero oranye punya ikon pensil; diklik memunculkan modal input nominal manual (dengan keterangan sumber apakah otomatis carry-over dari kemarin atau sudah diubah manual).
    - **Pilihan Platform & Visual Hijau/Merah:** Input Arus Kas dilengkapi pilihan platform (`Offline / Warung`, `ShopeeFood`, `GrabFood`, `GoFood`, `Maxim Food`, `Umum / Lainnya`). Seluruh **Uang Masuk** dan hasilnya memakai aksen hijau (`#16A34A` / `#15803D`), sedangkan **Uang Keluar** dan hasilnya memakai aksen merah (`#DC2626`). Tombol aksi teks `Ubah` & `Hapus` berwarna hitam (`#18181B`).
    - **Pemilihan Keperluan Uang Keluar (`D-06`):** Saat user memilih `(-) Uang Keluar` di `M12`/`D05`, muncul 2 pill sederhana: **`Operasional / Gas / Lainnya`** (default, memotong Kas & Laba) dan **`Belanja Bahan Baku / Stok`** (memotong Kas Riil saja agar tidak memotong ganda di atas HPP Terpakai).
    - **Layout Desktop Boxed (ala Pesanvo):** Pada viewport desktop, sidebar menempel di belakang latar `#FFF7ED` sedangkan area konten halaman berada di dalam kotak putih membulat (`rounded-2xl`) dengan tombol ciut sidebar di header.
    - **13 Satuan + `Lainnya` (`M12`/`D05`):** Dropdown terkunci 13 satuan; memilih `Lainnya` otomatis menampilkan input teks `"Ketik nama satuan (mis: Karton)"`.
    - **Unduh Rekap Harian (`D05` & `GAP-08`):** Tambahkan tombol `Unduh Rekap Harian (PDF / CSV)` di `M11` Mobile juga (selain di `D05` Desktop).
    - **Edit & Hapus Entri Kas (`GAP-07`):** Tiap item pengeluaran/pemasukan kas dapat diketuk untuk ubah nominal/qty/satuan/keterangan atau dihapus.
12. **Profil & Pengaturan Header-Only (`M13`, `D06` + `GAP-09`):**
    - Hanya dibuka lewat klik avatar/tombol `Profil` di header kanan atas (bukan bottom nav / bukan menu utama sidebar).
    - **Modal `+ Tambah Profil Usaha` & Aksi Kelola Cabang (`GAP-09`):** Menambah profil usaha baru (`Nama Bisnis / Cabang`), switch aktif 1-klik, edit nama cabang, atau hapus cabang cadangan (terproteksi minimal 1 profil harus tetap ada).
    - Mempertahankan kartu ekosistem **`flustra.id`** & **`pesanvo.com`** (khusus di halaman Profil, dilarang di Landing Page), kartu status langganan (`GAP-03` link ke Riwayat Tagihan), dan tombol merah **`Keluar dari Akun (Logout)`**.

#### Kelompok D: Admin Panel (`A01`-`A05`, `AM01`-`AM02` + `GAP-01`, `GAP-02`, `GAP-13`, `GAP-14`, `GAP-15`)
13. **Login Admin (`/admin/login` - `GAP-01`):** Form email + password admin dengan tema White + Orange bersih, rate-limit brute force (5x gagal kunci 15 menit), dan langkah verifikasi 2FA opsional jika `ADMIN_REQUIRE_2FA=true`.
14. **Banner Mode Support (`GAP-02`):** Saat admin masuk sebagai merchant dari `A02`, muncul pita merah-oranye tipis di paling atas `layouts/app.blade.php`: **`MODE SUPPORT ADMIN · Melihat akun: Warung Bu Sari (+62 812-8845-2190)`** + tombol **`Kembali ke Admin Panel`**.
15. **Modal Operasional & CMS Admin (`GAP-13`, `GAP-14`):**
    - `A02`: Modal alasan audit wajib diisi saat klik `Perpanjang Pro (+30 Hari)`, `Reset Kuota (0/2)`, atau `Hapus Akun UU PDP`.
    - `A03`: Modal Edit Tarif Platform (Faktor Komisi, Fee Tetap opsional, Pembulatan Rp, Catatan Audit Settlement, Tanggal Cek) & Modal Edit Campaign Global (Subsidi Rp / Promo Rate / Status Aktif).
    - `A04`: Modal Edit Harga Paket & Kuota Gratis + Modal `Konfirmasi Lunas QRIS` (input Nomor Referensi Mutasi + catatan -> audit `APPROVE_QRIS_MANUAL`) + Modal `Struk / Detail Tagihan`.
    - `A05` + `GAP-14`: Drawer `Uji Kirim Kode OTP WhatsApp`, konfirmasi `Kunci Akses Sementara`, dan sub-halaman **`/admin/sistem/cms`** berisi Editor Markdown Artikel Docs (`Kelola Docs`), Editor Pasal Kebijakan Privasi & Syarat Ketentuan berversi (`Edit Pasal`), serta form ubah produk contoh `Demo Blur` (`Ganti Menu`).
16. **Mobile Admin Companion (`AM01`-`AM05` - `GAP-15`):**
    - Memastikan keempat tab bottom nav berfungsi penuh di layar HP (`393px`): `Ringkasan` (`AM01`), `Merchant` (`AM02`), `Tarif` (`AM03`: edit cepat faktor 4 platform & promosi satuan), `QRIS` (`AM04`: antrean pending + tombol `Konfirmasi Lunas`), serta akses ke `WA OTP & Kunci Akses` (`AM05`) lewat chip header admin.

---

## 7. Spesifikasi Backend Lengkap (Struktur Laravel 12, Endpoint, Validasi, Jobs & State Machine)

### 7.1 Struktur Direktori Aplikasi Laravel 12

Mengikuti standar `laravel-service-architecture` (Pesanvo / Flustra):

```text
app/
├── Console/Commands/
│   ├── CreateAdminCommand.php          # `php artisan rinciin:admin:create` dari .env
│   ├── ExpireProSubscriptionsCommand.php
│   └── SendSubscriptionRemindersCommand.php
├── Enums/
│   ├── PlanStatus.php                  # free | pro | expired
│   ├── SubscriptionStatus.php          # pending | paid | expired | failed
│   ├── HppGroupType.php                # bahan_baku | kemasan
│   ├── CashflowEntryType.php           # masuk | keluar
│   ├── CashflowExpenseCategory.php     # operational | cogs_purchase | other_income
│   └── AuditActionCode.php
├── Http/
│   ├── Controllers/
│   │   ├── Public/                     # LandingController, DemoController, DocsController, SupportController
│   │   ├── Auth/                       # WhatsAppAuthController
│   │   ├── App/                        # CalculatorController, ProductController, ProductHppController,
│   │   │                               # SalesController, RefundController, CashflowController,
│   │   │                               # BillingController, ProfileController
│   │   ├── Admin/                      # AdminAuthController, DashboardController, MerchantController,
│   │   │                               # PricingEngineController, BillingAdminController, SystemAdminController, CmsController
│   │   └── Webhooks/                   # QrisWebhookController
│   ├── Middleware/
│   │   ├── EnsureActiveBusinessProfile.php
│   │   ├── EnsureProSubscription.php
│   │   ├── EnsureNotAdminImpersonatingConflict.php
│   │   └── VerifyQrisWebhookSignature.php
│   └── Requests/                       # FormRequest terdedikasi per aksi (validasi + pesan bahasa Indonesia ramah)
├── Jobs/
│   ├── SendWhatsAppOtpJob.php          # Queue: `high`, tries=3, backoff=[5,15,60]
│   ├── SendWhatsAppNotificationJob.php # Queue: `default` (reminder H-2, konfirmasi Pro aktif)
│   └── ProcessQrisWebhookJob.php       # Queue: `default`
├── Models/                             # 21 Eloquent Models dengan casts ketat & SoftDeletes pada master/transaksi
└── Services/
    ├── Auth/WhatsAppOtpService.php
    ├── Billing/
    │   ├── EntitlementService.php
    │   ├── SubscriptionBillingService.php
    │   └── Gateways/
    │       ├── PaymentGatewayInterface.php
    │       ├── GatewayRegistry.php
    │       ├── MidtransQrisGateway.php
    │       ├── XenditQrisGateway.php
    │       └── ManualStaticQrisGateway.php
    ├── Ledger/
    │   ├── HppService.php
    │   ├── DailyLedgerService.php
    │   └── CashflowExportService.php
    ├── Onboarding/OnboardingStarterService.php
    ├── Pricing/PricingEngineService.php
    ├── Providers/WhatsApp/
    │   ├── WhatsAppGatewayInterface.php
    │   └── VexaHostWhatsAppGateway.php
    └── Compliance/AccountDeletionService.php
```

### 7.2 Kontrak JSON Endpoint & Validasi Kunci

#### 1. `POST /masuk/kirim-kode` (`WhatsAppAuthController@sendOtp`)
- **Validasi (`SendOtpRequest`):** `whatsapp_number` wajib, angka 9-15 digit setelah normalisasi `08... -> 628...`.
- **Logika:**
  1. Cek `app_settings('new_wa_registration_locked')`: bila `true` DAN nomor belum ada di `users`, return `403` + `ERR_WA_LOCKED`.
  2. Cek `whatsapp_otps` terbaru untuk nomor tersebut. Jika `last_sent_at` ada, **verifikasi `$otp->last_sent_at->isPast()`** terlebih dahulu (cegah bug clock-skew penguncian permanen); bila selisih `< 60` detik return `429` + `ERR_OTP_COOLDOWN` beserta `retry_after_seconds`.
  3. Generate 4 digit OTP (`random_int(1000, 9999)` untuk produksi; `0000` terlarang), simpan hash ke `whatsapp_otps` (`expires_at = now()->addMinutes(5)`).
  4. Dispatch `SendWhatsAppOtpJob` di queue `high` (atau sync jika driver dev). `last_sent_at` baru ditulis setelah gateway mengembalikan sukses.

#### 2. `POST /app/hitung-cepat` (`CalculatorController@calculate`)
- **Payload Request (`CalculatePriceRequest`):**
  ```json
  {
    "product_id": 12,
    "platform_code": "shopeefood",
    "campaign_ids": [1, 2]
  }
  ```
- **Aturan Validasi:**
  - `product_id`: wajib ada dan dimiliki oleh `active_business_profile_id` (cegah IDOR!).
  - `platform_code`: wajib ada dan `is_active = true` di `platforms`.
  - `campaign_ids`: array opsional; backend **selalu memaksa memasukkan** seluruh campaign dengan `is_mandatory = true` meskipun dicoba dilepas di client.
- **Response (`200 OK`):**
  ```json
  {
    "calculation_id": 841,
    "product": {"id": 12, "name": "Ayam Geprek Sambal Matah", "offline_price_idr": 20000, "hpp_idr": 14000},
    "platform": {"code": "shopeefood", "name": "ShopeeFood"},
    "result": {
      "recommended_price_idr": 28500,
      "platform_cut_idr": 6300,
      "campaign_cut_idr": 2000,
      "net_payout_idr": 20200,
      "net_profit_idr": 6200,
      "is_loss_alert": false,
      "hpp_is_zero_warning": false
    },
    "quota": {"plan_status": "free", "free_calc_used": 1, "free_calc_quota": 2}
  }
  ```
- **Response Paywall (`402 Payment Required` jika AJAX / Redirect `/app/langganan` jika form submit):**
  ```json
  {
    "code": "ERR_QUOTA_EXCEEDED",
    "message": "Jatah gratis 2x hitung sudah habis. Aktifkan Rinciin Pro Rp 12.000/bulan untuk hitung tanpa batas.",
    "paywall_url": "/app/langganan"
  }
  ```

#### 3. `POST /app/arus-kas/entri` (`CashflowController@store`)
- **Payload & Validasi (`StoreCashflowEntryRequest`):**
  - `cash_date`: `date`, `before_or_equal:today`
  - `entry_type`: `in:masuk,keluar`
  - `expense_category`: wajib `in:operational,cogs_purchase` jika `keluar`; otomatis `other_income` jika `masuk`
  - `description`: `required|string|max:150`
  - `qty`: `required|numeric|gt:0|max:999999`
  - `unit_name`: `required|string|max:40` (jika dropdown = `Lainnya`, wajib ambil dari `custom_unit_name`)
  - `amount_idr`: `required|integer|min:100|max:1000000000`

#### 4. Kamus Kode Error Terstandar
| Error Code | HTTP | Kapan Terjadi & Pesan Ramah User |
| :--- | :---: | :--- |
| `ERR_WA_LOCKED` | `403` | Toggle `Kunci Akses` di `A05` aktif dan nomor WA baru mencoba masuk. |
| `ERR_OTP_COOLDOWN` | `429` | Klik kirim ulang OTP sebelum 60 detik. |
| `ERR_OTP_INVALID` | `422` | Salah input 4 digit kode OTP (tampilkan sisa kesempatan). |
| `ERR_OTP_MAX_ATTEMPTS` | `429` | Salah 5x berturut-turut -> wajib tunggu 10 menit / kirim ulang kode baru. |
| `ERR_QUOTA_EXCEEDED` | `402` | User Free menekan `Buatkan Harga Jual` untuk klik ke-3. |
| `ERR_PRO_REQUIRED` | `402` | User Free/Expired mengakses `Rincian HPP`, `Penjualan`, atau `Arus Kas`. |
| `ERR_QRIS_EXPIRED` | `410` | User mengecek/klaim invoice QRIS yang lewat batas 15 menit. |
| `ERR_LAST_BUSINESS_PROFILE` | `422` | User mencoba menghapus satu-satunya profil usaha tersisa. |
| `ERR_GATEWAY_UNAVAILABLE` | `503` | VexaHost WA Gateway / QRIS API timeout (job tetap di-retry di queue). |

### 7.3 State Machine Inti

#### A. Siklus Akun & Entitlement (`users.plan_status`)
```mermaid
stateDiagram-v2
    [*] --> Free_0 : Verifikasi WA Baru + Auto-Seed Contoh
    Free_0 --> Free_1 : Hitung Cepat Klik ke-1
    Free_1 --> Free_2_Locked : Hitung Cepat Klik ke-2
    Free_2_Locked --> Pro_Active : Bayar QRIS Lunas (Webhook atau Approve Admin)
    Free_0 --> Pro_Active : Bayar QRIS Lunas (Buka HPP/Penjualan/Kas)
    Free_1 --> Pro_Active : Bayar QRIS Lunas
    Pro_Active --> Pro_Active : Perpanjang Sebelum Habis (+30 Hari dari pro_expires_at)
    Pro_Active --> Expired_ReadOnly : Scheduler Lewat pro_expires_at
    Expired_ReadOnly --> Pro_Active : Bayar QRIS Ulang / Perpanjang Admin
```

#### B. Siklus Tagihan QRIS (`subscriptions.status`) - Anti Race-Condition
- Setiap pembaharuan status dari `pending` ke `paid` (baik lewat **Webhook Gateway** maupun **Admin `Konfirmasi Lunas`**) wajib membungkus transaksi DB dengan `Cache::lock("sub_settle:{$subscription->id}", 10)` dan `DB::transaction()` + `lockForUpdate()`.
- Jika `status` sudah `paid`, eksekusi kedua otomatis diabaikan (idempotent), sehingga masa aktif `pro_expires_at` tidak pernah bertambah 2 kali (`+60 hari`).
- Rumus perpanjangan: jika `user.pro_expires_at` masih di masa depan (`isFuture()`), tambah `+30 hari` dari `pro_expires_at`; jika sudah lewat/null, set `now()->addDays(30)`.

### 7.4 Jobs & Penjadwal (`routes/console.php`)

| Tugas / Job | Jadwal / Queue | Fungsi |
| :--- | :--- | :--- |
| `SendWhatsAppOtpJob` | Queue `high` (`tries=3`, `backoff=[5,15,60]`) | Kirim kode 4 digit ke VexaHost WA Gateway (`timeout 10s`). |
| `SendWhatsAppNotificationJob` | Queue `default` (`tries=3`, `backoff=[10,30,120]`) | Kirim pesan pengingat H-2 dari Admin `A01` atau konfirmasi langganan Pro aktif. |
| `rinciin:subscriptions:expire` | Cron tiap jam (`hourly()`) | Ubah `plan_status = 'expired'` jika `pro_expires_at < now()`. |
| `rinciin:qris:expire-pending` | Cron tiap 5 menit | Ubah `subscriptions.status = 'expired'` bila `status = 'pending'` dan `qris_expires_at < now()` (kecuali jika sudah ada klaim `user_claimed_paid_at` yang menunggu cek manual admin hingga maksimal 24 jam). |
| `rinciin:otp:prune` | Cron harian `02:00 WIB` | Hapus OTP lama `> 30 hari` (menjaga efisiensi storage & UU PDP). |

---

## 8. Integrasi Eksternal, Keamanan, UU PDP & Deployment Server 4

### 8.1 Integrasi VexaHost WhatsApp Gateway (`wa.vexahostcloud.my.id`)

Mengikuti kontrak terverifikasi di `D:\Project - VexaHost\vexahost - wagateway\routes\api.php`:
- **Base URL:** `config('services.vexahost_wa.base_url')` (`https://wa.vexahostcloud.my.id`)
- **Endpoint Pengiriman:** `POST /api/v1/messages/text`
- **Header Wajib:** `X-Api-Key: {config('services.vexahost_wa.api_key')}`, `Accept: application/json`
- **Payload:**
  ```json
  {
    "to": "6281288452190",
    "message": "Kode masuk Rinciin Anda: *4829*\nBerlaku 5 menit. Jangan berikan kode ini kepada siapa pun."
  }
  ```
- Catat `delivery_latency_ms` dan `gateway_message_id` ke `whatsapp_otps` untuk ditampilkan secara real-time di dasbor `A05` & `AM01`.

### 8.2 Integrasi QRIS Payment Gateway (PAL) & Fallback Manual

Mengadopsi pola `PaymentGatewayInterface` milik Pesanvo:
- **Method Kontrak:**
  - `createQrisCharge(Subscription $sub): QrisChargeResult` -> mengembalikan `gateway_reference`, `qris_payload` (string/QR URL), `qris_expires_at`.
  - `queryChargeStatus(Subscription $sub): GatewayPaymentStatus` -> dipanggil oleh tombol `Saya Sudah Bayar` sebelum melempar ke antrean manual.
  - `verifyWebhookSignature(Request $request): bool` -> verifikasi HMAC-SHA512/SHA256 atau callback token resmi gateway.
- **Konfigurasi Lingkungan:** Kunci API gateway dan key VexaHost disimpan di Coolify Environment Variables dan **hanya** diakses melalui `config/services.php` (dilarang memanggil `env()` langsung di controller/service karena akan `null` saat `php artisan config:cache`).

### 8.3 Keamanan & Kepatuhan UU PDP No. 27/2022

1. **Isolasi Multi-Profil (Anti-IDOR):** Setiap query pada `products`, `price_calculations`, `daily_sales`, `daily_refunds`, `cashflow_days`, dan `cashflow_entries` wajib terikat oleh Global Scope / Policy yang memverifikasi `business_profile.user_id === Auth::id()`.
2. **Keamanan OTP & Brute Force:** Rate limit per IP (maks 10 request/menit) & per nomor WA (cooldown 60 detik, maks 5 OTP per jam). Password admin di-hash Bcrypt/Argon2id.
3. **Proses Penghapusan Data UU PDP (`AccountDeletionService`):**
   - Dapat diajukan oleh user di `/bantuan` (`GAP-11`) atau langsung oleh admin di `A02`/`A05`.
   - Saat dieksekusi (`PROCESS_PDP_DELETE`): menghapus seluruh `products`, `product_hpp_items`, `price_calculations`, `daily_sales`, `daily_refunds`, `cashflow_days`, `cashflow_entries`, dan `business_profiles`; meng-anonimkan kolom `users` (`whatsapp_number = "deleted_{id}_{timestamp}"`, `full_name_optional = null`, `email_optional = null`, `anonymized_at = now()`); menyimpan hanya catatan pajak invoice `subscriptions` yang diwajibkan hukum akuntansi tanpa PII pribadi; serta mencatat log permanen ke `admin_audit_logs`.

### 8.4 Arsitektur Deployment Coolify di Server 4 (`43.173.37.221`)

Selaras dengan praktik terbaik `laravel-service-architecture` untuk deployment Coolify (`v4.7.10`):
1. **Layanan di Project Coolify `Rinciin`:**
   - **App Container:** Dockerfile / Nixpacks PHP 8.2 + Node 20 (untuk `npm run build` Vite) + Nginx/PHP-FPM + Supervisor (menjalankan `php-fpm`, `nginx`, `queue:work redis --queue=high,default`, dan `schedule:run` loop).
   - **Database:** MySQL 8.0 standalone service di network `coolify` internal (bukan `127.0.0.1`).
   - **Cache & Queue:** Redis 7 standalone service di network `coolify`.
2. **Environment & Logging Produksi:**
   - `APP_ENV=production`, `APP_DEBUG=false` (dipaksa di `AppServiceProvider::boot()`).
   - `LOG_CHANNEL=stderr` agar seluruh stack trace langsung terbaca di API/dashboard logs Coolify.
   - `ADMIN_REQUIRE_2FA=false` saat bootstrap awal (bisa diaktifkan `true` setelah superadmin mengaitkan authenticator).
   - **Post-Deploy Command:**
     `php artisan migrate --force && php artisan db:seed --class=RinciinCoreSeeder --force && php artisan rinciin:admin:create && php artisan optimize`
     *(Menjamin 4 platform, 4 campaign global, 13 satuan terkunci, artikel Docs/Privasi/Syarat awal, dan akun Superadmin Ryan/Yudhis langsung siap pakai begitu container hidup.)*

---

## 9. Acceptance Criteria (QA Checklist) & Fase Pembangunan

### 9.1 Acceptance Criteria Wajib Lulus Sebelum Rilis (`PHPUnit` / Feature Tests)

1. **`test_landing_demo_unlocks_without_burning_free_quota`:** User isi demo blur di `/`, login WA nomor baru (`M01` -> `M01B`), masuk ke `/app/hitung-cepat` dengan hasil demo terbuka utuh dan `free_calc_used` masih `0`, serta memiliki 1 produk contoh (`is_sample = true`).
2. **`test_pricing_engine_matches_mockup_numbers_exactly`:** Input Offline `20000`, HPP `14000`, ShopeeFood `0.220`, Voucher Standar `2000` menghasilkan Harga Jual `28500`, Potongan `6300`, Voucher `2000`, Masuk Kantong `20200`, Untung `+6200`, `is_loss_alert = false`, tanpa simbol `%`.
3. **`test_paywall_triggers_on_third_calculation_and_pro_routes`:** Klik ke-1 & ke-2 berhasil (`free_calc_used = 2`); klik ke-3 mengembalikan `402` / redirect ke Paywall `/app/langganan`; akses langsung `/app/produk/{id}/hpp`, `/app/penjualan`, `/app/arus-kas` oleh user Free ditolak ke Paywall.
4. **`test_cashflow_cogs_purchase_does_not_double_count_profit`:** Catat terjual 25 porsi (Omzet `500000`, HPP Terpakai `350000`), tambah `cashflow_entries` keluar Rp `50000` berkategori `cogs_purchase` (Belanja Ayam), plus Rp `25000` berkategori `operational` (Gas LPG) dan Refund `20000`. Verifikasi: **Laba Bersih Menu 3** = `500000 - 350000 - 20000 - 25000 = 105000` (tidak dobel potong `50000`), sedangkan **Saldo Kas Akhir Menu 4** turun penuh oleh `50000 + 25000 + 20000`!
5. **`test_opening_balance_carries_over_from_previous_day`:** Saldo Akhir tanggal `2026-12-02` sebesar `Rp 637.500` otomatis menjadi `Saldo Awal` tanggal `2026-12-03` tanpa input ulang, dan bisa di-override manual.
6. **`test_qris_webhook_and_manual_approve_are_idempotent`:** Webhook gateway dan klik admin `Konfirmasi Lunas` yang masuk bersamaan hanya menambah `pro_expires_at` tepat `+30 hari` (tidak `+60 hari`), serta membuka akses seluruh `business_profiles` user tersebut.
7. **`test_wa_lock_blocks_only_new_numbers`:** Saat toggle `Kunci Akses` di `A05` aktif, nomor baru mendapat `403 ERR_WA_LOCKED`, sedangkan nomor yang sudah ada di `users` tetap bisa menerima OTP dan login.
8. **`test_impersonation_and_idor_isolation`:** User A tidak bisa melihat/edit/hapus produk atau transaksi User B (`403`/`404`). Admin impersonation mencatat `IMPERSONATE_SUPPORT` di `admin_audit_logs` dan mengembalikan admin ke `/admin` saat keluar.

### 9.2 Urutan Fase Eksekusi Pembangunan

| Fase | Fokus Utama | Output Deliverable |
| :--- | :--- | :--- |
| **Fase 0** | Lengkapi Mockup Tambahan (opsional visual) & Init Repo Laravel 12 | Skaffold repo Laravel 12 + `rinciin-tokens.css` Tailwind v4 + 21 migrations + `RinciinCoreSeeder` (4 platform, 4 campaign, 13 satuan, docs awal) + mockup layar missing (`GAP-01`, `GAP-03`, `GAP-10`, `GAP-11`, `AM03`-`AM05`). |
| **Fase 1** | Core Engine, Auth WA & Landing Demo Blur | `PricingEngineService`, `VexaHostWhatsAppGateway`, Login & Verifikasi OTP 4 digit (`M01`/`M01B`), Onboarding 1 produk contoh, Landing Page Demo Blur continuity (`M00`/`D00`). |
| **Fase 2** | 4 Menu Utama Merchant + Profil Header | Menu 1 (`Hitung Cepat` + riwayat), Menu 2 (`Tambah Produk` + `Rincian HPP` CRUD lengkap), Menu 3 (`Penjualan` + `Catat Terjual & Refund` + Date Picker), Menu 4 (`Arus Kas` + carry-over saldo awal + `Input Detail` + export PDF/CSV), Profil & Multi-Usaha. |
| **Fase 3** | Paywall, QRIS Gateway PAL & Entitlements | Paywall Mobile & Desktop (`M02`/`GAP-03`), QRIS dinamis + Save PNG + Webhook idempotent + Fallback klaim `Saya Sudah Bayar` + Cron auto-expire. |
| **Fase 4** | Admin Panel Lengkap, Docs Hub, Legal & Mobile Admin | `A01`-`A05` + `AM01`-`AM05`, `/admin/login`, Support Impersonation Bar, Modal Audit Alasan, Sandbox Uji Rumus, CMS Editor Docs/Legal/Demo, Pusat Bantuan & Hapus Data UU PDP. |
| **Fase 5** | QA Otomatis, Hardening & Deploy Coolify Server 4 | Seluruh Feature/Unit tests hijau, cek anti-`%`/anti-em-dash/mobile `393px`, deploy ke `43.173.37.221` Coolify + SSL `rinciin.com` + verifikasi `/health` & transaksi uji coba live. |
