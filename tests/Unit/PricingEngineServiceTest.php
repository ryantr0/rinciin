<?php

namespace Tests\Unit;

use App\Models\Campaign;
use App\Models\Platform;
use App\Services\Pricing\PricingEngineService;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingEngineServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_engine_matches_shopeefood_premium_plus_mockup_numbers(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $campaigns = Campaign::query()->whereIn('code', ['shopee_mandatory', 'voucher_premium'])->get();

        $result = $pricing->simulate(20000, 14000, $shopee, $campaigns);

        // Premium+ (cap 24% sudah mencakup porsi Voucher Pengiriman Rp 5.000 bawaan paket):
        // (20.000 + 0.25*5.000) / 0.57 = 37.280 -> Rp 37.500; Promo 9.000 (Vm 4.000 + Vo 5.000), Komisi 25%*(37.500-4.000)=8.375 -> Net 20.125
        $this->assertSame(37500, $result['recommended_price_idr']);
        $this->assertSame(8375, $result['platform_cut_idr']);
        $this->assertSame(9000, $result['campaign_cut_idr']);
        $this->assertSame(20125, $result['net_payout_idr']);
        $this->assertSame(6125, $result['net_profit_idr']);
        $this->assertFalse($result['is_loss_alert']);
    }

    public function test_voucher_standar_and_legacy_global_rows_are_excluded_from_active_catalog(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $this->assertSame(0, Campaign::query()->where('is_active', true)->whereIn('code', ['voucher_standar', 'platform_mandatory', 'flash_sale'])->count());
        $this->assertSame(0, Campaign::query()->where('is_active', true)->whereNull('platform_id')->count());
        $this->assertSame(0, Campaign::query()->where('campaign_group', Campaign::GROUP_MERCHANT_PROMO)->count());
        $this->assertSame(16, Campaign::query()->where('is_active', true)->count());

        // Item opsional/nol-potongan tetap tersimpan di DB dalam kondisi nonaktif agar kalkulator bersih dan Admin tetap bisa mengaktifkannya
        $this->assertSame(18, Campaign::query()->where('is_active', false)->whereIn('code', [
            'shopee_ongkir',
            'shopee_paket_premium',
            'shopee_checkout_murah',
            'shopee_deals_live',
            'shopee_ads_cpc',
            'shopee_ongkir_xtra',
            'grab_cofund_promo',
            'grab_ads_cpo',
            'grab_dine_out',
            'grab_self_pickup',
            'gofood_promo_awal_maksimal',
            'gofood_mode_hemat',
            'gofood_ads_ppc',
            'gofood_plus',
            'gofood_pickup',
            'maxim_voucher_pelanggan',
            'maxim_inapp_ads',
            'maxim_cobranding',
        ])->count());

        $activeCampaigns = Campaign::query()->where('is_active', true)->get();
        foreach ($activeCampaigns as $camp) {
            $this->assertNotNull($camp->platform_id);
            $this->assertStringNotContainsString('%', $camp->label);
            $this->assertStringNotContainsString('%', (string) $camp->description);
            $this->assertStringNotContainsString('Standard+', $camp->label);
        }
    }

    public function test_pricing_engine_matches_verified_yudhis_shopeefood_and_grabfood_receipts(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $grab = Platform::query()->where('code', 'grabfood')->firstOrFail();

        $shopeePremium = Campaign::query()->where('code', 'voucher_premium')->firstOrFail();
        $shopeeOngkir = Campaign::query()->where('code', 'shopee_ongkir')->firstOrFail();
        $shopeeOngkir->is_active = true;
        $grabOngkir = Campaign::query()->where('code', 'grab_ongkir')->firstOrFail();
        $grabCofund = Campaign::query()->where('code', 'grab_cofund_promo')->firstOrFail();
        $grabCofund->is_active = true;

        // ShopeeFood Order #161 (07 Des 2026): 1x Mie Ayam Pangsit (Offline 17.500), Subtotal 32.500, Vo 4.000, Vm 3.800 (24% cap), Komisi 7.175 -> Net 17.525
        $shopeeOngkir4k = clone $shopeeOngkir;
        $shopeeOngkir4k->subsidy_idr = 4000;
        $order161 = $pricing->evaluatePrice(32500, 0, $shopee, collect([$shopeePremium, $shopeeOngkir4k]));
        $this->assertSame(7175, $order161['platform_cut_idr']);
        $this->assertSame(7800, $order161['campaign_cut_idr']);
        $this->assertSame(17525, $order161['net_payout_idr']);

        // Cukup centang Paket Subsidi Eksklusif Premium+ saja (ongkir Rp 5.000 sudah built-in dalam cap 24%):
        // Mie Ayam Original (13.500) -> 26.000, Mie Ayam Pangsit (17.500) -> 33.000, Mie Ayam Komplit (19.500) -> 36.500, Hemat 1 (28.500) -> 52.500
        $mieOri = $pricing->simulate(13500, 9016, $shopee, collect([$shopeePremium]));
        $this->assertSame(26000, $mieOri['recommended_price_idr']);
        $this->assertGreaterThanOrEqual(13500, $mieOri['net_payout_idr']);

        $miePangsit = $pricing->simulate(17500, 10276, $shopee, collect([$shopeePremium]));
        $this->assertSame(33000, $miePangsit['recommended_price_idr']);
        $this->assertGreaterThanOrEqual(17500, $miePangsit['net_payout_idr']);

        $mieKomplit = $pricing->simulate(19500, 11156, $shopee, collect([$shopeePremium]));
        $this->assertSame(36500, $mieKomplit['recommended_price_idr']);
        $this->assertGreaterThanOrEqual(19500, $mieKomplit['net_payout_idr']);

        $hemat1BuiltIn = $pricing->simulate(28500, 17000, $shopee, collect([$shopeePremium]));
        $this->assertSame(52500, $hemat1BuiltIn['recommended_price_idr']);
        $this->assertGreaterThanOrEqual(28500, $hemat1BuiltIn['net_payout_idr']);

        // ShopeeFood Order #3371004941339136531: Subtotal 78.000, Premium+ 24% cap (Vo 5.000 + Vm 13.720), Komisi 16.070 -> Net 43.210
        $order3371 = $pricing->evaluatePrice(78000, 0, $shopee, collect([$shopeePremium, $shopeeOngkir]));
        $this->assertSame(16070, $order3371['platform_cut_idr']);
        $this->assertSame(18720, $order3371['campaign_cut_idr']);
        $this->assertSame(43210, $order3371['net_payout_idr']);

        // ShopeeFood Order #146: Subtotal 58.000, Vo 6.000, Vm 7.920, Komisi 12.520 -> Net 31.560
        $shopeeOngkir6k = clone $shopeeOngkir;
        $shopeeOngkir6k->subsidy_idr = 6000;
        $order146 = $pricing->evaluatePrice(58000, 0, $shopee, collect([$shopeePremium, $shopeeOngkir6k]));
        $this->assertSame(12520, $order146['platform_cut_idr']);
        $this->assertSame(13920, $order146['campaign_cut_idr']);
        $this->assertSame(31560, $order146['net_payout_idr']);

        // ShopeeFood Order #158: Subtotal 105.500, Vo 11.000, Vm 14.320, Komisi 22.795 -> Net 57.385
        $shopeeOngkir11k = clone $shopeeOngkir;
        $shopeeOngkir11k->subsidy_idr = 11000;
        $order158 = $pricing->evaluatePrice(105500, 0, $shopee, collect([$shopeePremium, $shopeeOngkir11k]));
        $this->assertSame(22795, $order158['platform_cut_idr']);
        $this->assertSame(25320, $order158['campaign_cut_idr']);
        $this->assertSame(57385, $order158['net_payout_idr']);

        // ShopeeFood Standart (struk ayu fi): Subtotal 46.000, Vo 6.000, Vm 4.120 (22% cap), Komisi 10.470 -> Net 25.410
        $shopeeStandart = Campaign::query()->where('code', 'shopee_paket_standard')->firstOrFail();
        $ayuFi = $pricing->evaluatePrice(46000, 0, $shopee, collect([$shopeeStandart, $shopeeOngkir6k]));
        $this->assertSame(10470, $ayuFi['platform_cut_idr']);
        $this->assertSame(10120, $ayuFi['campaign_cut_idr']);
        $this->assertSame(25410, $ayuFi['net_payout_idr']);

        // Simulasi Hemat 1 (Offline 28.500) + Premium+ + Voucher Pengiriman 5.000 -> Harga Jual 52.500
        $hemat1 = $pricing->simulate(28500, 17000, $shopee, collect([$shopeePremium, $shopeeOngkir]));
        $this->assertSame(52500, $hemat1['recommended_price_idr']);
        $this->assertGreaterThanOrEqual(28500, $hemat1['net_payout_idr']);

        // GrabFood GF-780: Subtotal 28.500 tanpa promo -> Komisi 20% = 5.700, Net 22.800
        $gf780 = $pricing->evaluatePrice(28500, 0, $grab, collect());
        $this->assertSame(5700, $gf780['platform_cut_idr']);
        $this->assertSame(0, $gf780['campaign_cut_idr']);
        $this->assertSame(22800, $gf780['net_payout_idr']);

        // GrabFood GF-192: Subtotal 74.000 + Diskon Ongkir 3.000 + Promo Co-Funding 15% -> Net 47.320
        $gf192 = $pricing->evaluatePrice(74000, 0, $grab, collect([$grabOngkir, $grabCofund]));
        $this->assertSame(12580, $gf192['platform_cut_idr']);
        $this->assertSame(14100, $gf192['campaign_cut_idr']);
        $this->assertSame(47320, $gf192['net_payout_idr']);

        // Cross-platform guard: campaign GrabFood tidak ikut memotong simulasi ShopeeFood
        $shopeeClean = $pricing->simulate(20000, 14000, $shopee, collect([$grabOngkir]));
        $this->assertSame(0, $shopeeClean['campaign_cut_idr']);
    }

    public function test_pricing_engine_triggers_alarm_boncos_when_hpp_exceeds_payout(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $campaigns = Campaign::query()->whereIn('code', ['shopee_mandatory', 'voucher_premium'])->get();

        // Offline 12.500 vs HPP 14.000 + Premium+ 24% -> untung bersih <= 0
        $result = $pricing->simulate(12500, 14000, $shopee, $campaigns);

        $this->assertTrue($result['is_loss_alert']);
        $this->assertLessThanOrEqual(0, $result['net_profit_idr']);
    }

    public function test_gofood_calibrated_tariff_and_maxim_commission_free_calibration(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $gofood = Platform::query()->where('code', 'gofood')->firstOrFail();
        $maxim = Platform::query()->where('code', 'maxim')->firstOrFail();

        // GoFood blend 90% struk Yudhis (19% + PPN 11%) & 10% tarif standar (20% + Rp 1.000 + PPN 11%) = 21.201% + Rp 111
        $goBase = $pricing->evaluatePrice(25000, 14000, $gofood, collect());
        $this->assertSame(5411, $goBase['platform_cut_idr']);
        $this->assertSame(19589, $goBase['net_payout_idr']);

        // Bukti nyata GoFood F-3474763979 (Subtotal Rp 39.500 -> aktual komisi Rp 8.330, bersih Rp 31.169)
        $goYudhisOrder = $pricing->evaluatePrice(39500, 16208, $gofood, collect());
        $this->assertSame(8485, $goYudhisOrder['platform_cut_idr']);
        $this->assertSame(31015, $goYudhisOrder['net_payout_idr']);

        // GoFood Diskon Mandiri 10% (diisi manual oleh user) mengurangi dasar komisi sebelum 21.201% + Rp 111
        $goPromo = $pricing->evaluatePrice(25000, 14000, $gofood, collect(), [
            ['name' => 'Diskon Menu Mandiri', 'percent' => 10],
        ]);
        $this->assertSame(2500, $goPromo['campaign_cut_idr']);
        $this->assertSame(4881, $goPromo['platform_cut_idr']);
        $this->assertSame(17619, $goPromo['net_payout_idr']);

        // GoFood simulasi target offline Rp 20.000 -> ceil(20111 / 0.78799 / 500)*500 = Rp 26.000
        $goSim = $pricing->simulate(20000, 14000, $gofood, collect());
        $this->assertSame(26000, $goSim['recommended_price_idr']);
        $this->assertGreaterThanOrEqual(20000, $goSim['net_payout_idr']);

        // GoFood Promo Maksimal PRO (24%) + Menu Banting Harga (25%) & Flash Sale 3 Sesi (35%) & konflik eksklusif
        $goReguler = Campaign::query()->where('code', 'gofood_promo_maksimal')->firstOrFail();
        $goPro = Campaign::query()->where('code', 'gofood_promo_maksimal_pro')->firstOrFail();
        $goBanting = Campaign::query()->where('code', 'gofood_menu_banting_harga')->firstOrFail();
        $goFlash = Campaign::query()->where('code', 'gofood_flash_sale_3_sesi')->firstOrFail();

        $goProBanting = $pricing->evaluatePrice(40000, 0, $gofood, collect([$goPro, $goBanting]));
        $this->assertSame(19600, $goProBanting['campaign_cut_idr']);
        $this->assertSame(4436, $goProBanting['platform_cut_idr']);
        $this->assertSame(15964, $goProBanting['net_payout_idr']);

        $goFlashEval = $pricing->evaluatePrice(20000, 0, $gofood, collect([$goFlash]));
        $this->assertSame(7000, $goFlashEval['campaign_cut_idr']);
        $this->assertSame(2867, $goFlashEval['platform_cut_idr']);
        $this->assertSame(10133, $goFlashEval['net_payout_idr']);

        $this->assertTrue($pricing->hasConflictingCampaigns($gofood, [$goReguler->id, $goPro->id]));
        $this->assertFalse($pricing->hasConflictingCampaigns($gofood, [$goPro->id, $goBanting->id]));

        // Maxim Food 0% commission-free tanpa promo -> harga sama dengan target offline
        $maximSim = $pricing->simulate(20000, 14000, $maxim, collect());
        $this->assertSame(20000, $maximSim['recommended_price_idr']);
        $this->assertSame(0, $maximSim['platform_cut_idr']);
        $this->assertSame(20000, $maximSim['net_payout_idr']);

        // Maxim Food dengan Promo Mandiri 10% manual dari user -> jual Rp 22.500, potongan platform tetap Rp 0
        $maximDiskonSim = $pricing->simulate(20000, 14000, $maxim, collect(), [
            ['name' => 'Diskon Mandiri Toko', 'percent' => 10],
        ]);
        $this->assertSame(22500, $maximDiskonSim['recommended_price_idr']);
        $this->assertSame(0, $maximDiskonSim['platform_cut_idr']);
        $this->assertSame(2250, $maximDiskonSim['campaign_cut_idr']);
        $this->assertSame(20250, $maximDiskonSim['net_payout_idr']);
    }

    public function test_grabfood_diskon_puas_extra_commission_and_grabads_separate_vat_cut(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $grab = Platform::query()->where('code', 'grabfood')->firstOrFail();

        $diskonPuas = Campaign::query()->where('code', 'grab_diskon_puas')->firstOrFail();
        $puasEval = $pricing->evaluatePrice(30000, 15000, $grab, collect([$diskonPuas]));
        $this->assertSame(6000, $puasEval['platform_cut_idr']);
        $this->assertSame(3600, $puasEval['campaign_cut_idr']);
        $this->assertSame(20400, $puasEval['net_payout_idr']);

        // Bukti nyata GF-192: Subtotal 74.000 - Komisi Dasar 20% (14.800) - Diskon Puas Cuan +12% (8.880) - Ongkir 3.000 = 47.320
        $grabOngkir = Campaign::query()->where('code', 'grab_ongkir')->firstOrFail();
        $gf192Real = $pricing->evaluatePrice(74000, 30000, $grab, collect([$diskonPuas, $grabOngkir]));
        $this->assertSame(14800, $gf192Real['platform_cut_idr']);
        $this->assertSame(11880, $gf192Real['campaign_cut_idr']);
        $this->assertSame(47320, $gf192Real['net_payout_idr']);

        // Tambahan Diskon Ongkir 10rb (beban warung 5.500 pasca-komisi) & Super Deals (diskon 30% sebelum komisi)
        $ongkir10k = Campaign::query()->where('code', 'grab_ongkir_10k')->firstOrFail();
        $superDeals = Campaign::query()->where('code', 'grab_super_deals')->firstOrFail();
        $tacticalEval = $pricing->evaluatePrice(100000, 0, $grab, collect([$ongkir10k, $superDeals]));
        // Harga 100.000 - Super Deals 30% (30.000) = dasar komisi 70.000 -> komisi 20% = 14.000; campaign = 30.000 + 5.500 = 35.500 -> Net 50.500
        $this->assertSame(14000, $tacticalEval['platform_cut_idr']);
        $this->assertSame(35500, $tacticalEval['campaign_cut_idr']);
        $this->assertSame(50500, $tacticalEval['net_payout_idr']);

        // Iklan terpisah GrabAds 8.000 + PPN 11% (8.880) di luar potongan komisi order
        $grabAds = Campaign::query()->where('code', 'grab_ads_cpo')->firstOrFail();
        $grabAds->is_active = true;
        $gfAds = $pricing->evaluatePrice(74000, 30000, $grab, collect([$grabOngkir, $grabAds]));
        $this->assertSame(14800, $gfAds['platform_cut_idr']);
        $this->assertSame(11880, $gfAds['campaign_cut_idr']);
        $this->assertSame(8880, $gfAds['separate_ad_cut_idr']);
        $this->assertSame(47320, $gfAds['net_payout_idr']);
    }

    public function test_deduct_before_commission_distinction_and_exclusive_group_conflict_guard(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();

        $paketPremium = Campaign::query()->where('code', 'shopee_paket_premium')->firstOrFail(); // 3500 pre-komisi
        $ongkir = Campaign::query()->where('code', 'shopee_ongkir')->firstOrFail(); // 5000 post-komisi
        $paketPremium->is_active = true;
        $ongkir->is_active = true;
        $paketStandard = Campaign::query()->where('code', 'shopee_paket_standard')->firstOrFail();
        $premiumPlus = Campaign::query()->where('code', 'voucher_premium')->firstOrFail();

        $pre = $pricing->evaluatePrice(40000, 0, $shopee, collect([$paketPremium]));
        $post = $pricing->evaluatePrice(40000, 0, $shopee, collect([$ongkir]));

        $this->assertSame(9125, $pre['platform_cut_idr']);
        $this->assertSame(10000, $post['platform_cut_idr']);

        $this->assertTrue($pricing->hasConflictingCampaigns($shopee, [$paketStandard->id, $premiumPlus->id]));
        $paketPremium->update(['is_active' => true]);
        $this->assertTrue($pricing->hasConflictingCampaigns($shopee, [$paketPremium->id, $premiumPlus->id]));
        $this->assertFalse($pricing->hasConflictingCampaigns($shopee, [$premiumPlus->id, $ongkir->id]));
    }
}
