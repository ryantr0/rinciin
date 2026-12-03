# Rinciin (`rinciin.com`) — ERD & Diagram Alur Lengkap Per Fitur Menu

Dokumen ini disusun **ketat hanya mengikuti fitur pada Landing Page Demo Blur, Auth, Profil Header, dan 4 menu utama + sub-menu** (`M00`–`M13` & `D00`–`D06`), tanpa modul tambahan di luar cakupan produk V1 (`Laravel 12 + MySQL 8`).

---

## 1. Peta Fitur Berdasarkan Layar Resmi

| Menu / Layar | Fitur Aktif | Akses | Referensi Mockup |
| :--- | :--- | :--- | :--- |
| **Landing Page + Demo Blur (`M00`, `D00`)** | Tema Oranye & Putih Bersih Rinciin bebas AI slop; di Desktop ada tangan memegang HP demo kalkulator dengan **hasil di-blur** (di Mobile langsung tampil tanpa frame HP), showcase menu HPP/Penjualan/Kas di HP kedua, **Laptop Web Dashboard Showcase**, **Footer Enterprise** 5 kolom, **tanpa harga langganan & tanpa brand lain**, CTA tunggal `Masuk Pakai WhatsApp` | Publik | `M00`, `D00` |
| **Login WhatsApp & Paywall (`M01`–`M04`, `D00B`–`D00C`)** | **Tanpa form daftar terpisah**: langsung masuk cukup pakai **Nomor Telepon & WhatsApp** (`M01`/`D00B`) lalu verifikasi kode WA (`M01B`/`D00C`). Nomor baru otomatis aktif; nama, email & nama bisnis dilengkapi opsional di Profil Setting. Kuota gratis 2x hitung, paywall Rp 12.000/bulan via QRIS | Semua | `M01`, `M01B`, `M02`–`M04`, `D00B`, `D00C` |
| **Menu 1: Hitung Cepat (`M05`–`M06`, `D01`)** | Dropdown `Pilih Produk`, wajib `Pilih 1 Platform` (4 platform), checklist `Campaign / Voucher / Promo` (tanpa `%`), hasil fokus 1 platform terpilih | Gratis 2x / Pro | `M05`, `M06`, `D01` |
| **Menu 2: Tambah Produk + Sub Rincian HPP (`M07`–`M08`, `D02`–`D03`)** | Form `Nama Produk` & `Harga Offline`, list `Produk Tersimpan` bersih (`Detail HPP >`), sub-menu Pro `Rincian HPP` (*Bahan Baku* & *Kemasan*, tanpa platform/campaign/`%`) + deteksi `Boncos` (`HPP > Offline`) | Katalog bebas; Rincian HPP **Wajib Langganan** | `M07`, `M08`, `D02`, `D03` |
| **Menu 3: Penjualan & Pendapatan Harian + Sub Catat Terjual & Refund (`M09`–`M10`, `D04`)** | Kartu hero `Terjual`, `Omzet Masuk`, & `Pendapatan Bersih`; list produk terjual bersih; card terpisah `Produk Direfund` beserta detail customer & nomor order; halaman `+ Tambah` khusus input `Tambah Produk Terjual` + `Produk Direfund` (`Nama Customer`, `Nomor Order`, `Nominal Refund Manual`) | **Wajib Langganan** | `M09`, `M10`, `D04` |
| **Menu 4: Arus Kas + Input Arus Kas Detail (`M11`–`M12`, `D05`)** | Template baru Arus Kas (`Saldo Kas Awal`, `Saldo Kas Akhir`, ringkasan Masuk/Keluar/Bersih, tombol tunggal `+ Input Arus Kas`, kartu `Total Pemasukan Hari Ini`, kartu `Total Pengeluaran Detail` dengan Qty & Satuan, `Alarm Boncos`); halaman input (`Jenis Transaksi` Masuk/Keluar, `Keterangan / Nama Item`, `Kuantitas / Qty`, `Jenis Satuan` 13+Lainnya, `Nominal Uang`, ringkasan `Total Pemasukan / Pengeluaran`) | **Wajib Langganan** | `M11`, `M12`, `D05` |
| **Profil & Ekosistem (`M13`, `D06` — Klik Header Only)** | Hanya dibuka dari avatar/setting di **header** (tidak ada di bottom nav): `Tambah Profil Usaha`, edit `Nama Lengkap`, `Email`, `Nama Bisnis`, kartu produk ekosistem (`flustra.id` catat keuangan & `pesanvo.com` bisnis CRM), serta `Logout` | Akun Login | `M13`, `D06` |

---

## 2. Entity Relationship Diagram (ERD) — Fitur Rinciin

Total **13 entitas ternormalisasi (3NF)** yang langsung dipakai oleh Landing Page Auth, Multi-Profil Usaha, dan 4 menu utama di atas.

```mermaid
erDiagram
    users ||--o{ subscriptions : bayar_langganan_qris
    users ||--o{ business_profiles : tambah_profil_usaha

    business_profiles ||--o{ products : kelola_produk
    business_profiles ||--o{ price_calculations : riwayat_hitung_cepat
    business_profiles ||--o{ daily_sales : catat_penjualan_harian
    business_profiles ||--o{ daily_refunds : catat_refund_manual
    business_profiles ||--o{ cashflow_days : saldo_awal_harian
    business_profiles ||--o{ cashflow_entries : mutasi_arus_kas_detail

    products ||--o{ product_hpp_items : rincian_bahan_kemasan
    products ||--o{ price_calculations : produk_dihitung
    products ||--o{ daily_sales : produk_terjual

    platforms ||--o{ campaigns : daftar_campaign_voucher
    platforms ||--o{ price_calculations : platform_dipilih

    price_calculations ||--o{ calculation_campaigns : rincian_potongan
    campaigns ||--o{ calculation_campaigns : dipakai_dalam_hitungan

    users {
        bigint id PK
        string whatsapp_number UK
        string full_name_optional
        string email_optional UK
        datetime whatsapp_verified_at
        tinyint free_calc_used
        string plan_status
        datetime pro_expires_at
        datetime created_at
        datetime updated_at
    }

    business_profiles {
        bigint id PK
        bigint user_id FK
        string business_name_optional
        boolean is_active
        datetime created_at
        datetime updated_at
    }

    subscriptions {
        bigint id PK
        bigint user_id FK
        string plan_code
        int amount_idr
        string payment_method
        text qris_payload
        string status
        datetime paid_at
        datetime expires_at
        datetime created_at
    }

    products {
        bigint id PK
        bigint business_profile_id FK
        string name
        string category
        int offline_price_idr
        int cached_hpp_idr
        boolean is_boncos
        datetime created_at
        datetime updated_at
    }

    product_hpp_items {
        bigint id PK
        bigint product_id FK
        string group_type
        string item_name
        int cost_idr
        int sort_order
        datetime created_at
    }

    platforms {
        bigint id PK
        string code UK
        string name
        decimal commission_rate
        int fixed_fee_idr
        boolean is_active
    }

    campaigns {
        bigint id PK
        bigint platform_id FK
        string code
        string label
        boolean is_mandatory
        int subsidy_idr
        decimal promo_rate
        boolean is_active
    }

    price_calculations {
        bigint id PK
        bigint business_profile_id FK
        bigint product_id FK
        bigint platform_id FK
        int offline_price_snapshot_idr
        int hpp_snapshot_idr
        int recommended_price_idr
        int platform_cut_idr
        int campaign_cut_idr
        int net_payout_idr
        int net_profit_idr
        boolean is_loss_alert
        datetime created_at
    }

    calculation_campaigns {
        bigint id PK
        bigint calculation_id FK
        bigint campaign_id FK
        int deduction_idr
    }

    daily_sales {
        bigint id PK
        bigint business_profile_id FK
        bigint product_id FK
        date sale_date
        int qty
        int unit_offline_price_idr
        int unit_hpp_idr
        int total_omzet_idr
        int total_profit_idr
        datetime created_at
    }

    daily_refunds {
        bigint id PK
        bigint business_profile_id FK
        date sale_date
        string item_note
        string customer_name
        string order_number
        int manual_refund_idr
        datetime created_at
    }

    cashflow_days {
        bigint id PK
        bigint business_profile_id FK
        date cash_date
        int opening_balance_idr
        datetime updated_at
    }

    cashflow_entries {
        bigint id PK
        bigint business_profile_id FK
        date cash_date
        string entry_type
        string description
        decimal qty
        string unit_name
        int amount_idr
        datetime created_at
    }
```

### Catatan Struktur & Relasi Inti
- **`business_profiles` & `users` (`M01`/`M01B`, `M13` / `D06`)**: **tanpa halaman daftar terpisah**; user cukup masuk awal memakai `whatsapp_number` (`Nomor Telepon / WhatsApp`) + verifikasi kode WA. Jika nomor belum ada, backend otomatis membuat baris `users` dan 1 `business_profiles` default; sedangkan `full_name_optional`, `email_optional`, `business_name_optional`, dan tambahan profil usaha (`+ Tambah Profil`) dilengkapi opsional di halaman Profil Setting (hanya dibuka dari klik avatar/setting di header).
- **`cashflow_days` & `cashflow_entries` (Menu 4 — `M11`/`M12`/`D05`)**:
  - `cashflow_days`: menyimpan saldo awal harian (`opening_balance_idr`) unik per `(business_profile_id, cash_date)`.
  - `cashflow_entries`: menyimpan catatan transaksi kas dari halaman Input Arus Kas (`entry_type`: `masuk` / `keluar`, `cash_date`, `description` keterangan/nama item, `qty` kuantitas, `unit_name` jenis satuan, dan `amount_idr` nominal uang manual).
  - **Standar Dropdown `Jenis Satuan` (`unit_name` — 13 Satuan Utama + `Lainnya`):** `Kg`, `Ons`, `Gram`, `Bungkus`, `Ikat`, `Liter`, `Botol`, `Pcs`, `Pack`, `Dus`, `Tabung`, `Galon`, `Porsi`, plus opsi `Lainnya` (ketik manual bebas saat dipilih).
- **Konsolidasi `Penjualan & Pendapatan Harian` (`M09`) ↔ `Arus Kas` (`M11`):**
  - `Total Pemasukan = SUM(daily_sales.total_omzet_idr) + SUM(cashflow_entries masuk.amount_idr)`
  - `HPP Terpakai = SUM(daily_sales.qty * daily_sales.unit_hpp_idr)`
  - `Pengeluaran Operasional & Belanja = SUM(cashflow_entries keluar.amount_idr)`
  - `Total Refund = SUM(daily_refunds.manual_refund_idr)`
  - `Total Pengeluaran = HPP Terpakai + Pengeluaran Operasional & Belanja + Total Refund`
  - `Arus Kas / Pendapatan Bersih = Total Pemasukan - Total Pengeluaran`
  - `Saldo Kas Akhir = opening_balance_idr + Arus Kas / Pendapatan Bersih`

---

## 3. Diagram Alur Lengkap Per Fitur 4 Menu

### 3.1. Alur Landing Page Demo Blur, Login WhatsApp & Paywall QRIS (`M00`–`M04`, `D00`–`D00C`)

```mermaid
flowchart TD
    LP(["Buka Landing Page Rinciin - M00 / D00"]) --> LP1["Coba Input Demo Kalkulator: Menu, HPP, Offline, Platform & Campaign"]
    LP1 --> LP2["Hasil Simulasi Tampil Di-Blur di Balik Kartu Kunci"]
    LP2 --> WA1(["Halaman Masuk Nomor WhatsApp - M01 / D00B"])

    WA1 --> WA2["Input Nomor Telepon / WhatsApp Aktif dan Klik Kirim Kode ke WhatsApp"]
    WA2 --> WA3(["Halaman Verifikasi Kode WA - M01B / D00C"])
    WA3 --> WA4["Masukkan 4 Digit Kode dari Chat WhatsApp"]
    WA4 --> WA5{"Kode WA Valid?"}
    WA5 -- "Salah / Kedaluwarsa" --> WA3
    WA5 -- "Valid" --> WA6{"Nomor WhatsApp Sudah Ada di users?"}
    WA6 -- "Nomor Baru" --> WA7["Auto-Buat Akun users + Default business_profiles (Nama/Email/Bisnis Opsional di Profil)"]
    WA6 -- "Sudah Ada" --> OKCalc
    WA7 --> OKCalc["Masuk & Buka Hasil Simulasi Terbuka Penuh - M06 / D01"]
    OKCalc --> S5["Gunakan Menu 1 Hitung Cepat - M05 / D01"]

    S5 --> G1{"Aksi Membutuhkan Kuota atau Pro"}
    G1 -- "Klik Buatkan Harga Jual" --> G2{"Status plan_status == pro dan belum expired?"}
    G1 -- "Buka HPP, Penjualan, atau Arus Kas" --> G3{"Status plan_status == pro?"}

    G2 -- "Ya Pro" --> OKCalc
    G2 -- "Tidak Free" --> G4{"Cek free_calc_used < 2?"}
    G4 -- "Ya 0 atau 1" --> G5["Tambah free_calc_used + 1"]
    G5 --> OKCalc
    G4 -- "Habis >= 2" --> M02["Tampil Paywall Wajib Langganan - M02"]

    G3 -- "Ya Pro" --> OKPro["Buka Menu/Sub-Menu Pro"]
    G3 -- "Tidak Free" --> M02

    M02 --> P1{"Pilihan User"}
    P1 -- "Nanti Dulu" --> P2["Kembali ke Menu 2 Tambah Produk - M07"]
    P1 -- "Bayar Rp 12.000 via QRIS" --> M03["Buat Tagihan QRIS pending Rp 12.000 - M03"]
    M03 --> P3["User Scan dan Klik Saya Sudah Bayar"]
    P3 --> P4{"Pembayaran QRIS Terkonfirmasi?"}
    P4 -- "Belum / Menunggu" --> M03
    P4 -- "Lunas" --> P5["Update subscriptions paid dan users plan_status = pro"]
    P5 --> M04["Tampil Status Aktif Tanpa Batas - M04"]
    M04 --> P6{"Pilih Tombol Lanjut"}
    P6 -- "Mulai Hitung Harga Jual" --> S5
    P6 -- "Tambah Produk Pertama" --> P2
```

### 3.2. Menu 1 — Hitung Cepat (`M05` → `M06` / `D01`)

```mermaid
flowchart TD
    H0(["Buka Tab 1 Hitung Cepat - M05"]) --> H1{"Sudah Punya Produk Tersimpan?"}
    H1 -- "Belum / Klik Tambah Produk" --> GoProd["Pindah ke Tab 2 Tambah Produk - M07"]
    H1 -- "Sudah Ada" --> H2["Pilih Produk dari Dropdown Pilih Produk"]

    H2 --> H3["Muat offline_price_idr dan cached_hpp_idr Produk"]
    H3 --> H4["Wajib Pilih 1 Platform: ShopeeFood, GrabFood, GoFood, atau Maxim"]
    H4 --> H5["Tampilkan Checklist Campaign Tanpa Angka Persen"]
    H5 --> H6["Potongan Platform Otomatis Aktif dan Terkunci Wajib"]
    H6 --> H7["Centang Opsional: Voucher Standar, Voucher Premium+, atau Flash Sale"]
    H7 --> H8["Klik Buatkan Harga Jual"]

    H8 --> H9{"Lolos Gate Kuota 2x atau Akun Pro?"}
    H9 -- "Ditolak" --> Paywall(["Buka Paywall QRIS - M02"])
    H9 -- "Lolos" --> H10["Hitung Harga Rekomendasi, Potongan Platform, Subsidi Campaign, Uang Masuk Kantong, Untung Bersih"]
    H10 --> H11{"Cek Untung Bersih vs HPP"}
    H11 -- "Untung Bersih <= 0" --> H12["Status Alarm Boncos Merah"]
    H11 -- "Untung Bersih > 0" --> H13["Status Aman Untung Oranye"]
    H12 --> H14["Simpan Riwayat ke price_calculations dan calculation_campaigns"]
    H13 --> H14
    H14 --> M06(["Tampil Hasil Fokus 1 Platform Terpilih - M06"])
    M06 --> H15{"Klik Ubah atau Hitung Ulang?"}
    H15 -- "Ya" --> H0
```

### 3.3. Menu 2 — Tambah Produk & Rincian HPP (`M07` → `M08` / `D02`–`D03`)

```mermaid
flowchart TD
    P0(["Buka Tab 2 Tambah Produk - M07"]) --> P1["Tampilkan Form Nama Produk, Harga Offline Rp, dan Box Rincian HPP"]
    P1 --> P2{"Aksi User di Menu Produk"}

    P2 -- "Klik + Simpan Produk" --> V1{"Nama Produk dan Harga Offline Valid?"}
    V1 -- "Tidak" --> V2["Tampilkan Pesan Lengkapi Data"]
    V2 --> P1
    V1 -- "Ya" --> V3["Simpan ke Tabel products"]
    V3 --> P3["Tampilkan di List Produk Tersimpan: Nama, Harga Offline, Status, Detail HPP"]

    P2 -- "Klik Rincian HPP atau Detail HPP >" --> CPro{"Cek Akun Pro Aktif?"}
    CPro -- "Free" --> Gate1(["Buka Paywall QRIS - M02"])
    CPro -- "Pro Aktif" --> R0["Buka Rincian HPP Lengkap - M08"]

    R0 --> R1["Kelola 1. Bahan Baku dan 2. Kemasan & Bungkus Tanpa Platform maupun Persen"]
    R1 --> R2["Hitung Total Modal HPP = Bahan Baku + Kemasan"]
    R2 --> R3{"Apakah Total Modal HPP > Harga Offline?"}
    R3 -- "Ya" --> R4["Set is_boncos = true"]
    R3 -- "Tidak" --> R5["Set is_boncos = false"]
    R4 --> R6["Klik Simpan Rincian HPP ke product_hpp_items dan Update products"]
    R5 --> R6
    R6 --> P0
```

### 3.4. Menu 3 — Penjualan & Pendapatan Harian + Halaman Tambah Terjual & Refund (`M09` ↔ `M10` / `D04`)

```mermaid
flowchart TD
    J0(["Buka Tab 3 Penjualan dan Pendapatan Harian - M09"]) --> J1["Ambil Data tanggal sale_date: daily_sales, daily_refunds, dan Potongan cashflow_entries"]
    J1 --> J2["Hitung Kartu Atas: Terjual Porsi, Omzet Masuk, dan Pendapatan Bersih"]
    J2 --> J3["Tampilkan Terpisah: Card Produk Terjual Bersih, Card Produk Direfund Detail Customer/Order, dan Ringkasan Kas Keluar"]

    J3 --> JAct{"Pilih Aksi User"}

    JAct -- "Klik + Tambah atau Ubah Refund" --> M10(["Buka Halaman Catat Terjual dan Refund - M10 / D04"])

    M10 --> SubForm{"Bagian yang Diisi"}
    SubForm -- "1. Tambah Produk Terjual" --> F1["Pilih Produk dari Dropdown dan Atur Stepper Porsi"]
    F1 --> F2["Preview Estimasi Omzet dan Klik + Tambah ke Catatan Terjual"]
    F2 --> F3["Simpan Snapshot Harga, HPP, Omzet, Profit ke daily_sales"]

    SubForm -- "2. Produk Direfund Input Manual" --> RF1["Input Nama Produk, Nama Customer, Nomor Order, dan Nominal Refund Manual"]
    RF1 --> RF2["Klik + Simpan Produk Direfund"]
    RF2 --> RF3["Simpan ke Tabel daily_refunds"]

    F3 --> SaveBack["Klik Simpan dan Kembali ke Penjualan"]
    RF3 --> SaveBack
    SaveBack --> J1

    JAct -- "Klik Lihat Detail Arus Kas" --> GoAK(["Pindah ke Tab 4 Arus Kas - M11"])
```

### 3.5. Menu 4 (Template Baru) — Arus Kas & Halaman Input Arus Kas Detail (`M11` ↔ `M12` / `D05`)

```mermaid
flowchart TD
    K0(["Buka Tab 4 Arus Kas - M11"]) --> K1["Muat cashflow_days saldo awal + Agregasi daily_sales, daily_refunds, dan cashflow_entries"]
    K1 --> K2["Hitung Saldo Kas Akhir = Saldo Awal + Total Pemasukan - Total Pengeluaran"]
    K2 --> K3["Tampilkan Hero Saldo Akhir, Ringkasan Masuk/Keluar/Bersih, Tombol + Input Arus Kas, Total Pemasukan Hari Ini, Total Pengeluaran Detail Qty & Satuan, dan Alarm Boncos"]

    K3 --> KAct{"Aksi User di Arus Kas"}
    KAct -- "Klik + Input Arus Kas" --> M12(["Buka Halaman Input Arus Kas Detail - M12 / D05"])

    M12 --> I1["1. Pilih Jenis Transaksi: Uang Masuk atau Uang Keluar"]
    I1 --> I2["2. Input Keterangan / Nama Item"]
    I2 --> I3["3. Input Kuantitas / Qty dan Pilih Jenis Satuan: Kg, Ons, Gram, Bungkus, Ikat, Liter, Botol, Pcs, Pack, Dus, Tabung, Galon, Porsi, atau Lainnya Ketik Manual"]
    I3 --> I4["4. Input Nominal Uang Manual Rp"]
    I4 --> I5["Preview Otomatis Total Pemasukan dan Total Pengeluaran Hari Ini"]
    I5 --> I6["Klik + Simpan Catatan Arus Kas"]
    I6 --> I7{"Validasi Nominal > 0 & Keterangan Terisi?"}
    I7 -- "Belum Lengkap" --> I2
    I7 -- "Valid" --> I8["Insert Baris ke Tabel cashflow_entries dan Update Ringkasan Saldo"]
    I8 --> K0

    KAct -- "Klik Batal & Kembali ke Arus Kas" --> K0
```

### 3.6. Halaman Profil & Ekosistem (Dibuka dari Header Only — `M13` / `D06`)

```mermaid
flowchart TD
    H0(["User Berada di Salah Satu Menu Utama App"]) --> H1["Klik Ikon Profil & Setting di Header Atas (Bukan di Bottom Nav)"]
    H1 --> P0(["Buka Halaman Profil & Pengaturan - M13 / D06"])

    P0 --> PAct{"Aksi User di Halaman Profil"}
    PAct -- "1. Klik + Tambah Profil" --> A1["Input Nama Bisnis Baru -> Insert business_profiles dan Set Aktif"]
    A1 --> P0

    PAct -- "2-4. Ubah Nama Lengkap, Email, atau Nama Bisnis" --> U1["Edit Field dan Klik Simpan Perubahan Profil"]
    U1 --> U2["Update Tabel users dan business_profiles Aktif"]
    U2 --> P0

    PAct -- "5. Klik Produk Bisnis Lainnya" --> E1{"Pilih Layanan Ekosistem"}
    E1 -- "flustra.id" --> E2["Buka Tab Baru flustra.id - Catat Keuangan"]
    E1 -- "pesanvo.com" --> E3["Buka Tab Baru pesanvo.com - Bisnis CRM"]

    PAct -- "6. Klik Keluar dari Akun" --> L1["Hapus Sesi Login Aktif -> Arahkan ke Masuk WhatsApp - M01 / D00B"]
```
