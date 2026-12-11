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
                'commission_rate' => 0.2500,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-04',
                'audit_note' => 'Terverifikasi 2 struk asli ShopeeFood Yudhis (komisi 25% inkl. PPN, dihitung setelah Voucher Makanan).',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'grabfood',
                'name' => 'GrabFood',
                'commission_rate' => 0.2000,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-04',
                'audit_note' => 'Terverifikasi Payout GrabMerchant Yudhis (20% bersih order tanpa promo GF-780; cek Finance 22 Nov utk Rp 8.880).',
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
                'last_audited_at' => '2026-12-04',
                'audit_note' => 'Terverifikasi 2 struk asli ShopeeFood Yudhis (komisi 25% inkl. PPN, tanpa Standard+; Premium+ 24% cap).',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'grabfood',
                'name' => 'GrabFood',
                'commission_rate' => 0.2000,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-04',
                'audit_note' => 'Terverifikasi Payout GrabMerchant Yudhis (20% inkl. PPN GF-780; ongkir Rp 3rb + iklan/promo GF-192 Rp 8.880).',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'gofood',
                'name' => 'GoFood',
                'commission_rate' => 0.2000,
                'fixed_fee_idr' => 1000,
                'vat_on_commission_rate' => 0.1100,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-04',
                'audit_note' => 'Terkalibrasi sesuai tarif resmi GoBiz: komisi 20% + biaya tetap Rp 1.000 + PPN 11% (efektif 22,2% + Rp 1.110).',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'maxim',
                'name' => 'Maxim Food',
                'commission_rate' => 0.0000,
                'fixed_fee_idr' => 0,
                'vat_on_commission_rate' => 0.0000,
                'rounding_step_idr' => 500,
                'last_audited_at' => '2026-12-04',
                'audit_note' => 'Terkalibrasi sesuai aturan resmi MaximMerchant: 0% komisi merchant (tunai penuh lewat driver).',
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
        // Pastikan Standard+ (voucher_standar) serta item global lama non-platform dinonaktifkan atau dihapus.
        foreach (['voucher_standar', 'platform_mandatory', 'flash_sale'] as $legacyCode) {
            $legacyRows = Campaign::query()->where('code', $legacyCode)->get();
            foreach ($legacyRows as $legacy) {
                if ($legacy->calculationCampaigns()->exists()) {
                    $legacy->update(['is_active' => false]);
                } else {
                    $legacy->delete();
                }
            }
        }

        $shopeeId = Platform::query()->where('code', 'shopeefood')->value('id');
        $grabId = Platform::query()->where('code', 'grabfood')->value('id');
        $gofoodId = Platform::query()->where('code', 'gofood')->value('id');
        $maximId = Platform::query()->where('code', 'maxim')->value('id');

        $rows = [
            // === 1. SHOPEEFOOD (13 item; Standard+ dikecualikan) ===
            [
                'code' => 'shopee_mandatory',
                'platform_id' => $shopeeId,
                'label' => 'Potongan Platform ShopeeFood',
                'description' => 'Potongan komisi layanan otomatis untuk setiap pesanan ShopeeFood berhasil',
                'campaign_group' => Campaign::GROUP_MANDATORY,
                'exclusive_group' => null,
                'is_mandatory' => true,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'voucher_premium',
                'platform_id' => $shopeeId,
                'label' => 'Paket Subsidi Eksklusif Premium+',
                'description' => 'Paket unggulan terverifikasi struk dengan batas total subsidi promo mencakup voucher makanan',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => 'shopee_subsidi_eksklusif',
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.2400,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'shopee_ongkir',
                'platform_id' => $shopeeId,
                'label' => 'Voucher Diskon Ongkir ShopeeFood',
                'description' => 'Subsidi ongkir Rp 5.000 per pesanan yang ikut terhitung dalam batas paket bila Premium+ aktif',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 5000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'shopee_paket_standard',
                'platform_id' => $shopeeId,
                'label' => 'Paket Subsidi Eksklusif Standard',
                'description' => 'Paket harian selain level plus dengan estimasi subsidi ringan sebelum komisi',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => 'shopee_subsidi_eksklusif',
                'is_mandatory' => false,
                'subsidy_idr' => 1500,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'code' => 'shopee_paket_premium',
                'platform_id' => $shopeeId,
                'label' => 'Paket Subsidi Eksklusif Premium',
                'description' => 'Paket eksposur menengah dengan estimasi potongan voucher nominal lebih besar',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => 'shopee_subsidi_eksklusif',
                'is_mandatory' => false,
                'subsidy_idr' => 3500,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'code' => 'shopee_checkout_murah',
                'platform_id' => $shopeeId,
                'label' => 'Checkout Murah (Undangan BD)',
                'description' => 'Promo undangan khusus menu terlaris dengan potongan besar dan tidak digabung voucher lain',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => 'shopee_subsidi_eksklusif',
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.3500,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'code' => 'shopee_deals_live',
                'platform_id' => $shopeeId,
                'label' => 'ShopeeFood Deals & Live (Keranjang Oren)',
                'description' => 'Voucher halaman Deals atau siaran Live dengan potongan menu serta biaya partisipasi',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 2500,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 7,
            ],
            [
                'code' => 'shopee_flash_sale',
                'platform_id' => $shopeeId,
                'label' => 'Flash Sale ShopeeFood',
                'description' => 'Diskon kilat jam tertentu yang ditanggung toko dengan komisi dihitung setelah diskon',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 8,
            ],
            [
                'code' => 'shopee_diskon_menu',
                'platform_id' => $shopeeId,
                'label' => 'Diskon Menu / Harga Coret (SKU)',
                'description' => 'Potongan harga coret per item yang ditanggung penuh toko sebelum komisi',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 2000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 9,
            ],
            [
                'code' => 'shopee_voucher_toko',
                'platform_id' => $shopeeId,
                'label' => 'Diskon Langsung / Voucher Toko',
                'description' => 'Voucher nominal toko dengan minimal belanja yang memotong omzet sebelum komisi',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'code' => 'shopee_bundling',
                'platform_id' => $shopeeId,
                'label' => 'Paket Bundling / Beli 1 Gratis 1',
                'description' => 'Menu paket kombo hemat dengan komisi dihitung penuh dari harga jual paket',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 11,
            ],
            [
                'code' => 'shopee_ads_cpc',
                'platform_id' => $shopeeId,
                'label' => 'ShopeeFood Ads (Biaya Iklan Klik)',
                'description' => 'Estimasi biaya iklan harian berbayar dari saldo terpisah di luar potongan komisi order',
                'campaign_group' => Campaign::GROUP_ADS,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 2000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => true,
                'is_active' => true,
                'sort_order' => 12,
            ],
            [
                'code' => 'shopee_ongkir_xtra',
                'platform_id' => $shopeeId,
                'label' => 'Voucher Gratis Ongkir Xtra (ShopeePay)',
                'description' => 'Subsidi ongkos kirim dari kanal pembayaran ShopeePay tanpa memotong uang warung',
                'campaign_group' => Campaign::GROUP_OTHER,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 13,
            ],

            // === 2. GRABFOOD (12 item) ===
            [
                'code' => 'grab_mandatory',
                'platform_id' => $grabId,
                'label' => 'Potongan Platform GrabFood',
                'description' => 'Potongan komisi layanan GrabMerchant otomatis sesuai tarif kerja sama aktif',
                'campaign_group' => Campaign::GROUP_MANDATORY,
                'exclusive_group' => null,
                'is_mandatory' => true,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 14,
            ],
            [
                'code' => 'grab_cofund_promo',
                'platform_id' => $grabId,
                'label' => 'Promo Co-Funding GrabFood',
                'description' => 'Promo patungan resmi seperti Brand Day atau Tanggal Kembar yang dipotong sebelum komisi',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.1500,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 15,
            ],
            [
                'code' => 'grab_diskon_puas',
                'platform_id' => $grabId,
                'label' => 'Diskon Puas & GrabUnlimited',
                'description' => 'Paket Resto Prioritas dengan tambahan penyesuaian komisi layanan selama masa program',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0500,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 16,
            ],
            [
                'code' => 'grab_ongkir',
                'platform_id' => $grabId,
                'label' => 'Diskon Ongkir Min. Belanja GrabFood',
                'description' => 'Subsidi ongkir Rp 3.000 pesanan min. Rp 50.000 sesuai catatan struk GrabMerchant',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 17,
            ],
            [
                'code' => 'grab_flash_sale',
                'platform_id' => $grabId,
                'label' => 'Flash Sale GrabFood',
                'description' => 'Diskon kilat slot waktu dan kuota terbatas dengan komisi dihitung setelah diskon',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 18,
            ],
            [
                'code' => 'grab_diskon_persen',
                'platform_id' => $grabId,
                'label' => 'Diskon Menu Mandiri (Skala Harga)',
                'description' => 'Potongan harga mandiri dari toko per menu yang memotong dasar komisi GrabFood',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.1500,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 19,
            ],
            [
                'code' => 'grab_diskon_nominal',
                'platform_id' => $grabId,
                'label' => 'Diskon Angka Tetap (Rupiah) Mandiri',
                'description' => 'Potongan nominal Rupiah minimal transaksi yang ditanggung penuh toko sebelum komisi',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 20,
            ],
            [
                'code' => 'grab_free_item',
                'platform_id' => $grabId,
                'label' => 'Hidangan Gratis (Bonus Item)',
                'description' => 'Simulasi tambahan modal item gratis untuk syarat minimal belanja pelanggan',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 21,
            ],
            [
                'code' => 'grab_bundling',
                'platform_id' => $grabId,
                'label' => 'Paket Hemat / Bundling GrabFood',
                'description' => 'Paket kombo khusus untuk menaikkan nilai pesanan tanpa tambahan potongan promo',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 22,
            ],
            [
                'code' => 'grab_ads_cpo',
                'platform_id' => $grabId,
                'label' => 'GrabAds (Iklan per Order + Pajak)',
                'description' => 'Estimasi biaya iklan CPO Rp 8.000 ditambah pajak PPN menjadi Rp 8.880 per order sukses',
                'campaign_group' => Campaign::GROUP_ADS,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 8000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.1100,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => true,
                'is_active' => true,
                'sort_order' => 23,
            ],
            [
                'code' => 'grab_dine_out',
                'platform_id' => $grabId,
                'label' => 'GrabFood Dine Out (Makan di Tempat)',
                'description' => 'Tambahan biaya layanan voucher makan di tempat berikut pajak PPN terpisah',
                'campaign_group' => Campaign::GROUP_OTHER,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0500,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.1100,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => true,
                'is_active' => true,
                'sort_order' => 24,
            ],
            [
                'code' => 'grab_self_pickup',
                'platform_id' => $grabId,
                'label' => 'Ambil Sendiri (Self Pick-Up)',
                'description' => 'Pesanan ambil sendiri non-tunai dengan potongan komisi dasar sama seperti delivery',
                'campaign_group' => Campaign::GROUP_OTHER,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 25,
            ],

            // === 3. GOFOOD / GOBIZ (10 item) ===
            [
                'code' => 'gofood_mandatory',
                'platform_id' => $gofoodId,
                'label' => 'Potongan Platform & Biaya Tetap GoFood',
                'description' => 'Komisi layanan plus biaya jasa tetap Rp 1.000 dan PPN Rp 1.110 per order GoBiz',
                'campaign_group' => Campaign::GROUP_MANDATORY,
                'exclusive_group' => null,
                'is_mandatory' => true,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 26,
            ],
            [
                'code' => 'gofood_promo_maksimal',
                'platform_id' => $gofoodId,
                'label' => 'Promo Maksimal / Mega Promo GoFood',
                'description' => 'Campaign patungan GoFood dengan porsi beban toko dikurangi sebelum hitung komisi',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.1500,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 27,
            ],
            [
                'code' => 'gofood_mode_hemat',
                'platform_id' => $gofoodId,
                'label' => 'Mode Hemat / Menu Murah & Rabu Ongkir',
                'description' => 'Kurasi menu ekonomis dan promo ongkir mingguan dengan dukungan subsidi dari Gojek',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 28,
            ],
            [
                'code' => 'gofood_diskon_menu',
                'platform_id' => $gofoodId,
                'label' => 'Diskon Menu / Harga Coret (SKU) GoBiz',
                'description' => 'Diskon satuan menu ditanggung penuh toko dengan komisi dihitung dari harga setelah diskon',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.1000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 29,
            ],
            [
                'code' => 'gofood_diskon_cart',
                'platform_id' => $gofoodId,
                'label' => 'Diskon Total Belanja (Cart Discount)',
                'description' => 'Potongan nominal dari total keranjang dengan minimal belanja sebelum komisi GoFood',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 30,
            ],
            [
                'code' => 'gofood_ongkir_mandiri',
                'platform_id' => $gofoodId,
                'label' => 'Diskon Ongkir Mandiri GoFood',
                'description' => 'Subsidi ongkos kirim Rp 3.000 per order yang dibayar penuh oleh toko',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 3000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 31,
            ],
            [
                'code' => 'gofood_bundling',
                'platform_id' => $gofoodId,
                'label' => 'Paket Menu / Bundling GoFood',
                'description' => 'Harga paket kombo khusus di GoBiz dengan komisi dihitung dari total harga paket',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 32,
            ],
            [
                'code' => 'gofood_ads_ppc',
                'platform_id' => $gofoodId,
                'label' => 'GoFood Ads & Combo Iklan Diskon',
                'description' => 'Estimasi biaya iklan per klik dari saldo terpisah di luar potongan komisi order',
                'campaign_group' => Campaign::GROUP_ADS,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 2500,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => true,
                'is_active' => true,
                'sort_order' => 33,
            ],
            [
                'code' => 'gofood_plus',
                'platform_id' => $gofoodId,
                'label' => 'GoFood PLUS (Langganan Pembeli)',
                'description' => 'Ekosistem diskon ekstra untuk pelanggan berlangganan GoFood Plus sesuai promo aktif',
                'campaign_group' => Campaign::GROUP_OTHER,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 34,
            ],
            [
                'code' => 'gofood_pickup',
                'platform_id' => $gofoodId,
                'label' => 'GoFood Pickup (Ambil Sendiri)',
                'description' => 'Pembeli ambil pesanan memakai PIN dengan potongan layanan tetap sama seperti delivery',
                'campaign_group' => Campaign::GROUP_OTHER,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 35,
            ],

            // === 4. MAXIM FOOD (5 item; bebas komisi Rp 0) ===
            [
                'code' => 'maxim_mandatory',
                'platform_id' => $maximId,
                'label' => 'Potongan Platform Maxim Food (Bebas Komisi)',
                'description' => 'Tarif komisi penjualan resmi MaximMerchant bebas potongan alias Rp 0 ke warung',
                'campaign_group' => Campaign::GROUP_MANDATORY,
                'exclusive_group' => null,
                'is_mandatory' => true,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 36,
            ],
            [
                'code' => 'maxim_diskon_mandiri',
                'platform_id' => $maximId,
                'label' => 'Harga Coret / Diskon Menu Mandiri',
                'description' => 'Diskon mandiri Rp 2.000 yang diatur toko di MaximMerchant tanpa tambahan komisi',
                'campaign_group' => Campaign::GROUP_MERCHANT_PROMO,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 2000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => true,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 37,
            ],
            [
                'code' => 'maxim_voucher_pelanggan',
                'platform_id' => $maximId,
                'label' => 'Kode Promo / Voucher Pelanggan Maxim',
                'description' => 'Subsidi ongkir atau bonus ke pembeli yang ditanggung penuh oleh pihak Maxim',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 38,
            ],
            [
                'code' => 'maxim_inapp_ads',
                'platform_id' => $maximId,
                'label' => 'Iklan Dalam Aplikasi (In-App Ads)',
                'description' => 'Estimasi biaya bingkai promo dan posisi unggulan opsional terpisah dari harga menu',
                'campaign_group' => Campaign::GROUP_ADS,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 2000,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => true,
                'is_active' => true,
                'sort_order' => 39,
            ],
            [
                'code' => 'maxim_cobranding',
                'platform_id' => $maximId,
                'label' => 'Co-Branding Banner Toko (Gratis)',
                'description' => 'Fasilitas spanduk promosi gabungan untuk outlet fisik tanpa biaya potongan',
                'campaign_group' => Campaign::GROUP_OTHER,
                'exclusive_group' => null,
                'is_mandatory' => false,
                'subsidy_idr' => 0,
                'promo_rate' => 0.0000,
                'extra_commission_rate' => 0.0000,
                'ad_vat_rate' => 0.0000,
                'deduct_before_commission' => false,
                'is_separate_ad_fee' => false,
                'is_active' => true,
                'sort_order' => 40,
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
            'subscription_price_idr' => 24999,
            'pro_plus_price_idr' => 39999,
            'pro_max_price_idr' => 49999,
            'free_calc_quota' => 3,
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

## 2. Centang Promo Sesuai Kebutuhan Platform
Baris **Potongan Platform (Wajib)** selalu aktif agar perhitungan tidak menyesatkan. Pilihan promo di bawahnya menyesuaikan platform yang dipilih, seperti Paket Subsidi Eksklusif Premium+ dan Voucher Ongkir di ShopeeFood; Promo Co-Funding, Diskon Puas, atau GrabAds di GrabFood; Promo Maksimal di GoFood; maupun Harga Coret Mandiri bebas komisi di Maxim Food.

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

## 2. Rincian Bahan per Porsi & Kemasan (Gratis 3x Simpan)
Buka tombol **Detail** pada daftar menu lalu pilih **Atur Rincian HPP** untuk mengisi **1. Rincian Bahan per Porsi** dan **2. Kemasan & Bungkus** lengkap dengan nama item, takaran serta satuan, dan biaya per porsi (atau tempel langsung dari catatan HP). Rincian HPP tidak memakai pilihan platform supaya modal warung tetap murni.

## 3. Deteksi Alarm Boncos Otomatis
Apabila total modal HPP lebih besar dari Harga Offline warung, menu langsung diberi tanda merah **Boncos** agar Anda bisa segera menyesuaikan harga atau takaran.
MD,
            ],
            [
                'slug' => 'penjualan-dan-refund',
                'section' => 'menu',
                'title' => 'Penjualan & Daftar Refund',
                'summary' => 'Mencatat omzet terjual harian, menu direfund per nomor order, serta estimasi pendapatan bersih harian murni dari penjualan.',
                'read_minutes' => 4,
                'sort_order' => 5,
                'body_markdown' => <<<'MD'
## 1. Catat Porsi & Omzet Terjual Harian
Klik tombol **+ Tambah** atau isi formulir di Menu Penjualan, pilih menu dari daftar, lalu atur jumlah porsi terjual. Sistem mengunci nilai harga offline dan HPP pada saat dicatat sehingga perubahan resep di masa depan tidak merusak catatan hari ini.

## 2. Catat Menu Direfund
Pesanan yang dibatalkan atau direfund dicatat melalui bagian **Menu Direfund** bersama transaksi harian dengan mengisi Nama Menu, Nama Customer, Nomor Order, dan Nominal Refund manual.

## 3. Estimasi Pendapatan Bersih Harian
Estimasi Pendapatan Bersih Harian menghitung Omzet Masuk dikurangi Modal HPP Terpakai dan Total Refund secara murni tanpa dipotong oleh catatan pengeluaran di Arus Kas.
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
                'title' => 'Uji Coba Gratis & Paket Langganan',
                'summary' => 'Penjelasan kuota 3 kali gratis per fitur, paket Pro / Pro+ / Pro Max, bonus Free Offer 7 Hari Full Akses, diskon upgrade selisih, dan pilihan durasi.',
                'read_minutes' => 4,
                'sort_order' => 8,
                'body_markdown' => <<<'MD'
## 1. Uji Coba Gratis 3x di Setiap Fitur
Semua 4 menu utama terbuka langsung untuk dicoba. Akun baru dapat mencoba **3 kali Hitung Cepat, 3 kali simpan Rincian HPP, 3 kali catat Penjualan/Refund, dan 3 kali input Arus Kas** secara gratis, serta bebas mengelola 1 toko aktif.

## 2. Pilihan 3 Paket + Promo Diskon 20% Pembelian Awal Pro Max
Anda bisa memilih **Pro (Rp 24.999/bln)**, **Pro+ (Rp 39.999/bln)**, atau langsung **Pro Max (Rp 49.999/bln)** dengan **diskon 20% khusus pembelian pertama menjadi Rp 39.999**. Pelanggan baru paket Pro & Pro+ juga langsung mendapatkan **Free Offer 7 Hari Full Akses** untuk mencoba semua fitur lengkap.

## 3. Offer Diskon Upgrade Selisih & Pilihan Durasi (3 Bln / 6 Bln / 1 Thn)
Setelah 7 hari, tersedia upgrade selisih murni tanpa bayar penuh: dari **Pro ke Pro+ cukup Rp 14.999**, dari **Pro ke Pro Max cukup Rp 24.999**, dan dari **Pro+ ke Pro Max cukup Rp 9.999**. Jika tidak upgrade, data HPP, Arus Kas & cabang lama tetap aman tersimpan dan bisa dibuka kembali kapan saja. Setelah bulan pertama, tersedia juga pilihan durasi hemat **3 Bulan, 6 Bulan, dan 1 Tahun**.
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
