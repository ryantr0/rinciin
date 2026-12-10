# PRD Panel Admin & Pusat Intelijen Customer Rinciin (`PRD_ADMIN_RINCIIN`)

**Versi Dokumen:** 2.0 (Full Admin Setup & Customer 360 Intelligence)  
**Target Domain:** `https://rinciin.com/admin` (`dev.rinciin.com/admin` · `staging.rinciin.com/admin`)  
**Stack:** Laravel 12 Monolith · PHP 8.2+ · MySQL 8.0 · Blade + Tailwind CSS v4 (`resources/css/app.css`) + Alpine.js 3 · SweetAlert2 · DomPDF  
**Sumber Referensi Ekosistem Ryan:**  
- **User Dashboard Rinciin (`resources/views/components/layouts/app.blade.php`)**: Identitas visual 1:1 (boxed desktop window, theme-reactive solid sidebar, Light/Dark True Black mode, 4 tema brand, Mobile Liquid Glass dock/header, tipografi bersih tanpa bold berlebih).  
- **Pesanvo (`D:\Project - Flustra.id\pesanvo`)**: Action Center (`Perlu Tindakan`), Analitik Akuisisi & Konversi per Channel, MRR/ARR/Churn Revenue Analytics, Pemblokiran Akun teraudit, Pengumuman In-App, Status Layanan & Insiden.  
- **Flustra Admin Panel (`D:\Project - Flustra.id\flustra-adminpanel`)**: Profil Customer 360° multi-tab, CRM Tags & Pinned Notes, Customer Usage & Quota Monitor, Security & Error Center, Health Check.  
- **VexaHost (`D:\Project - VexaHost\vexahost`)**: WA Broadcast tersegmentasi + Export Kontak Darurat CSV, Webhook Logs Explorer & Rekonsiliasi, Template Notifikasi & Log Impersonasi.

---

## Daftar Isi

1. [Ringkasan Eksekutif & Audit Kondisi Saat Ini](#1-ringkasan-eksekutif--audit-kondisi-saat-ini)
2. [Prinsip UX & Keselarasan Desain 1:1 dengan Dashboard User](#2-prinsip-ux--keselarasan-desain-11-dengan-dashboard-user)
3. [Arsitektur Informasi, Navigasi Sidebar & Peta Menu Admin](#3-arsitektur-informasi-navigasi-sidebar--peta-menu-admin)
4. [Spesifikasi Modul Inti 1: Pusat Data Pelanggan & CRM 360° (Prioritas Utama)](#4-spesifikasi-modul-inti-1-pusat-data-pelanggan--crm-360-prioritas-utama)
5. [Spesifikasi Modul Inti 2: Dasbor Eksekutif & Action Center (Perlu Tindakan)](#5-spesifikasi-modul-inti-2-dasbor-eksekutif--action-center-perlu-tindakan)
6. [Spesifikasi Modul Inti 3: Keuangan, Tagihan, Webhook Mayar V2 & Voucher](#6-spesifikasi-modul-inti-3-keuangan-tagihan-webhook-mayar-v2--voucher)
7. [Spesifikasi Modul Inti 4: Mesin Harga 4 Platform & Konfigurasi Fitur User](#7-spesifikasi-modul-inti-4-mesin-harga-4-platform--konfigurasi-fitur-user)
8. [Spesifikasi Modul Inti 5: Komunikasi WA, Broadcast, CMS & Status Layanan](#8-spesifikasi-modul-inti-5-komunikasi-wa-broadcast-cms--status-layanan)
9. [Spesifikasi Modul Inti 6: Pengaturan Sistem, Keamanan, Tim Admin & Kesehatan Server](#9-spesifikasi-modul-inti-6-pengaturan-sistem-keamanan-tim-admin--kesehatan-server)
10. [Evolusi Skema Database MySQL 8.0 & Migrasi](#10-evolusi-skema-database-mysql-80--migrasi)
11. [Peta Rute Lengkap (`routes/admin.php`) & Arsitektur Controller](#11-peta-rute-lengkap-routesadminphp--arsitektur-controller)
12. [Keamanan, Kepatuhan UU PDP & Batasan Teknis](#12-keamanan-kepatuhan-uu-pdp--batasan-teknis)
13. [Rencana Eksekusi Bertahap (Phase 1 s.d. Phase 5) & Acceptance Criteria QA](#13-rencana-eksekusi-bertahap-phase-1-sd-phase-5--acceptance-criteria-qa)

---

## 1. Ringkasan Eksekutif & Audit Kondisi Saat Ini

Panel Admin Rinciin saat ini sudah memiliki fondasi awal (autentikasi guard `admin`, `DashboardController`, `MerchantController`, `PricingEngineController`, `BillingAdminController`, `SystemAdminController`, `CmsController`), namun masih bersifat MVP dasar dan memiliki beberapa kesenjangan penting untuk operasi SaaS penuh:

| Aspek | Kondisi Saat Ini di `/admin` | Target Full Setup (PRD V2) |
| :--- | :--- | :--- |
| **Tampilan & Layout UI** | `layouts/admin.blade.php` masih pakai background pucat `#FFF7ED`, tanpa 4 tema/Dark mode, heading `font-extrabold`/`font-bold`, belum menyatu dengan UI user terbaru. | **100% identik dengan User Dashboard (`app.blade.php`)**: solid brand sidebar, inset `.rinciin-main-frame`, Light/Dark True Black mode + 4 tema, Mobile Liquid Glass header & dock, `font-normal` bersih. |
| **Kedalaman Data Customer** | `MerchantController@show` hanya membaca **outlet ke-1** (`businessProfiles->first()`) dan ringkasan kas hari ini saja; belum ada log hitungan, transaksi lintas cabang, catatan internal, tag CRM, atau riwayat WA/login. | **Customer 360° lengkap lintas seluruh cabang**: KPI seluruh outlet, HPP & produk per cabang, transaksi penjualan/refund/arus kas 30 hari & lifetime, simulasi harga, billing & LTV, kuota 4 menu, CRM Notes & Tags, WA Follow-up, serta Reset PIN/Password/Blokir akun. |
| **Segmentasi & Growth** | Baru ada filter `Semua`, `Pro`, `Gratis`, `Boncos`, dan breakdown `acquisition_source` sederhana di `/admin/merchant`. | **11 segmen cepat** (termasuk `Gratis Mentok 2/2`, `Akan Habis <= 3 Hari`, `Pro Expired`, `Zombie Belum Transaksi`, `Multi-Cabang`), **Funnel Konversi per Sumber Akuisisi** (`% Konversi ke Pro` seperti Pesanvo), dan ekspor segmen CSV. |
| **Keuangan & Payment Ops** | Rekap bulan ini + daftar `subscriptions` + konfirmasi QRIS manual; payload `payment_webhook_logs` Mayar V2 belum bisa dilihat di UI, belum ada tren MRR 12 bulan & promo/voucher. | **Revenue & MRR/ARR 12 Bulan + Churn Rate** (Pesanvo pattern), **Webhook Inspector & Rekonsiliasi Mayar 1-Klik** (VexaHost pattern), Manajemen Paket Multi-Durasi & **Voucher / Kode Promo** + **Rekanan/VIP Grant**. |
| **Komunikasi & Dukungan** | Baru ada kirim pengingat WA individual untuk user expiring di dashboard. | **WA Broadcast Tersegmentasi** ke WA Gateway VexaHost + Template pesan siap pakai + **Log Pesan WA & OTP** + **Pengumuman In-App Merchant** + **Export Kontak Darurat CSV**. |
| **Pengaturan Sistem & Ops** | Hanya toggle kunci nomor baru, VexaHost config, test WA, UU PDP pending list, 25 audit log, dan CMS Docs/Demo Blur. | Tambah **Action Center (`Perlu Tindakan`)**, **System Health Check** (WA latency, Mayar API, queue `jobs`/`failed_jobs`, pemakaian storage WebP), **Tim Admin + RBAC + 2FA**, **Mode Maintenance**, dan **Status Insiden (`/status`)**. |

---

## 2. Prinsip UX & Keselarasan Desain 1:1 dengan Dashboard User

> **Aturan Mutlak**: Saat Ryan berpindah dari dashboard merchant (`/app/...`) ke panel admin (`/admin/...`), struktur frame, warna tema, ketebalan huruf, komponen kartu, dan navigasi mobile harus terasa seperti **satu aplikasi yang sama**.

### 2.1 Struktur Frame Desktop & Mobile
1. **Desktop (`>= 1024px`) — Boxed Inset Shell**:
   - Lapisan luar `body.rinciin-app-shell` memakai warna tema solid (`var(--rinciin-brand)` / default `#EA580C`).
   - **Sidebar Kiri (`.panel-sidebar`, lebar `w-72`)**:
     - Header logo Rinciin dalam kotak putih `.rinciin-logo-plate` + label kecil `ADMIN` (`rounded-full bg-white/15 text-white border border-white/25`).
     - Menu navigasi sidebar dengan item aktif berlatar `#FFFFFF` dan teks warna tema (`var(--rinciin-brand)`), dan item pasif `text-white/90 hover:bg-white/15` (sama persis dengan `app.blade.php`!).
     - Sidebar dapat diciutkan (`alihCiut()`) melalui tombol panel di kiri header atas, status tersimpan di `localStorage.rinciinAdminSidebarCiut`.
     - Footer sidebar menampilkan kartu ringkas profil Admin yang login (inisial/avatar bulat putih, nama admin, role `Superadmin`/`Support`, klik ke halaman **Profil & Tampilan Admin**).
   - **Running Strip Atas (`x-admin-status-ticker`)**: Menggantikan posisi strip platform di atas `.rinciin-main-frame`, menampilkan status singkat real-time dengan warna kontras bersih langsung di atas latar tema (contoh: status VexaHost WA, Mayar V2, jumlah antrean `Perlu Tindakan`, jumlah merchant online/aktif hari ini). *Bisa dimatikan dari Pengaturan Tampilan Admin bila ingin statis.*
   - **Area Konten Utama (`.konten-utama` -> `.rinciin-main-frame`)**: Kotak putih `#FFFFFF` (atau `#0E0E11` saat Dark Mode) dengan `lg:rounded-2xl lg:shadow-lg`, header sticky tinggi `h-16` berisi toggle sidebar, tombol `<` kembali di sub-halaman (`:backUrl`), judul halaman, badge cepat `Perlu Tindakan`, serta dropdown Profil Admin di kanan (pilihan cepat Light/Dark Mode, 4 Tema Warna, ke Halaman User, Logout).

2. **Mobile (`< 1024px`) — Liquid Glass Floating Header & 5-Tab Bottom Dock**:
   - Header kapsul melayang (`.rinciin-glass-pill`) di atas dengan logo Rinciin kiri + judul halaman + avatar/menu dropdown admin kanan.
   - **Bottom 5-Tab Floating Liquid Glass Dock (`.rinciin-glass-dock`, tinggi `80px`, bubble putih aktif `.rinciin-liquid-bubble`)** agar Admin tetap nyaman dipakai langsung dari HP:
     - Tab 1: **Dasbor** (`/admin`)
     - Tab 2: **Customer** (`/admin/merchant`)
     - Tab 3: **Keuangan** (`/admin/keuangan`)
     - Tab 4: **Harga** (`/admin/mesin-harga`)
     - Tab 5: **Menu Admin / Lainnya** (membuka sub-navigasi `/admin/menu` berisi WA Broadcast, CMS, Sistem, Kesehatan, Tim & Audit — atau langsung `/admin/sistem` dengan tab cepat di atas!).

### 2.2 Dukungan Tema & Aturan Hygiene UI Rinciin
- **4 Tema + 2 Mode Tampilan Admin**: Admin memiliki kolom `appearance_mode` (`light`/`dark`) dan `theme_color` (`shopeefood`, `gofood`, `grabfood`, `maximfood`) sendiri (default `light` + `shopeefood` Oranye). Memakai atribut `html[data-rinciin-mode][data-rinciin-theme]` dan wrapper `[data-rinciin-app]` sehingga seluruh CSS Dark Mode True Black (`#070708` / `#0E0E11` / `#131316`) di `resources/css/app.css` bekerja otomatis untuk Admin!
- **Tipografi & Hygiene Guardrails**:
  - Mempertahankan `[data-rinciin-app]` (`font-weight: 400`, tanpa bold/extrabold agresif di card/heading), angka harga & jumlah wajib memakai `tabular-nums` dan `whitespace-nowrap`.
  - **Nol `placeholder="..."`** pada seluruh `<input>` dan `<textarea>` (gunakan `<label>` jelas di atas field).
  - **Judul `<title>` bersih** tanpa tanda ` - `, `—`, atau ` | `.
  - **Tanpa custom Blade modal `fixed inset-0`**: setiap aksi konfirmasi/form lanjutan memakai halaman khusus (`DedicatedPagesFlowTest` tetap hijau!) atau `SweetAlert2` konfirmasi (`data-swal-confirm` / `data-swal-destroy-url`) yang sudah terpasang di `resources/js/app.js`.
  - **Logo resmi platform & Rinciin** wajib dibungkus `.rinciin-logo-plate` `#FFFFFF` agar tetap tajam di Dark Mode maupun background berwarna.

---

## 3. Arsitektur Informasi, Navigasi Sidebar & Peta Menu Admin

Struktur sidebar dibagi menjadi **6 kelompok logis** yang ringkas dan mudah dipindai:

| Kelompok | Item Menu Sidebar | Rute Utama | Tujuan |
| :--- | :--- | :--- | :--- |
| **1. Dasbor** | Ringkasan Eksekutif | `admin.dashboard` (`/admin`) | KPI bisnis, funnel, aktivitas hari ini, tren 7/30 hari |
| | Perlu Tindakan *(badge hitung)* | `admin.action-center` (`/admin/tindakan`) | Antrean tugas yang butuh keputusan manusia |
| **2. Pelanggan** | Direktori Merchant | `admin.merchants.index` (`/admin/merchant`) | Pencarian, 11 filter segmen, ekspor CSV |
| | Sumber Akuisisi & Funnel | `admin.customers.acquisition` (`/admin/pelanggan/akuisisi`) | Pendaftar vs pembayar & konversi per channel |
| | Segmentasi & Prospek Pro | `admin.customers.segments` (`/admin/pelanggan/segmen`) | Cohort retensi, Free 2/2, Expiring, Zombie |
| | Monitor Boncos & HPP | `admin.customers.boncos` (`/admin/pelanggan/boncos`) | Deteksi menu merugi across merchant + edukasi |
| **3. Produk User** | Mesin Tarif 4 Platform | `admin.pricing.index` (`/admin/mesin-harga`) | Komisi, fixed fee, PPN, 40+ campaign & simulator |
| | Satuan & Template Awal | `admin.pricing.units` (`/admin/mesin-harga/satuan`) | Promosi satuan kas/HPP + edit produk contoh |
| **4. Keuangan** | Analitik Revenue & MRR | `admin.billing.analytics` (`/admin/keuangan/analitik`) | MRR, ARR, tren 12 bulan, churn, ARPU |
| | Tagihan QRIS & Langganan | `admin.billing.index` (`/admin/keuangan`) | Antrean pending, detail invoice, konfirmasi manual |
| | Log Webhook & Rekonsiliasi | `admin.billing.webhooks` (`/admin/keuangan/webhook`) | Payload Mayar V2, signature, tombol rekonsiliasi |
| | Paket, Voucher & Gateway | `admin.billing.settings.edit` (`/admin/keuangan/pengaturan`) | Harga paket, promo code, Mayar/Static QRIS |
| **5. Komunikasi** | WA Broadcast & Template | `admin.comms.broadcast` (`/admin/komunikasi/broadcast`) | Kirim WA massal tersegmentasi & export kontak |
| | Log Pesan WA & OTP | `admin.comms.wa-logs` (`/admin/komunikasi/log-wa`) | Status terkirim/gagal VexaHost + latensi |
| | Pengumuman In-App | `admin.comms.announcements` (`/admin/komunikasi/pengumuman`) | Banner info di atas dashboard merchant |
| | CMS Docs, Hukum & Status | `admin.cms.index` (`/admin/sistem/cms`) | Demo blur, Docs artikel, Privasi/Syarat, Insiden |
| **6. Sistem** | Gateway, Akses & Audit Log | `admin.system.index` (`/admin/sistem`) | VexaHost WA, Kunci Nomor Baru, UU PDP, Audit Log |
| | Kesehatan Server & Antrean | `admin.system.health` (`/admin/sistem/kesehatan`) | DB stats, storage WebP, failed jobs, maintenance |
| | Tim Admin & Keamanan | `admin.system.team` (`/admin/sistem/tim`) | Kelola akun admin, RBAC role, paksa 2FA |

---

## 4. Spesifikasi Modul Inti 1: Pusat Data Pelanggan & CRM 360° (Prioritas Utama)

Ryan menekankan: **"data customer sangat penting banget bray jadi gua wajib cek"**. Oleh karena itu, modul Pelanggan dirancang setara gabungan **Flustra Customer 360° + Pesanvo Workspace Detail + CRM Internal**.

### 4.1 Direktori Merchant (`/admin/merchant`)
- **Pencarian Global Kilat**: Cari berdasarkan Nama Pemilik, Nomor WhatsApp (normalisasi otomatis `08...`/`+628...`/`628...`), Email, Nama Toko/Cabang, Kota, atau Order ID transaksi tertentu.
- **Filter Tab Segmen (11 Segmen Sekali Klik)**:
  1. `Semua` (seluruh akun non-anonim)
  2. `Pro Aktif` (`plan_status = pro` & `pro_expires_at > now()`)
  3. `Gratis Mentok 2/2` (**High-Intent Leads**: user Free yang salah satu dari 4 kuota fiturnya sudah mencapai batas `>= 2`)
  4. `Gratis Aktif` (masih punya sisa kuota gratis)
  5. `Akan Habis <= 3 Hari` (Pro expiring 72 jam ke depan, siap difollow-up WA)
  6. `Expired / Churn` (`plan_status = expired` atau Pro lewat masa aktif)
  7. `Alarm Boncos` (memiliki minimal 1 menu `is_boncos = true` di cabang mana pun)
  8. `Multi-Outlet` (memiliki `>= 2` profil usaha aktif)
  9. `Baru 7 Hari` (mendaftar dalam 7 hari terakhir)
  10. `Belum Transaksi / Pasif` (terdaftar `> 3 hari`, belum punya penjualan & belum hitung HPP selain sampel)
  11. `Diblokir` (`blocked_at IS NOT NULL`)
- **Filter Tambahan (Dropdown Bar)**: Filter by `Sumber Akuisisi` (`TikTok`, `Instagram`, `Threads`, `Referral`, dll), Filter by `Tag CRM`, Filter by `Mode Keamanan` (`none`, `pin`, `password`, `otp`), dan Urutkan (`Terbaru`, `Terakhir Aktif`, `LTV Tertinggi`, `Omzet 30 Hari Terbanyak`, `Cabang Terbanyak`).
- **Informasi Per Baris / Kartu di Direktori**:
  - Avatar / Inisial Pemilik + Nama + Nomor WA (`+62...`) + Tombol Quick Chat WA (`https://wa.me/...`)
  - Nama Usaha Utama + Badge `+N Cabang` (beserta kota)
  - Status Paket (`Pro Aktif · Sisa X hari` / `Gratis · 4 Meter Kuota Mini` / `Expired` / `Rekanan` / `Diblokir`)
  - Ringkasan Penggunaan 4 Fitur (`Hitung: N · Menu: N · Terjual: N porsi · Boncos: N`)
  - Tag CRM & Sumber Kenal (`TikTok`, `High Intent`, dll)
  - Tombol langsung: **Buka Customer 360° ->** | **Mode Bantuan (Impersonate)**
- **Ekspor Data Terfilter (`/admin/merchant/export`)**: Ekspor sesuai filter & pencarian aktif ke **CSV (UTF-8 BOM Excel-ready)** dengan kolom lengkap: ID, Nama, WA, Email, Sumber Akuisisi, Kota, Jumlah Outlet, Daftar Nama Outlet, Status Paket, Tgl Berakhir Pro, Total Pembayaran LTV (Rp), Jumlah Menu, Jumlah Boncos, Total Hitung Cepat, Total Porsi Terjual 30H, Sisa Kuota 4 Menu, Mode Keamanan, Tag CRM, Tgl Daftar, Terakhir Aktif.

### 4.2 Halaman Customer 360° (`/admin/merchant/{user}?tab=...`)
**Header Profil Hero (Selalu Tampil di Atas Semua Tab)**:
- Foto profil / inisial pemilik + Nama Lengkap + Nomor WA (clickable WhatsApp / salin) + Email.
- **Health Score Pelanggan (0 s.d. 100)** dihitung otomatis dari keterlibatan fitur (kelengkapan profil usaha, punya menu non-sampel & HPP terisi, pernah pakai Hitung Cepat, mencatat Penjualan/Arus Kas 7 hari terakhir, status aman bebas boncos).
- Badge Status Paket, Tag CRM (bisa tambah/hapus langsung), Sumber Akuisisi, Tgl Bergabung, Terakhir Aktif (`last_active_at`), dan **Toolbar Aksi Cepat**:
  - **Masuk Sebagai Merchant (Support / Impersonate)** -> audit wajib tercatat, banner merah muncul di dashboard user.
  - **Kirim WA Follow-Up** (buka tab CRM & WA).
  - **Perpanjang Pro / Beri Akses Rekanan** -> halaman dedicated konfirmasi + catatan audit.
  - **Blokir / Buka Blokir Akun** -> halaman dedicated + alasan audit wajib.

**6 Tab Detail Lengkap di Customer 360°**:

1. **Tab 1 — `ringkasan` (Ringkasan & Kuota 4 Fitur)**:
   - 4 Kartu KPI Gabungan **Seluruh Outlet** milik customer:
     - Total Simulasi Hitung Cepat (seumur hidup & 30 hari)
     - Total Menu Aktif + Jumlah **Alarm Boncos**
     - Total Porsi Terjual, Total Refund & Omzet Tercatat (30 hari + keseluruhan)
     - Total Saldo Kas Akhir Gabungan & Entri Arus Kas
   - **Progress Kuota Free 4 Fitur** (`Hitung Cepat x/2`, `Rincian HPP x/2`, `Penjualan x/2`, `Arus Kas x/2`) dengan tombol **Reset Kuota ke 0/2** atau **Custom Kuota Bonus**.
   - Preferensi User: Mode Tampilan (`Light`/`Dark`), Tema Warna (`ShopeeFood`/`GoFood`/`GrabFood`/`Maxim`), Keamanan Akun (`none`/`pin`/`password`/`otp`).

2. **Tab 2 — `outlet` (Semua Profil Usaha, Menu & Bedah HPP)**:
   - Daftar **semua `BusinessProfile`** (`Toko Pusat`, `Cabang 2`, dst) beserta foto logo toko, kategori, nomor HP toko, kota, alamat, catatan usaha, serta jumlah kategori & produk masing-masing.
   - Tabel/daftar seluruh `Product` per outlet: Foto, Nama Menu, Kategori, Harga Offline, Modal HPP (`cached_hpp_idr`), Margin Offline (Rp), dan status **`AMAN` / `BONCOS`**.
   - **Expand/Sub-view Rincian HPP (`ProductHppItem`)**: Admin dapat mengintip daftar bahan baku (`bahan_baku`) & kemasan (`kemasan`) lengkap dengan takaran + satuan + biaya agar tim support bisa memberi saran langsung saat membantu merchant via WA!

3. **Tab 3 — `aktivitas` (Riwayat Hitung Cepat, Penjualan, Refund & Arus Kas)**:
   - Filter Outlet (`Semua Outlet` atau pilih outlet tertentu) & Rentang Tanggal.
   - **Breakdown Channel Penjualan**: Persentase & nominal penjualan per platform (`ShopeeFood`, `GrabFood`, `GoFood`, `Maxim Food`, `Offline`).
   - Daftar **Penjualan (`DailySale`)** dengan `order_number`, badge platform, jumlah porsi, omzet, laba bersih.
   - Daftar **Refund (`DailyRefund`)** dengan `order_number`, platform, customer penerima, nominal refund.
   - Daftar **Arus Kas (`CashflowEntry`)** (Masuk vs Keluar Operasional vs Belanja Bahan).
   - **Riwayat Simulasi Hitung Cepat (`PriceCalculation`)**: Platform yang disimulasikan, HPP, harga offline, voucher/promo yang dicentang, dan rekomendasi harga aplikasi. *Ini data riset produk yang sangat mahal: Ryan bisa melihat platform & promo apa yang paling sering dihitung merchant.*

4. **Tab 4 — `billing` (Keuangan, Invoice, LTV & Hak Akses)**:
   - Total **Lifetime Value (LTV)** Rupiah dibayar, jumlah transaksi lunas, rata-rata durasi langganan.
   - Tabel semua `Subscription`: Invoice Code, Gateway (`mayar`/`manual_static`), Metode (`qris`/`va/...`), Nominal, Status, Tgl Klaim, Tgl Lunas, Berlaku Sampai, Admin Verifikator + link ke `admin.billing.show`.
   - Kontrol Penyesuaian Paket (Dedicated Action Page):
     - Perpanjang Pro Manual (+7, +14, +30, +90, +365 hari)
     - Jadikan Akun Rekanan / Komunitas (Pro gratis dengan batas tanggal, tercatat terpisah dari Revenue MRR seperti aturan Pesanvo!)
     - Cabut Pro / Kembalikan ke Free + alasan wajib

5. **Tab 5 — `crm` (Catatan Internal Admin, CRM Tagging & WA Follow-Up)**:
   - **Tag CRM Pelanggan** (attach/detach tag berwarna seperti `VIP`, `High Intent`, `Mentor/Komunitas`, `Rentan Churn`, `Butuh Bantuan HPP`).
   - **Catatan Internal Tim (Pinned & Chronological Notes)**: Catat hasil telepon/chat WA dengan merchant, misalnya *"Owner warung bakmi Tebet, sering bingung hitung promo ShopeeFood Deals"*, lengkap dengan opsi pin catatan di paling atas.
   - **Kirim WA Langsung dari Panel Customer**: Pilih template siap pakai (*Follow-up Free Mentok 2/2*, *Bantuan Menu Boncos*, *Info Perpanjang Pro*, *Pesan Custom*) -> terkirim lewat `VexaHostWhatsAppGateway` + terekam di riwayat komunikasi customer.

6. **Tab 6 — `keamanan` (Keamanan, Reset Kredensial, Audit & Kepatuhan UU PDP)**:
   - **Bantuan Pemulihan Akses Pelanggan**:
     - Reset PIN Keamanan ke `none` (jika merchant lupa PIN 6 digitnya).
     - Reset Password Login ke `none` atau generate password sementara 1x lihat (pola `UserController` Pesanvo!).
     - Reset Mode OTP ke `none` (jika merchant ganti nomor / OTP gagal).
   - **Blokir / Tangguhkan Akun** (dengan alasan min 10 karakter -> mengakhiri remember token & mencegah login di middleware).
   - **Jejak Audit Terkait Customer Ini**: Semua tindakan admin (perpanjangan, reset kuota, impersonasi, blokir, kirim WA) beserta nama admin, waktu, alasan, dan IP.
   - **Pusat Hak Data UU PDP**:
     - **Unduh Paket Data Portabilitas (JSON / ZIP Ringkasan)** seluruh data merchant (profil, cabang, produk, HPP, transaksi, kas, tagihan).
     - **Eksekusi Penghapusan & Anonimisasi Permanen (`AccountDeletionService`)**.

### 4.3 Sub-Halaman Analitik Pelanggan Tambahan
1. **Sumber Akuisisi & Funnel Konversi (`/admin/pelanggan/akuisisi`)** *(adaptasi Pesanvo `AcquisitionController`)*:
   - KPI Atas: Total Pendaftar, Total Pembayar Pro, `% Konversi Keseluruhan`, Pendaftar Tanpa Atribusi.
   - Grafik Batang Distribusi Channel (`Instagram`, `TikTok`, `Threads`, `YouTube`, `Google`, `Rekomendasi Teman`, `Komunitas`, `Webinar/Event`, `Lainnya`).
   - Tabel Perbandingan Channel: Channel | Pendaftar | % Distribusi | Pembayar Lunas (Non-Gratis) | % Konversi ke Pro | Total Revenue (Rp).
   - Daftar respon bebas `acquisition_source_other` supaya tim marketing tahu komunitas/event spesifik mana yang efektif!
2. **Segmentasi, Cohort & Prospek Upgrade (`/admin/pelanggan/segmen`)**:
   - **Funnel 4 Tahap Onboarding Merchant**:
     - Tahap 1: Daftar Akun WA (`100%`)
     - Tahap 2: Input Menu & HPP Asli (non-sampel)
     - Tahap 3: Pakai Fitur Aktif (Hitung Cepat / Penjualan / Arus Kas)
     - Tahap 4: Mentok Kuota Gratis `2/2` -> Konversi Pro Lunas
   - Daftar khusus **Hot Leads (Mentok Kuota 2/2 Belum Bayar)** & **Retention / Churn Risk (Pro Habis <= 3 Hari atau Tidak Aktif > 14 Hari)** dengan tombol ekspor CSV & tombol `Kirim WA Broadcast` ke segmen tersebut!
3. **Monitor Alarm Boncos & HPP Global (`/admin/pelanggan/boncos`)**:
   - Melihat semua menu merchant dengan `cached_hpp_idr > offline_price_idr` (atau selisih tipis rawan rugi setelah komisi delivery), diurutkan dari kerugian terbesar per porsi, lengkap dengan link langsung ke **Customer 360°** pemiliknya untuk dibantu via Mode Support / WA.

---

## 5. Spesifikasi Modul Inti 2: Dasbor Eksekutif & Action Center (Perlu Tindakan)

### 5.1 Ringkasan Eksekutif (`/admin`)
- **4 Kartu KPI Utama (Baris 1)**:
  1. `Pendapatan Lunas Bulan Ini` (kartu bergradien tema `.rinciin-orange-card`) + perbandingan `%` vs bulan lalu + jumlah invoice lunas + MRR estimasi.
  2. `Total Customer & Outlet` (Total Owner, Outlet Aktif, rasio Pro vs Gratis 2x vs Rekanan).
  3. `Customer Aktif 7 Hari (WAU)` + daftar pendaftar baru hari ini & tingkat aktivasi funnel.
  4. `Kesehatan Gateway & Operasi`: Status VexaHost WA + Mayar V2 + Antrean `Perlu Tindakan`.
- **Panel Monitor 4 Fitur Inti User (Hari Ini & 30 Hari)**:
  - Hitung Cepat (jumlah simulasi + platform paling populer: ShopeeFood vs GrabFood vs GoFood vs Maxim)
  - Produk & HPP (total produk aktif, menu ber-HPP lengkap, jumlah Alarm Boncos)
  - Penjualan & Refund (total porsi, total order ID unik, total refund hari ini)
  - Arus Kas Harian (total entri masuk & keluar hari ini + satuan kas kustom menunggu promosi)
- **Widget Cepat Customer Terbaru & Transaksi Terakhir**: Klik langsung menuju Customer 360° atau Detail Tagihan.

### 5.2 Perlu Tindakan / Action Center (`/admin/tindakan`)
Diadaptasi langsung dari konsep `ActionCenterController` Pesanvo (**hanya menampilkan item yang benar-benar butuh keputusan manusia**):
1. **Tagihan QRIS Klaim User / Pending > 30 Menit** -> link ke `admin.billing.index`
2. **Webhook Pembayaran Gagal / Invalid Signature (24 Jam)** -> link ke `admin.billing.webhooks`
3. **Permintaan Hapus Data UU PDP Pending** -> link ke `admin.system.audit`
4. **Pro Akan Berakhir <= 3 Hari (Belum Perpanjang)** -> link ke `admin.customers.segments`
5. **Hot Leads Mentok Kuota 2/2 (Baru Hari Ini / 3 Hari)** -> link ke `admin.merchants.index?filter=quota_full`
6. **Gagal Kirim WA / OTP (24 Jam Terakhir)** -> link ke `admin.comms.wa-logs`
7. **Background Jobs Gagal (`failed_jobs`)** -> link ke `admin.system.health`
8. **Satuan HPP/Kas Kustom Populer (>= 5 Pemakaian)** -> link ke `admin.pricing.units`
9. **Admin Tanpa 2FA Aktif** -> link ke `admin.system.team`

---

## 6. Spesifikasi Modul Inti 3: Keuangan, Tagihan, Webhook Mayar V2 & Voucher

### 6.1 Analitik Revenue, MRR/ARR & Churn (`/admin/keuangan/analitik`)
Diadopsi dari `RevenueController` Pesanvo:
- **Pembedaan Akurat Uang Riil vs Rekanan**: MRR dan Pendapatan Bulanan **hanya menghitung tagihan `status = paid` berbayar asli**; akun yang diperpanjang manual gratis oleh admin atau berstatus `Rekanan` tidak menggelembungkan angka pendapatan!
- Metrik: **Pendapatan Bulan Ini vs Bulan Lalu**, **Estimasi MRR & ARR**, **Churn Rate 30 Hari**, **Trial-to-Paid Conversion Rate (30/90 hari)**, **ARPU (Average Revenue Per Paying Merchant)**, breakdown per gateway/metode pembayaran (`Mayar QRIS`, `VA BNI/BRI/Mandiri`, `QRIS Statis Manual`).
- **Grafik & Tabel Tren 12 Bulan Terakhir** + Export Laporan Keuangan CSV ber-rentang tanggal (`dari` s.d. `sampai`).

### 6.2 Antrean Tagihan & Detail Invoice (`/admin/keuangan` & `/admin/keuangan/tagihan/{subscription}`)
- Filter status (`Semua`, `Pending`, `Lunas`, `Kadaluarsa`, `Gagal`), filter gateway (`Mayar`, `Manual Static`), pencarian Invoice Code / No WA / Nama Usaha.
- Halaman detail tagihan menampilkan metadata lengkap Mayar V2 (`gateway_reference`, `payment_method`, `payment_detail_json`, timestamp `last_checked_at`, tombol **Cek Status Live ke Mayar API Sekarang** untuk rekonsiliasi instan, tombol **Konfirmasi Lunas Manual** via halaman dedicated + input mutasi bank, dan tombol **Buat Ulang QRIS**).

### 6.3 Log Webhook & Rekonsiliasi (`/admin/keuangan/webhook`)
Diadopsi dari VexaHost `WebhookLogController` + Pesanvo `PaymentLogController`:
- Daftar semua `payment_webhook_logs` (Provider `mayar`/`manual`, `external_event_id`, `signature_valid` hijau/merah, waktu diterima & `processed_at`, status kecocokan tagihan).
- Halaman/panel inspeksi payload JSON rapi (ter-pretty-print) + filter `Hanya Signature Gagal / Belum Diproses` + tombol **Rekonsiliasi Batch Tagihan Pending** (memanggil service rekonsiliasi Mayar tanpa perlu masuk SSH server).

### 6.4 Pengaturan Paket, Voucher Promo & Gateway (`/admin/keuangan/pengaturan`)
- Pengaturan harga bulanan (`subscription_price_idr`, default Rp 12.000), paket multi-durasi opsional (misal Hemat 3 Bulan / 6 Bulan / 1 Tahun), kuota gratis per fitur (`free_calc_quota`, default 2x), dan pilihan gateway aktif (`mayar` Headless V2 / `manual_static` / `midtrans` / `xendit`).
- Pengaturan **Mayar API Status & Konfigurasi Aman** (menampilkan masked token `****`, `merchant_slug = rinciin`, toggle `MAYAR_ENABLE_OUTLET_ALFAMART`, uji koneksi `GET /hl/v2/...` tanpa membocorkan raw key).
- **Manajemen Voucher / Kode Promo Langganan (`promo_codes`)**:
  - Buat kode promo diskon nominal (misal `HEMAT3RB` potongan Rp 3.000) atau diskon persen / bonus hari aktif (misal `LAUNCH30`), batas kuota pemakaian, tanggal berlaku, dan lacak siapa saja customer yang memakai kode tersebut!

---

## 7. Spesifikasi Modul Inti 4: Mesin Harga 4 Platform & Konfigurasi Fitur User

Mempertahankan fitur kuat yang sudah dibangun di `PricingEngineController` dan melengkapinya:
1. **Tarif 4 Platform & 40+ Campaign (`admin.pricing.index`)**:
   - Kelompok rapi per 4 platform (`ShopeeFood`, `GrabFood`, `GoFood`, `Maxim Food`) dengan logo resmi.
   - Edit tarif dasar platform (`commission_rate`, `fixed_fee_idr`, `vat_on_commission_rate`, `rounding_step_idr`, `audit_note`, `last_audited_at`).
   - Edit & **Tambah Campaign Baru** (saat ini baru ada `edit`, tambah `store` + toggle aktif/nonaktif dengan proteksi baris `is_mandatory` agar tidak merusak aturan wajib).
   - **Simulator Uji Kalkulator Admin Live**: Pilih platform + campaign apa pun -> masukkan HPP + Harga Offline -> lihat rincian langkah perhitungan (`PricingEngineService::simulate`) + deteksi bentrok grup eksklusif sebelum mempublikasikan perubahan tarif ke jutaan kalkulasi merchant!
2. **Standar Satuan HPP & Kas + Template Produk Contoh (`admin.pricing.units`)**:
   - Kelola daftar satuan standar (`cashflow_units` & daftar satuan HPP/bahan) — tambah, aktif/nonaktif, atur urutan (`sort_order`), serta promosikan satuan kustom terbanyak yang sering diketik merchant.
   - Kelola **Template Produk Contoh Onboarding** (`Ayam Geprek Sambal Matah (Contoh)` nama, harga offline, HPP) agar pendaftar WA baru langsung mendapat contoh relevan sesuai tren UMKM.

---

## 8. Spesifikasi Modul Inti 5: Komunikasi WA, Broadcast, CMS & Status Layanan

### 8.1 WA Broadcast & Template Notifikasi (`/admin/komunikasi/broadcast`)
Diadopsi dari `BroadcastController` & `NotificationTemplateController` VexaHost:
- **Pilihan Segmen Audiens**:
  - `Semua Merchant Aktif` (non-blokir, non-anonim)
  - `Pro Aktif`
  - `Pro Akan Habis <= 3 Hari`
  - `Gratis Mentok Kuota 2/2` (**Campaign Konversi Terpenting!**)
  - `Merchant Dengan Alarm Boncos`
  - `Berdasarkan Tag CRM Tertentu`
- **Personalisasi Placeholder Aman**: Mendukung `{{nama}}`, `{{usaha}}`, `{{sisa_hari_pro}}`, `{{kuota_terpakai}}`.
- **Antrean Pengiriman Aman (Throttled Queue)**: Mengirim pesan via `SendWhatsAppNotificationJob` dengan jeda aman (rate-limit anti-banned nomor WA VexaHost!), preview jumlah penerima sebelum kirim, konfirmasi checklist sebelum kirim, tracking terkirim/gagal per batch (`admin_wa_broadcasts`).
- **Pengaman Ekspor Kontak Darurat CSV**: Tombol unduh daftar nomor WA & nama sesuai segmen terpilih jika WA Gateway sedang gangguan.

### 8.2 Log Pesan WA & OTP (`/admin/komunikasi/log-wa`)
- Menampilkan riwayat `whatsapp_otps` + log notifikasi WA keluar (`whatsapp_message_logs`): nomor tujuan (bisa dicari), jenis pesan (`OTP`, `Pengingat Pro`, `Lunas QRIS`, `Follow-Up CRM`, `Broadcast`), status (`sent`, `failed`, `verified`), `delivery_latency_ms`, pesan error gateway bila gagal.

### 8.3 Pengumuman In-App Merchant (`/admin/komunikasi/pengumuman`)
Diadopsi dari `AnnouncementController` Pesanvo:
- Admin bisa membuat banner pengumuman tipis yang tampil di atas dashboard user (`Info`, `Update Tarif Platform`, `Promo Pro`, `Peringatan Maintenance`), target semua user atau hanya Free/Pro, masa tayang `starts_at .. ends_at`, dan tombol nonaktifkan seketika.

### 8.4 CMS Docs, Hukum, Demo Blur & Status Layanan (`/admin/sistem/cms`)
- **Editor Demo Kalkulator Blur (`/` Landing)**: Ubah menu contoh, HPP, harga offline, dan platform default.
- **Editor Artikel `/docs`, Kebijakan Privasi & Syarat Ketentuan**: CRUD artikel markdown, nomor versi dokumen hukum, tanggal berlaku efektif (`effective_date`), publish/unpublish.
- **Manajemen Status & Insiden (`/status`)**: Publikasikan status per komponen (*Web App Rinciin*, *Kalkulator 4 Platform*, *Pembayaran Mayar QRIS*, *WA Gateway VexaHost*) dan catat riwayat insiden (`investigating`, `monitoring`, `resolved`) terpisah dari tombol operasional harian agar tidak terjadi salah klik (pola Pesanvo!).

---

## 9. Spesifikasi Modul Inti 6: Pengaturan Sistem, Keamanan, Tim Admin & Kesehatan Server

### 9.1 Pusat Kontrol Gateway & Akses (`/admin/sistem`)
- Konfigurasi **VexaHost WA Gateway** (`wa.vexahostcloud.my.id`, encrypted API key, sender label, timeout, tombol **Uji Ping & Kirim WA**, hapus API key untuk mematikan opsi OTP sementara).
- **Sakelar Kunci Akses Pendaftaran Nomor WA Baru (`new_wa_registration_locked`)**: Saat diaktifkan, pendaftar baru ditahan dengan pesan ramah sementara nomor lama tetap bebas masuk.
- **Pengaturan Keamanan Global Auth User & Upload**:
  - Toggle izin fitur keamanan akun user (PIN / Password / OTP) + batas percobaan login/PIN salah.
  - Monitor aturan batas ukuran & auto-kompresi foto WebP (`ImageUploadService`).
- **Mode Pemeliharaan (Maintenance Banner / Lock Terjadwal)**: Mode darurat saat migrasi VPS / database.

### 9.2 Kesehatan Sistem, Antrean & Penyimpanan (`/admin/sistem/kesehatan`)
Diadopsi dari `HealthController` & `QueueController` Pesanvo/Flustra:
- Cek kesehatan real-time:
  - Status Koneksi MySQL + total ukuran & baris tiap tabel utama (`users`, `products`, `daily_sales`, `cashflow_entries`, `subscriptions`).
  - Status Disk & Storage `public/storage` (total file gambar WebP profil/toko/menu + pemakaian MB, mendeteksi cepat jika volume Coolify mulai penuh!).
  - Status `jobs` antrean tertunda & `failed_jobs` lengkap dengan stack trace error, tombol **Coba Ulang (Retry)** dan **Bersihkan Log Lama**.
  - Kesehatan API Eksternal (Uji ping ke VexaHost WA & Mayar API + waktu respons ms).
  - Status Konfigurasi `.env` Kritis Produksi (`QUEUE_CONNECTION`, `CACHE_STORE`, `APP_ENV`, `APP_DEBUG=false`, `storage_link` symlink valid).

### 9.3 Tim Admin, RBAC & 2FA (`/admin/sistem/tim`)
- Saat ini baru ada 1 role login sederhana di `admins` (`superadmin` vs `support`) tanpa UI pengelolaannya.
- Tambah halaman **Kelola Tim Admin**:
  - Daftar akun `admins`, tanggal `last_login_at`, status aktif/nonaktif, status `2FA` (wajibkan rekomendasi 2FA untuk `superadmin` seperti aturan `ActionCenter` Pesanvo!).
  - Tambah akun admin baru (`Superadmin` penuh vs `Support / CS` khusus pantau customer, CRM, & bantuan tanpa akses ubah tarif platform / API key / hapus permanen UU PDP).
  - Edit role, nonaktifkan admin, dan atur ulang password admin.

### 9.4 Pusat Audit & Kepatuhan UU PDP (`/admin/sistem/audit`)
- Jejak audit lengkap (`admin_audit_logs`) yang **bisa difilter & dicari** berdasarkan: Admin pelaku, `action_code` (`IMPERSONATE_SUPPORT`, `EXTEND_PRO_MANUAL`, `RESET_QUOTA`, `BLOCK_USER`, `RESET_USER_SECURITY`, `APPROVE_MANUAL_QRIS`, `VERIFY_PLATFORM_RATE`, `EXECUTE_PDP_DELETION`, `BROADCAST_WA`), target customer, dan rentang tanggal + **Export Audit Log CSV**.
- Antrean lengkap **Permintaan Hapus Akun UU PDP (`data_deletion_requests`)**: Tab `Pending`, `Selesai`, `Ditolak` + riwayat eksekusi anonimisasi permanen.

---

## 10. Evolusi Skema Database MySQL 8.0 & Migrasi

Seluruh perubahan skema dirancang **aditif (zero breaking changes)** terhadap 20+ migrasi yang sudah ada:

### 10.1 Penambahan Kolom pada Tabel Eksisting
1. **`admins`**:
   - `appearance_mode` (`enum/string(10)`, default `'light'`)
   - `theme_color` (`string(20)`, default `'shopeefood'`)
   - `is_active` (`boolean`, default `true`)
   - `blocked_at` (`dateTime nullable`)
2. **`users`**:
   - `last_login_at` (`dateTime nullable`, index)
   - `last_active_at` (`dateTime nullable`, index — diperbarui ringan via middleware `UpdateLastActive` dengan cache throttle 5 menit agar hemat query!)
   - `blocked_at` (`dateTime nullable`, index)
   - `blocked_reason` (`string(255) nullable`)
   - `blocked_by_admin_id` (`foreignId nullable` -> `admins.id`)
   - `is_partner` (`boolean`, default `false`)
   - `partner_note` (`string(160) nullable`)
3. **`subscriptions`**:
   - `promo_code_id` (`foreignId nullable` -> `promo_codes.id` nullOnDelete)
   - `discount_idr` (`unsignedInteger`, default `0`)

### 10.2 Tabel Baru (7 Tabel Fokus CRM, Broadcast, Billing & Ops)
1. **`customer_tags`**: `id`, `name` (`unique`), `slug` (`unique`), `color_hex` (`#EA580C`, `#DC2626`, `#15803D`, `#0284C7`, `#71717A`), `description`, `timestamps`.
2. **`customer_tag_assignments`**: `id`, `user_id` (cascade), `customer_tag_id` (cascade), `assigned_by_admin_id` (`admins` nullOnDelete), `created_at` (unique `[user_id, customer_tag_id]`).
3. **`customer_notes`**: `id`, `user_id` (cascade), `admin_id` (`admins` nullOnDelete), `note` (`text`), `is_pinned` (`boolean` default false), `timestamps`.
4. **`whatsapp_message_logs`**: `id`, `user_id` (nullable nullOnDelete), `whatsapp_number` (`string(20)` indexed), `message_type` (`reminder`, `crm_followup`, `broadcast`, `billing`, `test`), `message_preview` (`string(300)`), `status` (`queued`, `sent`, `failed`), `gateway_message_id` (`nullable`), `delivery_latency_ms` (`nullable`), `error_message` (`string(255) nullable`), `sent_by_admin_id` (`nullable`), `created_at`.
5. **`admin_wa_broadcasts`**: `id`, `title` (`string(140)`), `audience_segment` (`string(40)`), `message_template` (`text`), `recipient_count` (`unsignedInteger`), `sent_count` (`unsignedInteger`), `failed_count` (`unsignedInteger`), `status` (`queued`, `processing`, `completed`, `failed`), `sent_by_admin_id`, `started_at`, `completed_at`, `timestamps`.
6. **`in_app_announcements`**: `id`, `title` (`string(140)`), `body` (`string(350)`), `tone` (`info`, `promo`, `warning`), `target_plan` (`all`, `free`, `pro`), `cta_label` (`nullable`), `cta_url` (`nullable`), `is_active` (`boolean`), `starts_at` (`nullable`), `ends_at` (`nullable`), `created_by_admin_id`, `timestamps`.
7. **`promo_codes`** & **`status_incidents`**:
   - `promo_codes`: `id`, `code` (`unique`), `label`, `discount_type` (`fixed_idr`, `percent`, `extra_days`), `discount_value` (`unsignedInteger`), `max_uses` (`nullable`), `used_count` (`unsignedInteger` default 0), `is_active` (`boolean`), `starts_at`, `expires_at`, `created_by_admin_id`, `timestamps`.
   - `status_incidents`: `id`, `component_key` (`webapp`, `calculator`, `payment_qris`, `whatsapp_gateway`), `title`, `status` (`investigating`, `identified`, `monitoring`, `resolved`), `impact` (`minor`, `major`, `maintenance`), `updates_json` (`json`), `resolved_at`, `created_by_admin_id`, `timestamps`.

---

## 11. Peta Rute Lengkap (`routes/admin.php`) & Arsitektur Controller

> **Syarat Kompatibilitas Mutlak**: Seluruh nama rute eksisting (`admin.dashboard`, `admin.merchants.*`, `admin.pricing.*`, `admin.billing.*`, `admin.system.*`, `admin.cms.*`) **WAJIB tetap dipertahankan** agar seluruh test fitur (`DedicatedPagesFlowTest`, `RinciinCoreFlowTest`) tetap hijau di setiap fase.

```text
/admin
├── /login, /logout                            -> AdminAuthController
├── /                                          -> DashboardController@index (admin.dashboard)
├── /tindakan                                  -> ActionCenterController@index (admin.action-center)
├── /profil/tampilan                           -> AdminPreferenceController (Light/Dark + 4 Tema)
│
├── /merchant                                  -> MerchantController (admin.merchants.index)
│   ├── /export                                -> MerchantController@exportCsv (CSV terfilter)
│   ├── /{user}                                -> MerchantController@show (Customer 360° ?tab=...)
│   ├── /{user}/export-pdp                     -> MerchantController@exportUserJson (Portabilitas Data)
│   ├── /{user}/aksi/{action}                  -> MerchantController@confirmAction (dedicated confirm)
│   ├── /{user}/impersonate                    -> MerchantController@impersonate
│   ├── /{user}/extend-pro                     -> MerchantController@extendPro (+custom hari/rekanan)
│   ├── /{user}/reset-quota                    -> MerchantController@resetQuota
│   ├── /{user}/blokir                         -> MerchantController@toggleBlock
│   ├── /{user}/reset-keamanan                 -> MerchantController@resetSecurity (PIN/Pass/OTP)
│   ├── /{user}/hapus-pdp                      -> MerchantController@destroyPdp
│   ├── /{user}/catatan                        -> CustomerCrmController@storeNote / destroyNote / togglePin
│   ├── /{user}/tag                            -> CustomerCrmController@attachTag / detachTag
│   └── /{user}/kirim-wa                       -> CustomerCrmController@sendPersonalWa
│
├── /pelanggan
│   ├── /akuisisi                              -> CustomerAnalyticsController@acquisition
│   ├── /segmen                                -> CustomerAnalyticsController@segments
│   └── /boncos                                -> CustomerAnalyticsController@boncosMonitor
│
├── /mesin-harga                               -> PricingEngineController@index (admin.pricing.index)
│   ├── /platform/{platform}/ubah              -> editPlatform / updatePlatform
│   ├── /campaign/tambah & /{campaign}/ubah    -> storeCampaign / editCampaign / updateCampaign
│   ├── /simulasi                              -> simulate (AJAX Live Tarif Sandbox)
│   └── /satuan                                -> unitsIndex / storeUnit / toggleUnit / promoteUnit
│
├── /keuangan                                  -> BillingAdminController@index (admin.billing.index)
│   ├── /analitik                              -> BillingAdminController@analytics (+ exportCsv)
│   ├── /webhook                               -> WebhookAdminController@index / show / reconcile
│   ├── /pengaturan                            -> BillingAdminController@editSettings / updateSettings
│   ├── /promo                                 -> PromoCodeController (CRUD Voucher Diskon)
│   └── /tagihan/{subscription}                -> show / confirmForm / approveManual / checkMayarStatus / resendQr
│
├── /komunikasi
│   ├── /broadcast                             -> CommunicationAdminController@broadcastIndex / sendBroadcast / exportContacts
│   ├── /log-wa                                -> CommunicationAdminController@waLogs
│   └── /pengumuman                            -> CommunicationAdminController@announcements / store / toggle
│
└── /sistem                                    -> SystemAdminController@index (admin.system.index)
    ├── /wa-gateway, /uji-wa, /uji-otp, /kunci-akses
    ├── /cms (+ /insiden)                      -> CmsController
    ├── /kesehatan (+ /jobs/retry & /purge)    -> SystemHealthController
    ├── /tim                                   -> TeamAdminController (RBAC & 2FA Admin)
    └── /audit (+ /audit/export, /pdp/...)     -> SystemAdminController@auditIndex / exportAuditCsv
```

---

## 12. Keamanan, Kepatuhan UU PDP & Batasan Teknis

1. **Perlindungan Rahasia & Enkripsi**:
   - API Key VexaHost (`vexahost_wa_api_key_enc`) & secret Mayar **tidak pernah ditampilkan utuh** di view, log audit, atau export CSV (selalu di-mask misalnya `••••••••abcd`).
2. **RBAC Admin Dua Tingkat (`superadmin` vs `support`)**:
   - Middleware baru `AdminRoleMiddleware` (atau policy check):
     - Role `support` dapat melihat **Customer 360°**, menambah catatan CRM/tag, mengirim WA follow-up, mereset kuota ringan, dan membuka Mode Bantuan (**Impersonate** tetap tercatat IP & alasan wajib).
     - Role `superadmin` memegang kontrol eksklusif atas tarif platform, konfirmasi pembayaran manual, konfigurasi API Gateway, broadcast massal, pengelolaan tim admin, serta eksekusi **hapus permanen UU PDP**.
3. **Kepatuhan UU PDP No. 27/2022**:
   - Menyediakan dua kewajiban hukum utama langsung di UI Admin: **Hak Akses & Portabilitas (`exportUserJson` lengkap)** serta **Hak Penghapusan/Anonimisasi (`destroyPdp`)** dengan alasan audit wajib.
4. **Kinerja & Skala Query**:
   - Mengikuti pelajaran `WorkspaceController` Pesanvo: **hindari query N+1** di daftar `/admin/merchant` — agregasi jumlah cabang, produk boncos, total LTV pembayaran, dan omzet 30 hari dihitung via `withCount` / `withSum` atau query terkelompok satu kali per halaman paginasi.
   - Simpan ringkasan berat (`ActionCenter` count badge & dashboard summary 60 detik) dalam `Cache::remember(...)` dengan invalidasi saat ada mutasi penting.
5. **Kompatibilitas Deploy Coolify Server 4 (`43.173.37.221`)**:
   - Pastikan seluruh export CSV/PDF berjalan mulus dengan `CACHE_STORE=database` dan `QUEUE_CONNECTION=sync` (atau Redis bila sudah diaktifkan), serta cek symlink `/app/public/storage` di halaman Kesehatan Sistem.

---

## 13. Rencana Eksekusi Bertahap (Phase 1 s.d. Phase 5) & Acceptance Criteria QA

Pembangunan dipecah menjadi **5 fase terukur** sehingga setiap fase bisa diuji langsung dengan `php artisan test` + verifikasi browser Desktop & Mobile sebelum lanjut ke fase berikutnya:

| Fase | Ruang Lingkup Pekerjaan | Deliverables Utama |
| :--- | :--- | :--- |
| **Phase 1: Design System Admin = User Dashboard & Shell Navigation** | Samakan `layouts/admin.blade.php` 1:1 dengan `app.blade.php`, tambah migrasi kolom theme admin + user activity (`last_active_at`, `blocked_*`, `is_partner`), sidebar 6 seksi, running status strip, Light/Dark + 4 tema, Mobile Liquid Glass dock/header. | Admin UI identik dengan Dashboard User di Desktop & Mobile; seluruh halaman admin eksisting tetap hijau (`DedicatedPagesFlowTest`). |
| **Phase 2: Customer 360° & CRM Intelligence (Fokus Utama)** | Upgrade `MerchantController` + tambah `CustomerCrmController` & `CustomerAnalyticsController`: 11 segmen filter, tab 6-in-1 Customer 360° lintas **semua cabang**, tabel `customer_tags`, `customer_tag_assignments`, `customer_notes`, export CSV terfilter & JSON PDP, Akuisisi Funnel, Boncos Monitor, Reset PIN/Pass/OTP, Blokir Akun. | Ryan bisa memeriksa 100% profil, HPP, transaksi semua toko, riwayat kalkulator, tag/catatan, dan kirim WA ke customer mana pun tanpa celah. |
| **Phase 3: Action Center & Keuangan Pro (MRR, Webhook, Voucher)** | Tambah `ActionCenterController` (`/admin/tindakan`), upgrade `BillingAdminController` (`/analitik` MRR/ARR/Churn 12 bulan), `WebhookAdminController` + tombol Cek Status Mayar Live, tabel `promo_codes`, fitur Akun Rekanan/VIP. | Rekonsiliasi Mayar 1-klik dari UI, laporan keuangan akurat memisahkan promo/rekanan, Action Center tanpa noise. |
| **Phase 4: Komunikasi WA Broadcast, In-App Announcement & CMS Status** | Tambah `CommunicationAdminController`, tabel `whatsapp_message_logs`, `admin_wa_broadcasts`, `in_app_announcements`, `status_incidents`; tambah pengumuman di layout User Dashboard + update `/status`. | Broadcast WA tersegmentasi berjalan aman, log pesan terbaca, pengumuman muncul rapi di layar merchant. |
| **Phase 5: Mesin Harga Sandbox, Kesehatan Sistem, Tim Admin & QA Penuh** | Tambah CRUD Campaign & Satuan di `PricingEngineController`, `SystemHealthController` (storage WebP, queue `failed_jobs`, DB stats, latency check), `TeamAdminController` (RBAC Superadmin/Support + 2FA), audit log filter + export, serta full PHPUnit test suite + browser visual QA Light/Dark Mobile & Desktop. | 100% PHPUnit lulus tanpa error, zero `font-bold`/`placeholder`, zero N+1 berat, siap deploy ke `dev`/`staging`/`main` Server 4. |

### Checklist Acceptance Criteria QA Wajib Lulus
- [ ] Tampilan Desktop (`1280x800`) dan Mobile (`390x844`) Admin identik dengan User Dashboard di 4 tema & Light/Dark True Black mode tanpa overflow horizontal.
- [ ] Seluruh nama route & behavior test lama (`DedicatedPagesFlowTest`, `RinciinCoreFlowTest`) tetap lolos 100%.
- [ ] Customer dengan 2+ outlet menampilkan agregat & rincian data **seluruh outlet** di Customer 360° tanpa query N+1 berlebih.
- [ ] Reset keamanan user (PIN/Password/OTP), Blokir akun (mengakhiri sesi user), Impersonasi, Tambah Tag/Notes CRM, & Kirim WA ke customer teruji di PHPUnit dan tercatat lengkap di `admin_audit_logs`.
- [ ] MRR & laporan pendapatan mengabaikan akun gratis/rekanan/manual-free dan hanya menghitung tagihan `paid` berbayar nyata.
- [ ] Export CSV merchant terfilter, CSV audit log, CSV laporan pendapatan, dan JSON portabilitas UU PDP valid dengan UTF-8 BOM & IDOR/RBAC guard (`support` ditolak `403` untuk aksi sensitif `superadmin`).
