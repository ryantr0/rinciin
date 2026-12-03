<?php

namespace App\Services\Pricing;

use App\Models\BusinessProfile;
use App\Models\CalculationCampaign;
use App\Models\Campaign;
use App\Models\Platform;
use App\Models\PriceCalculation;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PricingEngineService
{
    /**
     * Untuk ShopeeFood, Subsidi Voucher Eksklusif Standar dan Premium+ hanya boleh dipilih salah satu.
     *
     * @param  array<int, int|string>  $campaignIds
     */
    public function hasConflictingShopeeVouchers(Platform $platform, array $campaignIds): bool
    {
        if ($platform->code !== 'shopeefood' || $campaignIds === []) {
            return false;
        }

        return Campaign::query()
            ->where('is_active', true)
            ->whereIn('id', $campaignIds)
            ->whereIn('code', ['voucher_standar', 'voucher_premium'])
            ->count() > 1;
    }

    /**
     * Hitung simulasi harga jual menggunakan rumus V1 yang selaras mockup A03/D01/M06.
     *
     * @param  Collection<int, Campaign>  $selectedCampaigns
     * @return array<string, mixed>
     */
    public function simulate(
        int $targetKantongIdr,
        int $hppIdr,
        Platform $platform,
        Collection $selectedCampaigns
    ): array {
        $mandatoryCampaigns = Campaign::query()
            ->where('is_active', true)
            ->where('is_mandatory', true)
            ->where(fn ($q) => $q->whereNull('platform_id')->orWhere('platform_id', $platform->id))
            ->get();

        $allCampaigns = $mandatoryCampaigns
            ->merge($selectedCampaigns->where('is_active', true))
            ->unique('id')
            ->sortBy('sort_order')
            ->values();

        $totalSubsidiRp = (int) $allCampaigns->sum('subsidy_idr');
        $totalPromoRate = (float) $allCampaigns->sum('promo_rate');

        $commissionRate = (float) $platform->commission_rate;
        $vatRate = (float) $platform->vat_on_commission_rate;
        $fixedFee = (int) $platform->fixed_fee_idr;
        $roundingStep = max(100, (int) ($platform->rounding_step_idr ?: 500));

        $effectiveCommissionRate = $commissionRate * (1.0 + $vatRate);
        $effectiveRate = $effectiveCommissionRate + $totalPromoRate;

        if ($effectiveRate >= 0.90) {
            throw new InvalidArgumentException('Total faktor potongan melebihi batas aman (0.90). Periksa pengaturan platform.');
        }

        $rawPrice = ($targetKantongIdr + $totalSubsidiRp + $fixedFee) / (1.0 - $effectiveRate);
        $recommendedPrice = (int) (ceil($rawPrice / $roundingStep) * $roundingStep);

        $platformCut = (int) (round(($recommendedPrice * $effectiveCommissionRate) / 100) * 100) + $fixedFee;

        $campaignBreakdown = [];
        $campaignCutTotal = 0;

        foreach ($allCampaigns as $campaign) {
            if ($campaign->is_mandatory && (int) $campaign->subsidy_idr === 0 && (float) $campaign->promo_rate === 0.0) {
                $campaignBreakdown[] = [
                    'campaign_id' => $campaign->id,
                    'code' => $campaign->code,
                    'label' => $campaign->label,
                    'is_mandatory' => true,
                    'deduction_idr' => $platformCut,
                ];
                continue;
            }

            $deduction = (int) $campaign->subsidy_idr
                + (int) (round(($recommendedPrice * (float) $campaign->promo_rate) / 100) * 100);

            $campaignCutTotal += $deduction;
            $campaignBreakdown[] = [
                'campaign_id' => $campaign->id,
                'code' => $campaign->code,
                'label' => $campaign->label,
                'is_mandatory' => (bool) $campaign->is_mandatory,
                'deduction_idr' => $deduction,
            ];
        }

        $netPayout = $recommendedPrice - $platformCut - $campaignCutTotal;
        $netProfit = $netPayout - $hppIdr;
        $isLossAlert = $netProfit <= 0 || $netPayout < $hppIdr;

        return [
            'recommended_price_idr' => $recommendedPrice,
            'platform_cut_idr' => $platformCut,
            'campaign_cut_idr' => $campaignCutTotal,
            'net_payout_idr' => $netPayout,
            'net_profit_idr' => $netProfit,
            'is_loss_alert' => $isLossAlert,
            'hpp_is_zero_warning' => $hppIdr === 0,
            'campaigns' => $campaignBreakdown,
        ];
    }

    /**
     * Eksekusi kalkulasi dan simpan permanen ke price_calculations + calculation_campaigns.
     *
     * @param  array<int, int>  $campaignIds
     */
    public function calculateAndPersist(
        BusinessProfile $profile,
        Product $product,
        Platform $platform,
        array $campaignIds = [],
        bool $isDemoUnlock = false
    ): PriceCalculation {
        $selectedCampaigns = Campaign::query()
            ->where('is_active', true)
            ->whereIn('id', $campaignIds)
            ->where(fn ($q) => $q->whereNull('platform_id')->orWhere('platform_id', $platform->id))
            ->get();

        $sim = $this->simulate(
            (int) $product->offline_price_idr,
            (int) $product->cached_hpp_idr,
            $platform,
            $selectedCampaigns
        );

        return DB::transaction(function () use ($profile, $product, $platform, $sim, $isDemoUnlock): PriceCalculation {
            $calculation = PriceCalculation::query()->create([
                'business_profile_id' => $profile->id,
                'product_id' => $product->id,
                'platform_id' => $platform->id,
                'product_name_snapshot' => $product->name,
                'offline_price_snapshot_idr' => $product->offline_price_idr,
                'hpp_snapshot_idr' => $product->cached_hpp_idr,
                'recommended_price_idr' => $sim['recommended_price_idr'],
                'platform_cut_idr' => $sim['platform_cut_idr'],
                'campaign_cut_idr' => $sim['campaign_cut_idr'],
                'net_payout_idr' => $sim['net_payout_idr'],
                'net_profit_idr' => $sim['net_profit_idr'],
                'is_loss_alert' => $sim['is_loss_alert'],
                'is_demo_unlock' => $isDemoUnlock,
                'created_at' => now(),
            ]);

            foreach ($sim['campaigns'] as $row) {
                CalculationCampaign::query()->create([
                    'calculation_id' => $calculation->id,
                    'campaign_id' => $row['campaign_id'],
                    'label_snapshot' => $row['label'],
                    'deduction_idr' => $row['deduction_idr'],
                ]);
            }

            return $calculation->load(['platform', 'product', 'calculationCampaigns']);
        });
    }
}
