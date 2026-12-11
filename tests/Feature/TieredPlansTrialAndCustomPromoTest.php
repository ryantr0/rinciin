<?php

namespace Tests\Feature;

use App\Enums\PlanStatus;
use App\Models\Admin;
use App\Models\AppSetting;
use App\Models\BusinessProfile;
use App\Models\CalculationCampaign;
use App\Models\Campaign;
use App\Models\CashflowEntry;
use App\Models\CustomCampaignSubmission;
use App\Models\Platform;
use App\Models\PriceCalculation;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\SubscriptionBillingService;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TieredPlansTrialAndCustomPromoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
        AppSetting::setValue('active_qris_gateway', 'manual_static');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_full_lifecycle_free_to_pro_trial_softlock_day8_upgrade_offer_and_cycles(): void
    {
        $day1 = Carbon::parse('2026-12-01 10:00:00');
        Carbon::setTestNow($day1);

        $user = User::query()->create([
            'whatsapp_number' => '6281911002233',
            'full_name_optional' => 'Bu Dewi Kuliner',
            'plan_status' => PlanStatus::Free,
            'plan_tier' => User::PLAN_TIER_FREE,
            'free_calc_used' => 3,
        ]);
        $store1 = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Pusat',
            'is_default' => true,
        ]);
        $menu1 = Product::query()->create([
            'business_profile_id' => $store1->id,
            'name' => 'Ayam Bakar Madu',
            'category' => 'Makanan',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 13000,
        ]);

        // 1. Pembelian pertama user Free: tampil 3 paket (1 bln, tanpa tab cycle 3/6/12 bln), HANYA Pro Max diskon 20% (Rp 39.999)
        $this->actingAs($user)->get(route('app.billing.paywall'))
            ->assertOk()
            ->assertSee('Pilih Paket Langganan Pertama')
            ->assertSee('Rp 24.999')
            ->assertSee('Rp 39.999')
            ->assertSee('Rp 49.999')
            ->assertSee('Diskon 20%')
            ->assertDontSee('Durasi Hemat Tersedia')
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('font-bold', false)
            ->assertDontSee('font-semibold', false);

        // Cek pembelian perdana Pro Max mendapat diskon 20% (Rp 49.999 -> Rp 39.999), sedangkan cycle tetap dipaksa 1m
        $firstBuyerMax = User::query()->create([
            'whatsapp_number' => '6281911009988',
            'plan_status' => PlanStatus::Free,
            'plan_tier' => User::PLAN_TIER_FREE,
        ]);
        BusinessProfile::query()->create(['user_id' => $firstBuyerMax->id, 'business_name_optional' => 'Warung Max', 'is_default' => true]);
        $this->actingAs($firstBuyerMax)->post(route('app.billing.qris.create'), [
            'plan_tier' => User::PLAN_TIER_PRO_MAX,
            'billing_cycle' => EntitlementService::CYCLE_1Y,
        ])->assertRedirect();
        $firstMaxSub = Subscription::query()->where('user_id', $firstBuyerMax->id)->latest('id')->firstOrFail();
        $this->assertSame(User::PLAN_TIER_PRO_MAX, $firstMaxSub->plan_tier);
        $this->assertSame(EntitlementService::CYCLE_1M, $firstMaxSub->billing_cycle);
        $this->assertSame(39999, $firstMaxSub->amount_idr);
        $this->assertSame(10000, $firstMaxSub->credited_amount_idr);

        // User utama memilih Pro 1 Bulan (normal Rp 24.999, tanpa diskon 30% awal)
        $this->actingAs($user)->post(route('app.billing.qris.create'), [
            'plan_tier' => User::PLAN_TIER_PRO,
            'billing_cycle' => EntitlementService::CYCLE_1Y,
        ])->assertRedirect();

        $proSub = Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame(User::PLAN_TIER_PRO, $proSub->plan_tier);
        $this->assertSame(EntitlementService::CYCLE_1M, $proSub->billing_cycle);
        $this->assertSame(24999, $proSub->amount_idr);
        $this->assertSame(0, $proSub->credited_amount_idr);
        $this->assertFalse($proSub->is_upgrade_offer);

        // 2. Hari ke-1 Lunas -> aktif Pro 30 hari + Free Offer 7 Hari Full Akses (pro_max)
        $admin = Admin::query()->create(['name' => 'Super', 'email' => 'tier-admin@test.local', 'password' => 'secret123']);
        $billing = app(SubscriptionBillingService::class);
        $billing->markAsPaid($proSub, $admin, 'Lunas Pro pertama');

        $user->refresh();
        $this->assertSame(User::PLAN_TIER_PRO, $user->plan_tier);
        $this->assertSame(User::PLAN_TIER_PRO_MAX, $user->effectivePlanTier());
        $this->assertTrue($user->isTrialUnlockActive());
        $this->assertTrue($user->has_used_full_trial);
        $this->assertEquals($day1->copy()->addDays(7)->timestamp, $user->trial_unlock_ends_at->timestamp);
        $this->assertEquals($day1->copy()->addDays(14)->timestamp, $user->upgrade_offer_ends_at->timestamp);
        $this->assertEquals($day1->copy()->addDays(30)->timestamp, $user->pro_expires_at->timestamp);

        // Selama 7 hari trial: HPP Detail, Arus Kas, dan tambah Cabang #2 & #3 SEMUA berhasil!
        $this->actingAs($user)->get(route('app.calculator.index'))
            ->assertOk()
            ->assertSee('Free Offer 7 Hari Full Akses aktif');

        $this->actingAs($user)->put(route('app.products.hpp.update', $menu1), [
            'items' => [
                ['group_type' => 'bahan_baku', 'item_name' => 'Ayam', 'qty_amount' => 1, 'unit_name' => 'potong', 'cost_idr' => 11000],
                ['group_type' => 'kemasan', 'item_name' => 'Box', 'qty_amount' => 1, 'unit_name' => 'pcs', 'cost_idr' => 2000],
            ],
        ])->assertRedirect(route('app.products.show', $menu1));

        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $store1->id,
            'cash_date' => $day1->toDateString(),
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'description' => 'Beli Gas Trial',
            'amount_idr' => 25000,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('app.profile.businesses.store'), [
            'business_name_optional' => 'Cabang Kedua',
        ])->assertRedirect(route('app.profile.edit'));

        $this->actingAs($user)->post(route('app.profile.businesses.store'), [
            'business_name_optional' => 'Cabang Ketiga',
        ])->assertRedirect(route('app.profile.edit'));

        $store2 = BusinessProfile::query()->where('user_id', $user->id)->where('business_name_optional', 'Cabang Kedua')->firstOrFail();
        $store3 = BusinessProfile::query()->where('user_id', $user->id)->where('business_name_optional', 'Cabang Ketiga')->firstOrFail();

        // 3. Lompat ke Hari ke-8 (setelah trial 7 hari habis): Soft-Lock aktif, data tetap utuh, Offer Diskon Upgrade muncul!
        $day8 = $day1->copy()->addDays(7)->addHours(2);
        Carbon::setTestNow($day8);

        $user->refresh();
        $this->assertFalse($user->isTrialUnlockActive());
        $this->assertTrue($user->isUpgradeOfferWindowActive());
        $this->assertSame(User::PLAN_TIER_PRO, $user->effectivePlanTier());

        $entitlement = app(EntitlementService::class);
        $this->assertSame([$store2->id, $store3->id], $entitlement->lockedStoreIds($user));
        $this->assertFalse($entitlement->canAccessHppDetail($user));
        $this->assertFalse($entitlement->canAccessCashflow($user));

        // Data HPP, Arus Kas & Cabang TIDAK terhapus (soft-lock)
        $this->assertDatabaseHas('product_hpp_items', ['product_id' => $menu1->id, 'item_name' => 'Ayam']);
        $this->assertDatabaseHas('cashflow_entries', ['business_profile_id' => $store1->id, 'description' => 'Beli Gas Trial']);
        $this->assertDatabaseHas('business_profiles', ['id' => $store2->id]);
        $this->assertDatabaseHas('business_profiles', ['id' => $store3->id]);

        // Tulis ke HPP Detail, Arus Kas, atau cabang terkunci -> redirect paywall
        $this->actingAs($user)->put(route('app.products.hpp.update', $menu1), [
            'items' => [['group_type' => 'bahan_baku', 'item_name' => 'Bumbu', 'cost_idr' => 1000]],
        ])->assertRedirect(route('app.billing.paywall', ['reason' => 'plan_upgrade', 'feature' => 'hpp', 'tier' => 'pro_plus']));

        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $store1->id,
            'cash_date' => $day8->toDateString(),
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'description' => 'Gas Terkunci',
            'amount_idr' => 22000,
        ])->assertRedirect(route('app.billing.paywall', ['reason' => 'plan_upgrade', 'feature' => 'cashflow', 'tier' => 'pro_plus']));

        $this->actingAs($user)->post(route('app.products.store'), [
            'business_profile_id' => $store2->id,
            'name' => 'Menu Cabang Terkunci',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
        ])->assertRedirect(route('app.billing.paywall', ['reason' => 'store_locked', 'tier' => 'pro_plus']));

        // Sementara di Toko #1 (Pro aktif): Hitung Cepat, Tambah Menu + 1 angka Modal HPP Simpel, dan Penjualan tetap LANCAR!
        $this->actingAs($user)->post(route('app.products.store'), [
            'business_profile_id' => $store1->id,
            'name' => 'Es Teh Jumbo',
            'category' => 'Minuman',
            'offline_price_idr' => 8000,
            'manual_hpp_idr' => 3500,
        ])->assertRedirect(route('app.products.index'));

        $simpleMenu = Product::query()->where('name', 'Es Teh Jumbo')->firstOrFail();
        $this->assertSame(3500, $simpleMenu->cached_hpp_idr);
        $this->assertFalse($simpleMenu->is_boncos);

        // Banner Offer Diskon Upgrade muncul di dashboard & Paywall tampilkan selisih murni Pro -> Pro+ Rp 14.999 & Pro -> Pro Max Rp 24.999
        $this->actingAs($user)->get(route('app.calculator.index'))
            ->assertOk()
            ->assertSee('Offer Diskon Upgrade')
            ->assertSee('Rp 14.999');

        $this->actingAs($user)->get(route('app.billing.paywall'))
            ->assertOk()
            ->assertSee('Offer Diskon Upgrade Paket')
            ->assertSee('Rp 14.999')
            ->assertSee('Rp 24.999');

        // Cek selisih murni Pro -> Pro+ Rp 14.999 & Pro -> Pro Max Rp 24.999
        $proOfferMap = $entitlement->availableUpgradeOffers($user);
        $this->assertSame(14999, $proOfferMap[User::PLAN_TIER_PRO_PLUS]['payable_idr']);
        $this->assertSame(25000, $proOfferMap[User::PLAN_TIER_PRO_PLUS]['credited_amount_idr']);
        $this->assertSame(24999, $proOfferMap[User::PLAN_TIER_PRO_MAX]['payable_idr']);
        $this->assertSame(25000, $proOfferMap[User::PLAN_TIER_PRO_MAX]['credited_amount_idr']);

        // 4. Upgrade Pro -> Pro+ di Hari ke-8: bayar selisih murni Rp 14.999 (hemat Rp 25.000 dari Rp 39.999) & masa aktif +7 hari!
        $this->actingAs($user)->post(route('app.billing.qris.create'), [
            'plan_tier' => User::PLAN_TIER_PRO_PLUS,
            'as_upgrade' => 1,
        ])->assertRedirect();

        $upgradeSub = Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertTrue($upgradeSub->is_upgrade_offer);
        $this->assertSame(User::PLAN_TIER_PRO, $upgradeSub->credited_from_plan_tier);
        $this->assertSame(25000, $upgradeSub->credited_amount_idr);
        $this->assertSame(14999, $upgradeSub->amount_idr);

        $expectedExpiryAfterDay8Upgrade = $day8->copy()->addDays(30); // max(oldExpiry + 7d = day37, day8 + 30d = day38)
        $billing->markAsPaid($upgradeSub, $admin, 'Lunas upgrade Pro+ selisih 14.999');

        $user->refresh();
        $this->assertSame(User::PLAN_TIER_PRO_PLUS, $user->plan_tier);
        $this->assertTrue($user->has_completed_first_cycle);
        $this->assertNotNull($user->upgrade_offer_consumed_at);
        $this->assertEquals($expectedExpiryAfterDay8Upgrade->timestamp, $user->pro_expires_at->timestamp);

        // HPP, Arus Kas & Cabang #2 langsung terbuka kembali; Cabang #3 tetap soft-lock sampai Pro Max!
        $this->assertTrue($entitlement->canAccessHppDetail($user));
        $this->assertTrue($entitlement->canAccessCashflow($user));
        $this->assertSame([$store3->id], $entitlement->lockedStoreIds($user));

        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $store2->id,
            'cash_date' => $day8->toDateString(),
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'description' => 'Gas Cabang 2 Terbuka',
            'amount_idr' => 22000,
        ])->assertRedirect();
        $this->assertDatabaseHas('cashflow_entries', ['business_profile_id' => $store2->id, 'description' => 'Gas Cabang 2 Terbuka']);

        // 5. Upgrade Pro+ -> Pro Max: bayar selisih murni Rp 9.999 (hemat Rp 40.000 dari Rp 49.999) -> Cabang #3 ikut terbuka (Unlimited)!
        $proMaxUpgrade = $billing->createQrisInvoice($user, null, null, User::PLAN_TIER_PRO_MAX, EntitlementService::CYCLE_1M, true);
        $this->assertSame(9999, $proMaxUpgrade->amount_idr);
        $this->assertSame(40000, $proMaxUpgrade->credited_amount_idr);
        $billing->markAsPaid($proMaxUpgrade, $admin, 'Lunas upgrade Pro Max selisih 9.999');

        $user->refresh();
        $this->assertSame(User::PLAN_TIER_PRO_MAX, $user->plan_tier);
        $this->assertSame([], $entitlement->lockedStoreIds($user));

        // 6. Setelah cycle pertama terbuka (has_completed_first_cycle = true), pilihan cycle 3 Bln / 6 Bln / 1 Thn aktif dengan harga .999 tepat
        $this->actingAs($user)->get(route('app.billing.paywall', ['renew' => 1]))
            ->assertOk()
            ->assertSee('Durasi Hemat Tersedia')
            ->assertSee('3 Bulan')
            ->assertSee('6 Bulan')
            ->assertSee('1 Tahun');

        $this->assertSame(64999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO, EntitlementService::CYCLE_3M));
        $this->assertSame(119999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO, EntitlementService::CYCLE_6M));
        $this->assertSame(199999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO, EntitlementService::CYCLE_1Y));
        $this->assertSame(99999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO_PLUS, EntitlementService::CYCLE_3M));
        $this->assertSame(189999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO_PLUS, EntitlementService::CYCLE_6M));
        $this->assertSame(319999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO_PLUS, EntitlementService::CYCLE_1Y));
        $this->assertSame(129999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO_MAX, EntitlementService::CYCLE_3M));
        $this->assertSame(239999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO_MAX, EntitlementService::CYCLE_6M));
        $this->assertSame(399999, $entitlement->priceForPlanAndCycle(User::PLAN_TIER_PRO_MAX, EntitlementService::CYCLE_1Y));

        $yearlySub = $billing->createQrisInvoice($user, null, null, User::PLAN_TIER_PRO_MAX, EntitlementService::CYCLE_1Y, false);
        $this->assertSame(399999, $yearlySub->amount_idr);
        $this->assertSame(365, $yearlySub->duration_days);
    }

    public function test_manual_custom_promo_slider_calculates_silently_logs_research_and_admin_can_promote(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281977889900',
            'full_name_optional' => 'Pak Budi Geprek',
            'plan_status' => PlanStatus::Pro,
            'plan_tier' => User::PLAN_TIER_PRO,
            'pro_expires_at' => now()->addMonth(),
        ]);
        $store = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Geprek Mantap',
            'is_default' => true,
        ]);
        $product = Product::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Geprek Komplit',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
            'cached_hpp_idr' => 12000,
            'is_active' => true,
        ]);

        // 1. Halaman Hitung Cepat tampilkan kontrol promo manual slider persentase (1% - 100%) TANPA placeholder, TANPA bold, TANPA teks riset admin, dan tetap 0% di tarif resmi platform!
        $calcPage = $this->actingAs($user)->get(route('app.calculator.index'))
            ->assertOk()
            ->assertSee('Promo / Voucher Sendiri')
            ->assertSee('+ Tambah Promo')
            ->assertSee('Persentase Potongan Promo (1% - 100%)')
            ->assertSee('type="range"', false)
            ->assertDontSee('riset', false)
            ->assertDontSee('Riset', false)
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('font-bold', false)
            ->assertDontSee('font-semibold', false);

        $visibleHtml = strip_tags(preg_replace('/<(script|style|template)\b[^>]*>.*?<\/\1>/is', '', $calcPage->getContent()) ?? '');
        $this->assertStringNotContainsString('%', $visibleHtml);

        // 2. Hitung baseline tanpa promo manual vs dengan promo manual "Promo Flash Gajian" (15)
        $this->actingAs($user)->post(route('app.calculator.calculate'), [
            'product_id' => $product->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [],
        ])->assertRedirect();
        $baselineCalc = PriceCalculation::query()->latest('id')->firstOrFail();

        $this->actingAs($user)->post(route('app.calculator.calculate'), [
            'product_id' => $product->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [],
            'custom_promos' => [
                ['name' => 'Promo Flash Gajian', 'percent' => 15],
            ],
        ])->assertRedirect();
        $customCalc = PriceCalculation::query()->latest('id')->firstOrFail();

        $this->assertGreaterThan($baselineCalc->recommended_price_idr, $customCalc->recommended_price_idr);

        $customPivot = CalculationCampaign::query()
            ->where('calculation_id', $customCalc->id)
            ->where('is_custom', true)
            ->firstOrFail();
        $this->assertNull($customPivot->campaign_id);
        $this->assertSame(15, $customPivot->custom_rate_percent);
        $this->assertSame('Promo Flash Gajian', $customPivot->label_snapshot);
        $this->assertGreaterThan(0, $customPivot->deduction_idr);

        // 3. Tampilan hasil Hitung Cepat menampilkan breakdown promo sendiri tanpa tanda % dan tanpa info riset
        $resultPage = $this->actingAs($user)->get(route('app.calculator.index', ['calc_id' => $customCalc->id]))
            ->assertOk()
            ->assertSee('Promo Flash Gajian')
            ->assertSee('Promo Sendiri')
            ->assertDontSee('riset', false);

        $visibleResultHtml = strip_tags(preg_replace('/<(script|style|template)\b[^>]*>.*?<\/\1>/is', '', $resultPage->getContent()) ?? '');
        $this->assertStringNotContainsString('%', $visibleResultHtml);

        // 4. Data promo manual masuk secara senyap ke tabel riset admin
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $submission = CustomCampaignSubmission::query()->latest('id')->firstOrFail();
        $this->assertSame($user->id, $submission->user_id);
        $this->assertSame($store->id, $submission->business_profile_id);
        $this->assertSame($shopee->id, $submission->platform_id);
        $this->assertSame('Promo Flash Gajian', $submission->promo_name);
        $this->assertSame('promo flash gajian', $submission->promo_name_normalized);
        $this->assertSame(15, $submission->promo_percent);
        $this->assertSame(CustomCampaignSubmission::STATUS_NEW, $submission->review_status);

        // 5. Admin Panel menampilkan halaman Riset Promo User dan bisa mempromosikannya ke katalog resmi
        $admin = Admin::query()->create(['name' => 'Super Riset', 'email' => 'riset-admin@test.local', 'password' => 'secret123']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pricing.research'))
            ->assertOk()
            ->assertSee('Promo Flash Gajian')
            ->assertSee('15%')
            ->assertDontSee('fixed inset-0', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('placeholder="', false);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pricing.research.promote', $submission), [
                'label' => 'Promo Flash Gajian',
                'percent' => 15,
            ])
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame(CustomCampaignSubmission::STATUS_PROMOTED, $submission->review_status);
        $this->assertNotNull($submission->promoted_campaign_id);

        $official = Campaign::query()->findOrFail($submission->promoted_campaign_id);
        $this->assertSame('Promo Flash Gajian', $official->label);
        $this->assertSame($shopee->id, $official->platform_id);
        $this->assertEquals(0.15, (float) $official->promo_rate);
        $this->assertTrue($official->is_active);
    }
}
