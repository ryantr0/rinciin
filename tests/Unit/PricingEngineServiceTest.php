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

    public function test_pricing_engine_matches_mockup_numbers_exactly(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $campaigns = Campaign::query()->whereIn('code', ['platform_mandatory', 'voucher_standar'])->get();

        $result = $pricing->simulate(20000, 14000, $shopee, $campaigns);

        $this->assertSame(28500, $result['recommended_price_idr']);
        $this->assertSame(6300, $result['platform_cut_idr']);
        $this->assertSame(2000, $result['campaign_cut_idr']);
        $this->assertSame(20200, $result['net_payout_idr']);
        $this->assertSame(6200, $result['net_profit_idr']);
        $this->assertFalse($result['is_loss_alert']);
    }

    public function test_pricing_engine_triggers_alarm_boncos_when_hpp_exceeds_payout(): void
    {
        $this->seed(RinciinCoreSeeder::class);

        $pricing = app(PricingEngineService::class);
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $campaigns = Campaign::query()->whereIn('code', ['platform_mandatory', 'voucher_premium'])->get();

        // Offline 12.500 vs HPP 14.000 + Voucher 4.000 -> untung bersih <= 0
        $result = $pricing->simulate(12500, 14000, $shopee, $campaigns);

        $this->assertTrue($result['is_loss_alert']);
        $this->assertLessThanOrEqual(0, $result['net_profit_idr']);
    }
}
