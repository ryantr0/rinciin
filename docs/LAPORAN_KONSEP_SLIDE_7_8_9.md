# Laporan Analisis & Adaptasi Video Rinciin 7, 8, 9, 10, 11 ke Foto Slide Carousel

Sumber video di [C:\Users\Ryan\Videos\rinciin](file:///C:/Users/Ryan/Videos/rinciin):
- **Folder 7:** `Gratis Ongkir Siapa yang Bayar.mp4` (`64.8` detik, Mbak Wulan Boba, CTA DM `VOUCHER`)
- **Folder 8:** `Porsi Dikecilin atau Harga Dinaikin.mp4` (`57.3` detik, Kak Dewi Ayam Penyet, CTA DM `PORSI`)
- **Folder 9:** `Menu Baru Harga Berapa.mp4` (`47.2` detik, Teh Rani Dessert Box, CTA DM `MENU`)
- **Folder 10:** `Diskon Toko Siapa yang Nanggung.mp4` (Mas Bayu Kopi Susu, CTA DM `DISKON`)
- **Folder 11:** `Paket Hemat Untung Hemat Juga.mp4` (Bu Sari Nasi Ayam + Es Teh, CTA DM `PAKET`)

---

## 1. Kenapa Ide 7, 8, 9 Bagus Dijadikan Foto Slide (dan Apa yang Wajib Diubah)

Ketiga tema ini **kuat banget** karena bukan langsung jualan aplikasi, melainkan ngebahas **3 masalah harian nyata owner F&B**:
1. **Ikut gratis ongkir & voucher** -> orderan rame tapi untung tipis.
2. **Harga bahan naik** -> dilema kecilin porsi atau naikin harga.
3. **Bikin menu baru** -> takut salah tebak harga atau asal nyontek kompetitor.

Supaya pas berubah dari **video 2D kartun** menjadi **IG Carousel & TikTok Photo Slide (`1080x1350`, gaya `@bizschool.id`)** hasilnya tidak anjlok views-nya, ada **4 penyesuaian penting**:

1. **Slide 1 Jangan Pakai Kartun atau Orang AI Plastik**
   Belajar dari catatan Yudhis sebelumnya, cover orang yang terlihat terlalu AI bikin orang langsung skip. Untuk Slide 1 pakai **foto *still-life* produk & meja kerja asli UMKM** (cup boba + struk nota, piring ayam penyet + bon belanja pasar, dessert box + kemasan) + lingkaran merah breakdown di pojok kiri + headline kontras hitam-oranye + bar bawah `Jangan lupa di save! | Rinciin.`.
2. **Jangan Tampilkan Rumus `"Dibagi 0,75"` di Gambar Slide**
   Rumus bagi desimal cocok untuk video bervoice-over 1 menit, tapi **di Foto Slide pembaca bakal pusing dalam 2 detik** dan langsung geser pergi. Ubah langkah perhitungannya jadi **susunan angka turun ke bawah (Harga Aplikasi -> Potongan -> Biaya Promo -> Modal = Sisa Untung)**, lalu arahkan solusi cepat tanpa rumus ke `rinciin.com` di Slide 5.
3. **Verifikasi Ulang Angka terhadap Mesin Asli `PricingEngineService` Rinciin (`0%` persen di slide)**
   - **Set 1 (Gratis Ongkir / Boba `Rp 20.000`, modal `Rp 9.000`):** Potongan wajib saja `Rp 5.000` + program ongkir `Rp 1.500` + voucher `Rp 2.000` + modal `Rp 9.000` -> sisa **`+Rp 2.500`** (sesuai). Harga naik ke **`Rp 25.000`** menjaga untung sekitar `Rp 6.250` *jika* biaya program & voucher berbentuk nominal tetap `Rp 3.500` (tanpa subsidi persentase; bila pakai `Paket Subsidi Eksklusif Premium+`, mesin Rinciin merekomendasikan sekitar **`Rp 29.000`**).
   - **Set 2 (Ayam Penyet `Rp 25.000`, modal naik `Rp 14.000 -> Rp 17.000`):** Seluruh angka (`+Rp 4.750` turun jadi `+Rp 1.750`, naik ke `Rp 28.000` untung `+Rp 4.000`, atau `Rp 29.000` kembali `+Rp 4.750`) **100% akurat sesuai `PricingEngineService`** (potongan wajib saja).
   - **Set 3 (Dessert Box modal `Rp 15.000`, target untung `+Rp 6.000`):** Harga aman potongan wajib **`Rp 28.000`** (`potong Rp 7.000`, cair `Rp 21.000`, untung **`+Rp 6.000`**) **100% akurat**. Jika ikut `Paket Subsidi Eksklusif Premium+`, Rinciin merekomendasikan sekitar **`Rp 39.500`**.
4. **Gabungkan Trigger Komentar DM (`VOUCHER` / `PORSI` / `MENU`) + Slide 5 Evergreen Rinciin**
   - **Slides 1-4:** Pure edukasi non-hardsell (zero persen `%`, zero klaim `3x`, zero emoji). Di **Slide 4**, sisipkan kalimat ajakan komen keyword (misal: *"Mau cek rinciannya? Komen VOUCHER"* di caption) buat dorong engagement IG/TikTok.
   - **Slide 5:** Tetap pakai template oranye evergreen [slide-5-template-terakhir-rinciin.png](file:///D:/Project%20-%20Rinciin/assets/carousel-bizschool/slide-5-template-terakhir-rinciin.png) dengan tampilan HP asli `rinciin.com` (`@rinciin_id`).

---

## 2. Rancangan Konten 3 Set Foto Slide (Siap Produksi)

### SET 1: Gratis Ongkir, Siapa yang Bayar? (Sudah dibuatkan contoh jadinya!)
- **Slide 1 (Hook Cover):** Foto 3 cup Boba di meja counter kedai + struk nota. Lingkaran merah: *IKUT GRATIS ONGKIR | Harga App Rp 20.000 | Potongan + Promo -Rp 8.500 | Untung Tinggal Rp 2.500?!*. Headline: **"Order boba naik terus, kok untungnya tinggal Rp 2.500?" >>**
- **Slide 2 (Diagram Dikira vs Kenyataan):** Box judul **"Ke Mana Hilangnya Untung Boba?"** -> 3 kolom panah:
  1. `Potongan Wajib` -> `Otomatis dipotong di setiap order` -> `Hilang Rp 5.000`
  2. `Program Ongkir` -> `Bukan selalu ditanggung aplikasi` -> `Kurang Rp 1.500`
  3. `Voucher Toko` -> `Ikut memotong uang cair` -> `Kurang Rp 2.000`
  Penutup: **"Pantes order rame, uang cair tetap tipis?"**
- **Slide 3 (Simulasi Cara Hitung Aman):** Perbandingan `Harga Lama (Rp 20.000)` vs `Harga Aman (Rp 25.000)` saat biaya promo `Rp 3.500` ikut dihitung ke modal (`Rp 9.000 + Rp 3.500 = Rp 12.500`), hasil cair bersih naik dari `Rp 11.500` ke `Rp 15.250` -> untung kembali **`+Rp 6.250 / cup`**. (Catatan bawah: *Simulasi potongan wajib & promo nominal tetap; angka tiap platform bisa berbeda*).
- **Slide 4 (3 Langkah Tahan Dulu + Save):**
  1. Cek dulu aturan biaya program gratis ongkir sebelum centang.
  2. Gabungkan biaya promo & voucher ke daftar hitungan modal.
  3. Pastikan harga baru masih menyisakan untung bersih aman.
  Penutup: **"Biar ramai order sekaligus tetap UNTUNG >>"**
- **Slide 5:** Template Evergreen [slide-5-template-terakhir-rinciin.png](file:///D:/Project%20-%20Rinciin/assets/carousel-bizschool/slide-5-template-terakhir-rinciin.png).
- **Caption IG (`@rinciin_id`) & TikTok:** Padukan edukasi ringkas + `Komen VOUCHER nanti dikirim cara hitungnya lewat DM` + `rinciin.com (link di bio @rinciin_id)`.

---

### SET 2: Porsi Dikecilin atau Harga Dinaikin? (Ayam Penyet)
- **Slide 1 (Hook Cover):** Foto piring ayam penyet + bon belanja pasar kertas tulisan tangan (non-AI look). Lingkaran merah: *BAHAN AYAM NAIK | Modal Awal Rp 14.000 -> Sekarang Rp 17.000 | Sisa Untung Rp 1.750?!*. Headline: **"Harga ayam naik. Porsi dikecilin atau harga dinaikin?" >>**
- **Slide 2 (Diagram 3 Pilihan Berdampingan):** Box judul **"Bandingin 3 Pilihan Dulu"** -> 3 kolom panah:
  1. `Harga Tetap Rp 25rb` -> `Modal naik ke Rp 17rb, jual tetap` -> `Untung sisa Rp 1.750`
  2. `Porsi Dikecilin` -> `Modal turun Rp 15.5rb -> untung Rp 3.250` -> `Risiko ulasan jelek`
  3. `Naikin Harga Rp 28rb` -> `Potong sekitar Rp 7rb, cair Rp 21rb` -> `Untung aman Rp 4.000`
  Penutup: **"Jangan tebak pakai perasaan, pilih pakai data."**
- **Slide 3 (Simulasi Menjaga Untung Awal):** Rumus visual membandingkan `Harga Tetap Rp 25.000` (untung `Rp 1.750`) vs `Harga Dinaikkan ke Rp 29.000` (potongan wajib sekitar `Rp 7.250`, cair `Rp 21.750` - modal `Rp 17.000` = untung balik ke **`+Rp 4.750`** sama seperti sebelum bahan naik!).
- **Slide 4 (3 Langkah Tahan Dulu + Save):**
  1. Hitung selisih kenaikan modal belanja per porsi sebelum ambil keputusan.
  2. Bandingkan untung bersih harga tetap, kecilin porsi, dan naik harga.
  3. Jaga kualitas rasa & porsi agar rating toko tidak turun.
  Penutup: **"Biar bahan naik, usaha tetap KUAT >>"** (CTA Caption: `Komen PORSI`).
- **Slide 5:** Template Evergreen [slide-5-template-terakhir-rinciin.png](file:///D:/Project%20-%20Rinciin/assets/carousel-bizschool/slide-5-template-terakhir-rinciin.png).

---

### SET 3: Menu Baru, Harga Berapa? (Dessert Box)
- **Slide 1 (Hook Cover):** Foto 2 dessert box + sendok kayu + cup kemasan/kardus pengiriman di meja dapur. Lingkaran merah: *MENU BARU | Harga Toko Sebelah Rp 30.000 | Modal Sendiri Sudah Dihitung?*. Headline: **"Menu baru sudah jadi. Asal ikut harga sebelah?" >>**
- **Slide 2 (Diagram 3 Risiko Asal Nebak Harga):** Box judul **"Bahaya Ikut Harga Sebelah"** -> 3 kolom panah:
  1. `Modal Tiap Toko Beda` -> `Takaran bahan & box tidak sama` -> `Bisa diam-diam rugi`
  2. `Lupa Gas & Listrik` -> `Cuma hitung bahan utama kue` -> `Modal bocor halus`
  3. `Lupa Potongan Ojol` -> `Pasang harga sama kayak offline` -> `Cair lebih kecil`
  Penutup: **"Kalau harga nebak, untungnya juga tebak-tebakan."**
- **Slide 3 (Simulasi Hitung Modal Lengkap Dessert Box):**
  `Bahan Baku Rp 11.000` + `Box & Sendok Rp 2.500` + `Gas & Listrik Rp 1.500` = **`Total Modal Rp 15.000`**.
  Target untung bersih **`Rp 6.000`** -> uang cair minimal **`Rp 21.000`**. Simulasi potongan wajib di aplikasi menghasilkan harga aman sekitar **`Rp 28.000`** (`potong Rp 7.000`, cair `Rp 21.000`, untung jelas **`+Rp 6.000`** — tetap lebih murah dari sebelah `Rp 30.000`, dan kalau ikut paket subsidi promo tinggal cek ulang di `rinciin.com`!).
- **Slide 4 (3 Langkah Tentukan Harga Menu Baru + Save):**
  1. Catat semua modal bahan, box, sendok, sampai gas dan listrik per porsi.
  2. Tentukan nominal untung bersih yang benar-benar mau dibawa pulang.
  3. Cek estimasi harga aplikasi sebelum menu dirilis ke pelanggan.
  Penutup: **"Biar menu baru langsung laris & tetap CUAN >>"** (CTA Caption: `Komen MENU`).
- **Slide 5:** Template Evergreen [slide-5-template-terakhir-rinciin.png](file:///D:/Project%20-%20Rinciin/assets/carousel-bizschool/slide-5-template-terakhir-rinciin.png).

---

### SET 4: Diskon Toko, Siapa yang Nanggung? (Kopi Susu) - Folder 10
- **Verifikasi `PricingEngineService`:** Harga `Rp 18.000`, diskon toko `Rp 3.000`, modal `Rp 8.000`. Tanpa diskon, potongan wajib `Rp 4.500` menyisakan `Rp 5.500`. Dengan diskon toko `Rp 3.000` (asumsi potongan dihitung dari harga sebelum diskon), untung tinggal **`+Rp 2.500`**. Untuk target untung sekitar `Rp 5.000`, harga aman potongan wajib berada di kisaran **`Rp 21.500`** (`cair Rp 16.125 - diskon Rp 3.000 - modal Rp 8.000 = +Rp 5.125`).
- **Catatan Penting Platform & Subsidi:** Pada platform tertentu dimana komisi wajib dihitung setelah voucher toko, sisa untung bisa sedikit berbeda (sekitar `Rp 3.250`). Jika ikut `Paket Subsidi Eksklusif Premium+`, mesin Rinciin merekomendasikan sekitar **`Rp 30.500`**.
- **Output:** [contoh-4-diskon-toko](file:///D:/Project%20-%20Rinciin/assets/carousel-ide-789/contoh-4-diskon-toko) (`slide-1.png` sampai `slide-5.png` + `caption.txt`, trigger `DISKON`, foto *still-life* 3 cup es kopi susu di meja kedai tanpa orang/teks).

---

### SET 5: Paket Hemat, Untung Hemat Juga? (Nasi Ayam + Es Teh) - Folder 11
- **Verifikasi `PricingEngineService`:** Untung satuan nasi ayam sekitar `Rp 4.500` + es teh sekitar `Rp 3.500` = **`Rp 8.000`**. Saat dijual paket `Rp 25.000` (modal `Rp 14.500`), potongan wajib `Rp 6.250` menyisakan **`+Rp 4.250`** (selisih **`Rp 3.750`**). Untuk target untung sekitar `Rp 6.000`, harga aman potongan wajib berada di kisaran **`Rp 27.500`** (`cair Rp 20.625 - modal Rp 14.500 = +Rp 6.125`).
- **Catatan Subsidi:** Jika ikut `Paket Subsidi Eksklusif Premium+`, mesin Rinciin merekomendasikan sekitar **`Rp 38.500`**.
- **Output:** [contoh-5-paket-hemat](file:///D:/Project%20-%20Rinciin/assets/carousel-ide-789/contoh-5-paket-hemat) (`slide-1.png` sampai `slide-5.png` + `caption.txt`, trigger `PAKET`, foto *still-life* box nasi ayam + es teh di meja stainless warung tanpa orang/teks).
