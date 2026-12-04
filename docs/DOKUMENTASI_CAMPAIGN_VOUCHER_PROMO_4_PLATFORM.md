# Dokumentasi Lengkap Campaign, Voucher, Promo & Rumus Potongan 4 Platform F&B (Rinciin)

**Terakhir Diperbarui:** 4 Desember 2026  
**Scope:** **ShopeeFood**, **GrabFood**, **GoFood**, dan **Maxim Food** (Ekosistem F&B Delivery Indonesia)  
**Basis Pembuktian:**
1. Dokumentasi resmi Pusat Bantuan & Developer Portal masing-masing platform (Shopee Partner / Help Shopee, GrabMerchant Help Centre / Developer Grab, GoBiz / Gojek Help, Maxim Merchant Indonesia).
2. Data transaksi, rincian paket promo, dan payout riil akun mitra **Mie Ayam Sesemangkuk Pondok Aren** (Yudhis) per November - Desember 2026 untuk **ShopeeFood** (11 screenshot) dan **GrabFood** (6 screenshot), dipadukan dengan 15 menu harga offline Rinciin.

---

## 1. Ringkasan Eksekutif & Matriks Perbandingan 4 Platform

| Komponen | ShopeeFood | GrabFood | GoFood | Maxim Food |
| :--- | :--- | :--- | :--- | :--- |
| **Aplikasi / Portal Mitra** | Shopee Partner (`ShopeeFood`) | GrabMerchant (`GrabFood`) | GoBiz / GoFood Merchant Portal | MaximMerchant (`Foods & Goods`) |
| **Komisi Dasar Umum** | 15% - 25% (umum 20%) | 20% - 30% (tergantung PKS/kota) | 20% *(skema lama 12% + Rp 5rb)* | **0% (bebas komisi merchant)** |
| **Tarif Riil Terbukti (Yudhis)** | **25%** (inklusif PPN) | **20%** (inklusif PPN, order tanpa promo) | Belum ada struk mitra | 0% (aturan resmi Maxim Merchant) |
| **PPN 11% atas Komisi** | Umumnya inklusif di tarif kontrak | Tergantung PKS (bisa inklusif 20% atau +11% mis. 22,2% / 33,3%) | **+11% atas komisi & biaya tetap** | Rp 0 (tidak ada komisi merchant) |
| **Biaya Jasa Tetap / Order** | Rp 0 *(tarik saldo non-bank mitra Rp 3.000)* | Rp 0 | **Rp 1.000 + PPN 11% = Rp 1.110** | Rp 0 |
| **Basis Hitung Komisi saat Ada Diskon/Promo** | **Setelah** Diskon Menu / Flash Sale / Subsidi Voucher Makanan; **tidak** dikurangi Voucher Ongkir | **Setelah** diskon yang didanai merchant (`Net Sales` + refund `Co-Fund - Commission`) | **Setelah** diskon yang ditanggung merchant | Tidak ada pemotongan komisi |
| **Model Promo Dominan** | Paket Subsidi Eksklusif (`Standard+` / `Premium+`), Flash Sale, Checkout Murah, Deals, Ads (CPC) | Promo Mandiri (incl. Ongkir min. belanja), Co-Funding Campaign, Diskon Puas, GrabUnlimited, Dine Out, GrabAds (CPO) | Promo Mandiri, Rekomendasi Promo / Promo Maksimal (AI cart discount), Mode Hemat / Rabu Ongkir, GoFood Ads (PPC) | Harga Coret Mandiri, Banner Co-branding gratis, In-App Ads, Voucher dari Maxim |
| **API Publik untuk Kalkulator** | Tidak ada *(open.shopee.com khusus e-commerce)* | Hanya POS Partner resmi (`grabfood-api-sdk-php`) & mengunci menu di app | Hanya POS Partner resmi (`api.gobiz.co.id`) | Tidak ada API POS publik |

### Klasifikasi Beban Biaya Promo di Semua Platform
Di luar komisi wajib, seluruh program promo di aplikasi ojol terbagi menjadi **3 kategori biaya**:
1. **Promo Mandiri (*Merchant-Funded*):** 100% potongan ditanggung toko (0% subsidi platform). Contoh: Diskon Menu/Harga Coret, Voucher Toko, Paket Bundling, Free Item, Diskon Ongkir Mandiri.
2. **Campaign Co-Funding (*Subsidi Bersama*):** Total diskon yang dilihat pembeli dibagi berdasarkan persentase kesepakatan antara **Merchant** dan **Platform** (misal 49:51, 50:50, atau 70:30).
3. **Iklan Berbayar (*Ads*):** Dipotong terpisah dari saldo toko atau kredit iklan, menggunakan model **CPC** (*Cost-Per-Click* di ShopeeFood/GoFood) atau **CPO** (*Cost-Per-Order* di GrabAds).

---

## 2. ShopeeFood (`Shopee Partner`)

### 2.1 Struktur Komisi, PPN & Settlement
- **Komisi Penjualan Standar:** Kisaran umum Indonesia **15% - 25%** (rata-rata umum **20%** + PPN atau kontrak inklusif).
- **Tarif Terbukti di Akun Yudhis:** **25% (sudah inklusif PPN/VAT)**.
- **Settlement & Biaya Penarikan:** Cair ke saldo merchant **D+1 hari kerja**. Gratis biaya transfer ke bank mitra utama (**BCA, BNI, BRI, Mandiri, SeaBank**); penarikan ke rekening di luar bank mitra dikenakan biaya **Rp 3.000** (termasuk PPN).
- **Cara Cek di Aplikasi:** `Shopee Partner > Pengaturan > Pengaturan Pesanan > Komisi Toko`.

### 2.2 Katalog Lengkap Campaign, Voucher & Promo ShopeeFood

#### A. Promo Subsidi Eksklusif / Diskon Terus (*Co-Funding*)
Program patungan voucher makanan dan voucher ongkos kirim antara ShopeeFood dan merchant melalui tab `Marketing > Promo`. Terdiri dari tingkatan paket:

| Paket | Periode & Cakupan | Porsi Subsidi Merchant (Referensi) | Eksposur / Fitur |
| :--- | :--- | :--- | :--- |
| **Standard** | Always On (Harian) & campaign tertentu | Lebih rendah dari Standard+ | Banner standar / Store Page dasar |
| **Standard+** | Always On & Peak Days | Referensi publik umumnya **55% - 70%** dari nilai voucher (beda per kota/PKS) | Featured Collection (Non-Peak & Akhir Pekan), Home Circle |
| **Premium** | Always On & diskon nominal besar | Mengikuti penawaran akun | Slot tayang & visibilitas lebih luas |
| **Premium+** | Always On + Peak Days (Tanggal Kembar & Gajian) | **Terbukti akun Yudhis: 49% ditanggung Merchant (51% Shopee, incl. PPN)** | Featured Collection (Peak & Non-Peak), Campaign Overlay, Home Circle prioritas |

**Rincian Skema Voucher di Dalam Paket `Premium+` (Terbukti dari Screenshot Resmi Shopee Partner Yudhis):**
- Catatan resmi ShopeeFood di dalam rincian paket:
  1. `*Skema voucher di tabel bawah hanyalah contoh, skema voucher promotion fee tidak terbatas`
  2. `**Kalkulasi subsidi merchant diluar perhitungan komisi merchant`
  3. `***Harga sudah termasuk PPN/VAT`
  4. `****Pendaftaran ganda antara Self Registration dan PIC ShopeeFood akan memproses Self Registration`
- **Daftar Jenis Voucher Diskon Makanan & Ongkir di `Premium+`:**
  1. **Checkout Murah\*:** Diskon hingga **50%**, maksimum diskon hingga **Rp 15.000**, **tanpa minimum pembelian** (Rp 0).
  2. **Low ABS\*:** Diskon hingga **60%**, maksimum diskon hingga **Rp 24.000**, minimum pembelian **Rp 20.000 - Rp 40.000**.
  3. **Medium ABS\*:** Diskon hingga **50%**, maksimum diskon hingga **Rp 50.000**, minimum pembelian **Rp 40.000 - Rp 90.000**.
  4. **High ABS\*:** Diskon hingga **40%**, maksimum diskon hingga **Rp 200.000**, minimum pembelian **Rp 100.000 - Rp 120.000**.
  5. **Peak Day Promo\*:** Diskon hingga **65%**, maksimum diskon hingga **Rp 30.000** pada periode tertentu (tanggal kembar / payday).
  6. **Voucher Diskon Ongkir\*:** Diskon ongkir hingga **Rp 20.000** dengan minimum pembelian yang disesuaikan.

#### B. Program Kampanye ShopeeFood Lainnya
1. **Flash Sale ShopeeFood:**
   - Diskon khusus menu pilihan pada sesi jam & kuota stok terbatas.
   - Syarat: menu harus sudah tayang minimal **14 hari** dengan nama yang sama persis.
   - Biaya: selisih harga normal ke harga Flash Sale ditanggung merchant (kecuali ada subsidi khusus); komisi platform dihitung dari **harga setelah diskon Flash Sale**.
2. **Checkout Murah (Program Undangan Sales/BD):**
   - Khusus merchant terpilih dari tim Sales/BD, menyasar top 5 menu terlaris yang sudah tayang minimal **30 hari**, dan harga awal tidak boleh dinaikkan selama periode promo.
   - Ketentuan diskon umumnya minimal **35%** dengan batas harga jual maksimum setelah diskon (misal Rp 27.000), dan tidak dapat digabung voucher lain.
3. **ShopeeFood Deals & ShopeeFood Live (Keranjang Oren):**
   - Pembeli membeli voucher khusus (terkadang seharga Rp 1 atau harga promo) lewat halaman Deals atau live streaming untuk ditukarkan pada menu tertentu di outlet.
   - Melibatkan diskon menu + biaya partisipasi program sesuai kesepakatan campaign.
4. **Voucher Gratis Ongkir Xtra:**
   - Umumnya subsidi pembayaran ShopeePay / SPayLater untuk menekan ongkos kirim pembeli.

#### C. Promo Mandiri (100% Ditanggung Merchant)
1. **Diskon Menu / Harga Coret (Diskon SKU):** Potongan persen atau nominal per item; komisi dihitung dari harga setelah diskon.
2. **Diskon Langsung / Voucher Toko:** Potongan nominal dari subtotal transaksi dengan minimum belanja tertentu; 100% memotong pendapatan merchant.
3. **Paket Bundling / Kombo / Buy 1 Get 1 (`B1G1`, `B1G2`):** Menu paket hemat (seperti kategori `LEBIH HEMAT LAGI` & `B1G2 KELUARGA` pada outlet Yudhis).

#### D. Iklan Berbayar (`ShopeeFood Ads`)
- Menggunakan sistem **Cost-Per-Click (CPC)** dengan budget harian dan bid klik; dipotong dari saldo iklan terpisah di luar potongan komisi per order.

#### E. Aturan Pembatalan Promo Subsidi Eksklusif
- Jika promo **belum mulai**: bisa dibatalkan mandiri di aplikasi Shopee Partner maksimal **H-7** sebelum periode mulai.
- Jika promo **sedang berjalan**: wajib ajukan formulir pembatalan dan diverifikasi tim ShopeeFood dalam **5 - 7 hari kerja**.

---

### 2.3 Rumus Matematis & Bukti Struk Asli ShopeeFood `Premium+`

#### Pembuktian dari 2 Struk Asli (`Mie Ayam Sesemangkuk Pondok Aren`)
1. **Order #146 (03 Des 2026):**
   - Item: `1x Pangsit Chili Kuah Keju (25.500)` + `1x Mie Ayam Pangsit (32.500)`
   - **Subtotal ($S$):** **Rp 58.000** *(harga offline gabungan: Rp 15.000 + Rp 16.500 = Rp 31.500)*
   - **Subsidi Promo Total:** **-Rp 13.920** -> **`13.920 / 58.000 = 24,00%` persis dari Subtotal**
     - `Subsidi Merchant untuk Voucher Makanan` ($V_m$): **-Rp 7.920**
     - `Subsidi Merchant untuk Voucher Pengiriman` ($V_o$): **-Rp 6.000**
   - **Biaya Komisi (25%):** **-Rp 12.520** -> persis $25\% \times (58.000 - 7.920) = 25\% \times 50.080$
   - **Jumlah Penyelesaian (Masuk Kantong):** **Rp 31.560** *(vs offline Rp 31.500 -> selisih +Rp 60)*

2. **Order #3371004941339136531 (01 Des 2026):**
   - Item: `1x HEMAT1 (52.500)` + `1x Pangsit Chili Kuah Keju (25.500)`
   - **Subtotal ($S$):** **Rp 78.000** *(harga offline gabungan: Rp 28.500 + Rp 15.000 = Rp 43.500)*
   - **Subsidi Promo Total:** **-Rp 18.720** -> **`18.720 / 78.000 = 24,00%` persis dari Subtotal**
     - `Subsidi Merchant untuk Voucher Makanan` ($V_m$): **-Rp 13.720**
     - `Subsidi Merchant untuk Voucher Pengiriman` ($V_o$): **-Rp 5.000**
   - **Biaya Komisi (25%):** **-Rp 16.070** -> persis $25\% \times (78.000 - 13.720) = 25\% \times 64.280$
   - **Jumlah Penyelesaian (Masuk Kantong):** **Rp 43.210** *(vs offline Rp 43.500 -> selisih -Rp 290)*

#### Formula Eksak ShopeeFood
Misalkan $S$ = Subtotal menu, $c$ = tarif komisi dasar (misal $0{,}25$), $p_{\text{cap}}$ = rasio total subsidi promo (`0,24` pada dua order Premium+ di atas), $V_m$ = subsidi voucher makanan, dan $V_o$ = subsidi voucher pengiriman:

1. **Alokasi Subsidi Promo (ketika menyentuh cap $p_{\text{cap}} = 24\%$):**
   $$V_{\text{total}} = p_{\text{cap}} \times S, \qquad V_m = p_{\text{cap}} \times S - V_o$$
2. **Biaya Komisi Platform:**
   $$\text{Komisi} = c \times (S - V_m)$$
   *(Penting: `Voucher Pengiriman` $V_o$ TIDAK mengurangi dasar komisi; hanya `Voucher Makanan` $V_m$ yang mengurangi dasar komisi).*
3. **Uang Bersih Masuk Kantong (*Settlement*):**
   $$\text{Net} = S - (V_m + V_o) - c \times (S - V_m)$$
   Untuk $c = 0{,}25$ dan $p_{\text{cap}} = 0{,}24$:
   $$\text{Net} = (1 - 0{,}24)S - 0{,}25(0{,}76S + V_o) = 0{,}57 S - 0{,}25 V_o$$
   - Tanpa beban ongkir ($V_o = 0$): potongan total **43,0%**, cair **57,0%**.
   - Dengan ongkir Rp 5.000 - Rp 6.000 (seperti 2 struk di atas): potongan total **44,6% - 45,6%**, cair **54,4% - 55,4%**.
4. **Rumus Harga Jual Rekomendasi (Target Masuk Kantong = $T$):**
   - **Dengan Paket Premium+ (cap 24% + ongkir $V_o$):**
     $$P_{\text{Shopee}} = \left\lceil \frac{T + 0{,}25 V_o}{0{,}57} \right\rceil_{500}$$
   - **Tanpa Promo (hanya komisi $c$):**
     $$P_{\text{Shopee}} = \left\lceil \frac{T}{1 - c} \right\rceil_{500}$$
   - **Dengan Diskon Menu / Flash Sale Mandiri ($d_{\text{item}}$) tanpa voucher co-funding:**
     Komisi dihitung dari harga setelah diskon item:
     $$P_{\text{sebelum diskon}} = \left\lceil \frac{T}{(1 - c)(1 - d_{\text{item}})} \right\rceil_{500}$$

*Catatan batas observasi:* Untuk order satuan sangat kecil di bawah Rp 25.000 (misal 1 porsi Rp 18.000 di mana 24%-nya hanya Rp 4.320), diperlukan 1 struk order kecil untuk memastikan apakah subsidi ongkir Rp 5.000 - Rp 6.000 ikut ter-cap di 24% atau ditagihkan penuh.

---

## 3. GrabFood (`GrabMerchant`)

### 3.1 Struktur Komisi, PPN & Settlement
- **Komisi Dasar Umum Indonesia:** Berkisar **20% - 30%** tergantung PKS, kategori merchant, dan kota (merchant baru/prioritas sering di 30%, kontrak reguler/tertentu 20%-25%).
- **Skema PPN 11%:** Di PKS GrabFood ada 2 model kontrak:
  - **Sudah termasuk PPN:** misal tertulis 20% inklusif PPN (DPP ~18,01% + PPN).
  - **Belum termasuk PPN:** tarif dasar dikalikan $1{,}11$ (misal 20% -> 22,2%, 25% -> 27,75%, 30% -> 33,3%).
- **Tarif Terbukti di Akun Yudhis (Order Tanpa Promo):**
  - Order `GF-780`: `1x Bakmi Chili Oil Bakso` = **Rp 28.500** (tanpa diskon).
  - `Payout 01 12 2026` masuk BCA 4928: **+Rp 22.800**.
  - Potongan = `28.500 - 22.800 = Rp 5.700` (**tepat 20,00%** dari harga menu, tanpa tambahan PPN 11% terpisah).

### 3.2 Katalog Lengkap Campaign, Voucher & Promo GrabFood

#### A. Promosi Mandiri (`GrabFood Marketing` - 100% Beban Merchant)
Dikelola langsung di aplikasi GrabMerchant; semua potongan dipotong otomatis dari hasil penjualan harian sebelum payout ke bank:
1. **Diskon Persenan (%):** Potongan persentase dari harga menu atau subtotal.
2. **Diskon Angka Tetap (Rp):** Potongan nominal dengan minimum transaksi tertentu.
3. **Diskon Ongkir:** Subsidi ongkos kirim yang didanai toko.
   - **Terbukti aktif di akun Yudhis:** `Diskon Rp 3.000 untuk ongkir dengan pesanan min. Rp 50.000`.
   - Bukti dari `Insights > Sales` (`Gross sales Rp 120.000`, `Net sales Rp 114.000` dari 2 order min. 50rb) serta `GF-192` dan `GF-947`: diskon Rp 3.000 ini **ditanggung 100% oleh merchant** dan langsung memotong `Gross sales` menjadi `Net sales`. Order kecil di bawah Rp 50.000 (`GF-780` Rp 28.500) tidak terkena.
4. **Hidangan Gratis (*Free Item*):** Bonus menu tertentu jika mencapai min. belanja.
5. **Paket Hemat / Bundling:** Paket kombo beberapa item untuk menaikkan *basket size*.

#### B. Program Campaign & Co-Funding Platform
1. **Rekomendasi Promosi / Co-Funding Campaign (Brand Day, Tanggal Kembar, Diskon 30%/50%/70%):**
   - Biaya diskon ditanggung bersama sesuai rasio di S&K campaign (contoh dokumentasi resmi Grab Help Centre: **70% Merchant : 30% Grab** atau **50:50**).
   - **Jebakan Kritis dari Help Center GrabMerchant:** Setelah masa *co-funding* dari Grab berakhir, promo/diskon sering **tetap berjalan otomatis dengan pendanaan 100% oleh merchant**, kecuali merchant mematikan atau mengubahnya manual!
2. **Diskon Puas (Paket Resto Prioritas) & GrabUnlimited:**
   - `Diskon Puas` mencakup kampanye *Always On*, promosi lokal, taktis, dan **Flash Sale**, memberikan visibilitas ekstra (banner, carousel, widget).
   - **Konsekuensi biaya:** Merchant yang bergabung ke paket `Diskon Puas` dikenakan **penyesuaian/kenaikan persentase komisi tambahan** di atas komisi dasar selama periode paket berlangsung (besarannya bervariasi per segmentasi & kota).
   - `GrabUnlimited` adalah langganan konsumen yang memberi potongan ongkir dan akses ke `Diskon Puas` hingga 50%+.
3. **Flash Sale GrabFood:** Diskon kilat slot waktu & kuota tertentu (bisa mandiri atau bagian dari campaign Grab).

#### C. Layanan Non-Delivery & Iklan Berbayar
1. **GrabFood Dine Out (sebelumnya Dine-In Deals):**
   - Pelanggan membeli voucher makan di tempat.
   - **Hitungan biaya resmi Grab:** Tarif layanan Dine Out (contoh di dokumentasi Grab: **5% + pajak**) dihitung dari **total tagihan akhir setelah dikurangi diskon dine-out**.
2. **Ambil Sendiri (*Self Pick-Up*):**
   - Tidak ada ongkir ke konsumen (pembayaran non-tunai). **Ketentuan komisi dasar tetap sama seperti pesanan delivery biasa** kecuali diatur khusus di kontrak restoran.
3. **GrabAds (Search Ads & Banner/Listing Ads):**
   - Menggunakan sistem **Cost-Per-Order (CPO)** dengan `daily average budget`. Merchant **hanya ditagih jika iklan menghasilkan order sukses** (order batal tidak ditagih).
   - Biaya iklan (+ PPN) dipotong langsung dari pendapatan harian toko (`Grab Store Earnings Deduction`) setelah kredit iklan gratis habis.

### 3.3 Rumus Matematis & Urutan Potongan GrabFood
Berdasarkan dokumentasi resmi *GrabMerchant Financial Reporting*:
- **Net Sales:** $\text{Order Value} + \text{Tax on Order Value} - [\text{Discount Funded} + \text{Delivery Fee-Funded}]$ (hanya diskon porsi tanggungan merchant yang mengurangi nilai kotor).
- **Komisi & `Co-Fund - Commission`:** Komisi dihitung dari **Net Sales setelah diskon tanggungan merchant**. Pada transaksi co-funding, Grab mencatat baris `Merchant Co-Fund Order` (potongan porsi promo merchant) dan `Co-Fund - Commission (taxable)` (pengembalian/refund komisi atas nilai promo yang didanai bersama).

**Formula Umum GrabFood:**
Misalkan $P$ = harga jual menu, $c_{\text{eff}}$ = tarif komisi efektif (inkl. PPN jika belum termasuk), $d_m$ = persentase beban diskon merchant (misal $d_{\text{total}} \times \text{porsi merchant}$), $D_o$ = subsidi ongkir tanggungan merchant (misal Rp 3.000 jika order $\ge$ Rp 50.000), dan $A_{\text{cpo}}$ = biaya GrabAds (jika ada):
$$\text{Net} = (1 - c_{\text{eff}}) \times (P - d_m P) - D_o - A_{\text{cpo}}$$
*(Catatan: jika diskon ongkir $D_o$ juga masuk komponen yang mengurangi DPP komisi di kontrak tertentu, perbedaannya sebesar $c_{\text{eff}} \times D_o$, misal $20\% \times 3.000 = \text{Rp } 600$).*

#### Analisis Kasus `GF-192` vs `Payout 23 11 2026` (Data Yudhis)
- Order `GF-192`: `1x Hemat1 (45.500)` + `1x Bakmi Chili Oil Bakso (28.500)` -> **Subtotal Rp 74.000**, `Discount ongkir min. 50rb` **-Rp 3.000**, `Total Rp 71.000` *(offline gabungan: Rp 28.500 + Rp 17.500 = Rp 46.000)*.
- `Payout 23 11 2026` masuk BCA 4928: **+Rp 47.320** *(+Rp 1.320 di atas harga offline!)*.
- Total potongan = `74.000 - 47.320` = **Rp 26.680 (36,05%)**, yaitu komisi 20% (`Rp 14.800`) + ongkir `Rp 3.000` + **selisih Rp 8.880**.
- Perhatikan `8.880 / 1,11 = Rp 8.000` persis (indikasi kuat **GrabAds harian Rp 8.000 + PPN 11%** atau potongan campaign ~12%-15% terpisah yang tidak tercetak di struk kasir order). Perlu 1 screenshot menu `GrabMerchant > Finance > Transactions` tanggal 22 Nov 2026 untuk mengunci 100% nama pos `Rp 8.880` tersebut.

---

## 4. GoFood (`GoBiz` / `GoFood Merchant`)

### 4.1 Struktur Komisi, PPN & Biaya Tetap
- **Skema Komisi Standar Terbuka:** **20% + Rp 1.000 per transaksi** *(historis dulu sempat ada skema 12% + Rp 5.000 sebelum mayoritas beralih ke 20% + Rp 1.000)*.
- **PPN 11% atas Jasa Platform:** Dikenakan **dari nilai komisi dan biaya tetap**, bukan dari total harga makanan:
  - Komisi efektif: $20\% \times 1{,}11 = \mathbf{22{,}2\%}$
  - Biaya tetap efektif: $\text{Rp } 1.000 \times 1{,}11 = \mathbf{\text{Rp } 1.110}$ per order
  - Total potongan wajib tanpa promo: $\mathbf{22{,}2\% \times P + \text{Rp } 1.110}$.
- **Super Partner GoFood:** Status operasional untuk kontrol order langsung (merchant wajib klik Terima/Tolak dalam ~3 menit, driver baru dicari setelah order diterima, meminimalkan pembatalan sepihak).

### 4.2 Katalog Lengkap Campaign, Voucher & Promo GoFood (GoBiz)

#### A. Promo Mandiri (0% Subsidi Gojek - 100% Beban Merchant)
1. **Diskon Menu / Harga Coret (SKU):** Potongan pada menu satuan tertentu (batas minimum diskon umumnya **10%**).
2. **Diskon Total Belanja (*Cart Discount*):** Potongan nominal atau persen pada total keranjang dengan syarat minimum pembelian.
3. **Paket Menu / Bundling:** Penjualan paket kombo dengan harga khusus.
4. **Diskon Ongkir Mandiri:** Subsidi ongkos kirim yang dibayar penuh oleh toko.

#### B. Rekomendasi Promo & Campaign Resmi GoFood (*Co-Funding*)
1. **Promo Maksimal (Reguler & PRO) / Mega Promo / Promo Kulineran:**
   - Menawarkan diskon **30% - 50%** (sering menggunakan penentuan min. belanja & nominal dinamis berbasis AI GoFood).
   - **Pembagian subsidi:** Pada **Diskon Total Belanja** di campaign, Gojek umumnya ikut menyubsidi sekitar **35% - 75%** (atau 50:50 tergantung paket/tier), sedangkan pada **Diskon Menu / SKU** hampir selalu mayoritas atau 100% ditanggung merchant.
2. **GoFood Mode Hemat / Menu Murah & Rabu Ongkir / Rabu Gratis:**
   - Kurasi menu ekonomis dan promo ongkir mingguan (pada kampanye seperti *Rabu Ongkir*, subsidi ongkos kirim dapat ditanggung hingga 100% oleh Gojek).
3. **GoFood PLUS:**
   - Program langganan pembeli di GoFood; merchant mengikuti ketentuan campaign jika masuk ke daftar promo ekosistem pelanggan Plus.

#### C. Pickup & Iklan Berbayar
1. **GoFood Pickup (*Ambil Sendiri*):**
   - Pelanggan bebas ongkir dengan mengambil sendiri via PIN di aplikasi. **Tarif komisi merchant tetap sama dengan pesanan delivery reguler** sesuai paket kerja sama resto di GoBiz.
2. **GoFood Ads:**
   - Sistem **Pay-Per-Click (PPC)** (bayar per klik) dengan budget harian dan optimasi *machine learning* hyperlocal, plus fitur **Combo Iklan & Diskon** untuk menjalankan iklan dan promo bersamaan. Saldo iklan dipotong terpisah di GoBiz.

### 4.3 Rumus Matematis & Urutan Potongan GoFood
Di GoBiz, komisi persentase dihitung dari **harga bersih setelah dikurangi diskon yang ditanggung merchant**, lalu ditambah biaya tetap + PPN 11%:

$$\text{Net} = 0{,}778 \times (P - D_{\text{merchant}}) - 1.110$$

- **Contoh tanpa promo:** Menu jual $P = \text{Rp } 25.000$ -> potongan = $(22{,}2\% \times 25.000) + 1.110 = 5.550 + 1.110 = \text{Rp } 6.660$ -> masuk kantong **Rp 18.340**.
- **Contoh dengan diskon beban merchant 20% (Rp 5.000) pada menu Rp 25.000:**
  Dasar komisi turun menjadi Rp 20.000 -> potongan = $(22{,}2\% \times 20.000) + 1.110 = 4.440 + 1.110 = \text{Rp } 5.550$ -> masuk kantong **Rp 14.450**.
- **Rumus Harga Jual Rekomendasi (Target Masuk Kantong = $T$):**
  $$P_{\text{GoFood}} = \left\lceil \frac{T + 1.110}{0{,}778 \times (1 - d_{\text{merchant}})} \right\rceil_{500}$$
  *(atau jika subsidi promo merchant berbentuk nominal tetap $D_m$: $\left\lceil \frac{T + 1.110 + 0{,}778 D_m}{0{,}778} \right\rceil_{500}$).*
  Perhatikan dampak biaya tetap `Rp 1.110` sangat terasa di menu murah (pada harga Rp 10.000, Rp 1.110 saja sudah memakan 11,1% tambahan!).

---

## 5. Maxim Food (`Maxim Foods & Goods` / `Maxim Merchant`)

### 5.1 Struktur Komisi & Mekanisme Pembayaran
- **Komisi Penjualan Merchant: `0%` (*Commission-Free*).** Maxim tidak mengambil potongan persentase dari harga makanan/produk mitra resmi yang terdaftar di aplikasi `MaximMerchant` / `merchant-id.taximaxim.com`.
- **Mekanisme Pembayaran:** Driver Maxim menalangi pembayaran tunai sesuai harga menu kepada merchant saat ambil pesanan, lalu menagih ke pelanggan. *(Komisi Maxim sebesar 8% - 15%, atau ~3% untuk driver program FOKUS, dipotong dari penghasilan kurir atas tarif pengantaran, bukan dari merchant).*

### 5.2 Katalog Promo & Iklan Maxim Merchant
1. **Harga Coret / Diskon Menu Mandiri:** Merchant dapat memasang harga diskon langsung di `MaximMerchant` (**100% ditanggung toko**, tetap tanpa komisi penjualan tambahan).
2. **Co-Branding Banner Toko:** Fasilitas banner gabungan gratis untuk dipasang di outlet offline mitra.
3. **Iklan Dalam Aplikasi (*In-App Advertising*):** Opsi penempatan bingkai promo / posisi unggulan di aplikasi Maxim.
4. **Kode Promo / Voucher Pelanggan dari Maxim:** Promo/subsidi ongkos kirim atau bonus dari pihak Maxim ke pembeli; tidak memotong harga pokok menu merchant kecuali ada perjanjian kampanye khusus kota.

### 5.3 Rumus Matematis Maxim Food
- Tanpa promo mandiri: $\text{Net} = P \implies P_{\text{Maxim}} = \text{Target Kantong (Harga Offline)}$.
- Dengan diskon mandiri $D_m$: $\text{Net} = P - D_m$.

---

## 6. Simulasi 15 Menu Yudhis di Semua Platform vs Engine Rinciin Sekarang

Menggunakan daftar **15 Harga Offline** dari Ryan, dibandingkan dengan harga aktual Yudhis di foto ShopeeFood (`15/15` menu) dan GrabFood (`4/15` menu yang tampak di struk/Insights), serta kalkulasi ideal untuk 4 platform (pembulatan ke atas Rp 500 agar uang masuk kantong minimal sama dengan Harga Offline):

| Menu | Offline | Shopee Yudhis (Foto) | Shopee Ideal* (`Cap24%+O5k`) | Grab Yudhis (Foto) | Grab (`20%` No Promo) | Grab (`20%+15%` Est.) | GoFood (`No Promo`) | GoFood (`Promo 15%`) | Maxim (`0%`) |
| :--- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Mie Ayam Polos | 10.000 | 18.000 | **20.000** | - | 12.500 | 15.000 | 14.500 | 17.000 | 10.000 |
| Mie Ayam Original | 13.500 | 26.800 | **26.000** | - | 17.000 | 20.000 | 19.000 | 22.500 | 13.500 |
| Mie Ayam Pangsit | 16.500 | 32.500 | **31.500** | **27.500** | 21.000 | 24.500 | 23.000 | 27.000 | 16.500 |
| Mie Ayam Bakso | 16.500 | 32.500 | **31.500** | - | 21.000 | 24.500 | 23.000 | 27.000 | 16.500 |
| Mie Ayam Komplit | 19.500 | 36.500 | **36.500** | **32.000** | 24.500 | 29.000 | 26.500 | 31.500 | 19.500 |
| Bakmi Chili Oil | 14.500 | 27.800 | **28.000** | - | 18.500 | 21.500 | 20.500 | 24.000 | 14.500 |
| Bakmi Chili Oil Pangsit | 17.500 | 33.500 | **33.000** | - | 22.000 | 26.000 | 24.000 | 28.500 | 17.500 |
| Bakmi Chili Oil Bakso | 17.500 | 33.500 | **33.000** | **28.500** | 22.000 | 26.000 | 24.000 | 28.500 | 17.500 |
| Bakmi Chili Oil Komplit | 20.500 | 37.500 | **38.500** | - | 26.000 | 30.500 | 28.000 | 33.000 | 20.500 |
| Pangsit Rebus isi 6 | 12.000 | 22.800 | **23.500** | - | 15.000 | 18.000 | 17.000 | 20.000 | 12.000 |
| Pangsit Chili Oil | 13.000 | 23.500 | **25.500** | - | 16.500 | 19.500 | 18.500 | 21.500 | 13.000 |
| Pangsit Chili Oil Kuah Keju | 15.000 | 25.500 | **29.000** | - | 19.000 | 22.500 | 21.000 | 24.500 | 15.000 |
| **Hemat 1** | 28.500 | **52.500** | **52.500** | **45.500** | 36.000 | 42.000 | 38.500 | 45.000 | 28.500 |
| **Hemat 2** | 25.000 | **46.000** | **46.500** | - | 31.500 | 37.000 | 34.000 | 39.500 | 25.000 |
| **Hemat 3** | 31.500 | **58.000** | **57.500** | - | 39.500 | 46.500 | 42.000 | 49.500 | 31.500 |

### Catatan Audit Menu Yudhis & Gap Engine Rinciin
1. **Audit Menu ShopeeFood Yudhis:** Paket `Hemat 1`, `Hemat 2`, `Hemat 3`, dan `Mie Ayam Komplit` hampir identik dengan rumus `(Offline + 1.250) / 0,57`. Menu satuan `Pangsit Chili Oil Kuah Keju` (25.500), `Mie Ayam Polos` (18.000), dan `Pangsit Chili Oil` (23.500) berisiko minus Rp 855 - Rp 1.715 vs offline jika dibeli satuan sendirian dengan promo + ongkir Rp 5.000.
2. **Status Kalibrasi Engine Rinciin:**
   - **ShopeeFood & GrabFood (Sudah Diterapkan per 4 Des 2026):**
     - `RinciinCoreSeeder.php` & migrasi `deduct_before_commission`: `shopeefood` dikalibrasi ke `25%` (inklusif PPN), `grabfood` ke `20%` (inklusif PPN), dan campaign dipisahkan per `platform_id`.
     - `PricingEngineService.php`: sudah mendukung `deduct_before_commission` (`Voucher Makanan`, `Flash Sale`, `Promo Co-Funding` dipotong sebelum komisi) serta pasangan ShopeeFood `Premium+` + `Voucher Pengiriman` (`24%` cap + komisi `25% * (P - Vm)` -> `Net = 0.57*P - 0.25*Vo`).
     - UI Kalkulator (`app/calculator`), Demo Landing, & Admin `A03` sudah memfilter opsi campaign secara dinamis mengikuti platform yang dipilih.
   - **GoFood & Maxim Food (Menunggu Struk Mitra Yudhis):**
     - Nilai `gofood` (`0.2250`, fixed fee `0`) dan `maxim` (`0.1500`) di `RinciinCoreSeeder.php` sengaja dibiarkan dulu sambil menunggu verifikasi struk mitra atau keputusan penyesuaian tahap berikutnya (`GoFood 20% + Rp 1.000 + PPN 11%` & `Maxim 0%`).

---

## 7. Checklist Update Engine Rinciin & Data Tambahan yang Masih Dibutuhkan

### Status Upgrade Teknis di Rinciin
1. **Selesai - Pemisahan Campaign per Platform (`platform_id`):**
   - **ShopeeFood:** *Potongan Wajib* (`25%`), *Voucher Standar* (`Rp 2.000`, pre-komisi), *Voucher Premium+* (`24%` cap, pre-komisi), *Voucher Pengiriman* (`Rp 5.000`, pasca-komisi dalam cap), plus *Flash Sale* global.
   - **GrabFood:** *Potongan Wajib* (`20%`), *Diskon Ongkir Min. Belanja* (`Rp 3.000`, pasca-komisi), *Promo Co-Funding / Iklan Grab* (`15%`, pre-komisi), plus *Flash Sale* global.
2. **Selesai - Mode `deduct_before_commission` & Guardrail UX Orang Tua:**
   - Di sisi merchant tetap **nol simbol `%`** dengan bahasa sehari-hari; angka desimal hanya berada di backend & Admin `A03`.
3. **Tahap Lanjutan (Setelah Struk GoFood/GrabFinance Masuk):**
   - Kalibrasi **GoFood** (`20% + Rp 1.000 + PPN 11%` efektif `22,2% + Rp 1.110` + Promo Maksimal) dan **Maxim Food** (`0%` commission-free).

### Data Lapangan yang Masih Perlu Dilengkapi dari Yudhis (Jika Ada)
1. **GrabFood:** 1 screenshot `GrabMerchant > Finance > Transactions` tanggal **22 November 2026** (`Payout 23 11 2026` Rp 47.320) untuk memastikan sumber pos `Rp 8.880` (apakah GrabAds CPO/harian atau campaign fee lain).
2. **ShopeeFood:** 1 struk order kecil satuan (`< Rp 25.000`) dan 1 struk tanpa voucher ongkir untuk memastikan batas bawah aturan `24%` cap.
3. **GoFood:** 1-2 struk rincian settlement GoBiz asli jika sudah aktif beroperasi di GoFood.

---

## 8. Sumber & Link Dokumentasi Resmi per Platform

Seluruh aturan komisi, skema co-funding, PPN, dan definisi laporan finansial di atas diambil dari portal bantuan resmi dan halaman pengembang masing-masing platform (link langsung terverifikasi):

### ShopeeFood (`help.shopee.co.id` & `shopeefood.co.id`)
- **Jenis-jenis Promo Merchant ShopeeFood:** https://help.shopee.co.id/portal/4/article/206049-[Merchant-ShopeeFood]-Apa-Saja-Jenis-Promo-yang-Dapat-Diikuti-Merchant-di-ShopeeFood
- **Promo Subsidi Eksklusif (`Standard` / `Premium+`):** https://help.shopee.co.id/portal/4/article/136300-[Merchant-ShopeeFood]-Apa-itu-Promo-Subsidi-Eksklusif
- **Program Flash Sale ShopeeFood:** https://help.shopee.co.id/portal/1/article/163740-[Merchant-ShopeeFood]-Apa-Itu-Program-Flash-Sale-ShopeeFood
- **Program Checkout Murah:** https://help.shopee.co.id/portal/4/article/180643-[Merchant-ShopeeFood]-Apa-Itu-Program-Checkout-Murah
- **Cara Membuat Promo Diskon di Aplikasi Shopee Partner:** https://help.shopee.co.id/portal/4/article/72289-[Merchant-ShopeeFood]-Bagaimana-Cara-Membuat-Promo-Diskon-Melalui-Aplikasi-Shopee-Partner
- **Program ShopeeFood Deals:** https://help.shopee.co.id/portal/4/article/175012-%5BMerchant-ShopeeFood%5D-Apa-Itu-Program-ShopeeFood-Deals
- **Cara Mengetahui Biaya Komisi Toko:** https://help.shopee.co.id/portal/1/article/209123-%5BMerchant-ShopeeFood%5D-Bagaimana-Cara-Mengetahui-Biaya-Komisi
- **Syarat & Ketentuan Merchant (Settlement, Penarikan, PPN):** https://www.shopeefood.co.id/merchants/terms
- **Portal Resmi ShopeeFood Indonesia:** https://shopee.co.id/m/shopeefood

### GrabFood (`help.grab.com`, `merchant.grab.com` & GitHub Resmi)
- **Cara Menggunakan Manajemen Promosi & Iklan:** https://help.grab.com/merchant/id-id/22998510705561-Cara-menggunakan-manajemen-promosi
- **Apa Itu Diskon Puas:** https://help.grab.com/merchant/id-id/4402687395225-Apa-itu-Diskon-Puas
- **Rekomendasi Promosi Co-Funding (GrabAcademy):** https://merchant.grab.com/id-id/grabacademy/default/mau-omzet-naik-gabung-rekomendasi-promosi
- **Biaya Promo, GrabAds CPO & Dine Out:** https://help.grab.com/merchant/id-id/22998666166041
- **Cara Buat Diskon Dine Out:** https://help.grab.com/merchant/id-id/35142052348697
- **Menu GrabFood Mandiri (Aturan Selesai Co-Funding):** https://help.grab.com/merchant/id-id/40001061-Apa-itu-Menu-GrabFood-Mandiri
- **Perhitungan Biaya Jasa GrabFood & Komponen Pajaknya (PPN):** https://help.grab.com/merchant/id-id/11002139459737-Perhitungan-Biaya-Jasa-GrabFood%2FGrabMart-dan-Komponen-Pajaknya
- **Skema Komisi Baru / Tiering:** https://help.grab.com/merchant/id-id/11654633490841-Skema-komisi-baru
- **Istilah Laporan Finansial GrabMerchant:** https://help.grab.com/merchant/id-id/4406026028057
- **PDF Resmi Definisi Laporan GrabMerchant (GMR Definition):** https://hodor-assets.grab.com/attachments/merchant/id-id/articles/28623/rc-upload-1763015397424-2-GMR%20Definition%20-%20Definisi%20Laporan%20GrabMerchant.pdf?grab_external=true
- **Grab Adjustment Categories (`Co-Fund - Commission Adjustment`):** https://help.grab.com/merchant/en-ph/4407754505369-I-want-to-understand-Grab's-adjustment-categories
- **Pesanan Ambil Sendiri (Self Pick-Up):** https://merchant.grab.com/id-id/guides/default/pesanan-ambil-sendiri-self-pick-up
- **GrabUnlimited Indonesia:** https://www.grab.com/id/grabunlimited/
- **GrabFood POS API SDK (PHP) Resmi:** https://github.com/grab/grabfood-api-sdk-php

### GoFood / GoBiz (`gojek.com` & `biztips-cdn.gojek.com`)
- **PDF Resmi Panduan Promo GoFood:** https://biztips-cdn.gojek.com/uploads/Promo_Go_Food_untuk_Dapatkan_Lebih_Banyak_Pelanggan_05575726e3.pdf
- **PDF Resmi Layanan di Aplikasi GoBiz:** https://biztips-cdn.gojek.com/uploads/Kenali_Layanan_Layanan_Di_Gobiz_Untuk_Membantu_Usaha_Anda_5d6abd7170.pdf
- **Promo Maksimal GoFood Diskon 50%:** https://www.gojek.com/blog/gofood/promo-maksimal-gofood-menu-diskon-50-persen
- **GoFood Pickup (Ambil Sendiri):** https://www.gojek.com/blog/gofood/gofood-pickup
- **GoFood Ads (PPC & Combo):** https://www.gojek.com/blog/gofood/category-ad
- **Paket Langganan GoFood PLUS:** https://www.gojek.com/blog/gofood/paket-langganan-gojek
- **Program Super Partner GoFood:** https://www.gojek.com/blog/gofood/super-partner-gofood
- **Portal Resmi GoBiz Indonesia:** https://gojek.com/id-id/gobiz
- **Katalog API Gojek (Partner Integrator):** https://apis.io/providers/gojek/

### Maxim Food (`merchant-id.taximaxim.com`)
- **Portal Resmi MaximMerchant (Commission-Free):** https://merchant-id.taximaxim.com/
- **Panduan Menambah Produk & Pengiriman Maxim:** https://merchant-id.taximaxim.com/guides/addingproduct

### Referensi Komparasi Ekosistem Delivery Indonesia
- **ShopeeFood Commission Guide (Menuthere):** https://menuthere.com/id/delivery-app-commission/shopeefood-indonesia
- **Komparasi Potongan Komisi Aplikasi Pesan Antar (Ideku):** https://www.ideku.io/id/resources/potongan-komisi-aplikasi-pesan-antar-makanan
- **Panduan Markup Menu Delivery Indonesia (Tarekit):** https://tarekit.com/blog/potongan-gofood-grabfood-shopeefood-harga-menu-delivery
