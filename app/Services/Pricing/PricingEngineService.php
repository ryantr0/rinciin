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
     * Cek apakah ada dua campaign aktif dalam exclusive_group yang sama pada platform terpilih
     * (misalnya Paket Subsidi Eksklusif ShopeeFood / Checkout Murah tidak bisa dipilih bersamaan).
     *
     * @param  array<int, int|string>  $campaignIds
     */
    public function hasConflictingCampaigns(Platform $platform, array $campaignIds): bool
    {
        if ($campaignIds === []) {
            return false;
        }

        $selected = Campaign::query()
            ->where('is_active', true)
            ->whereIn('id', $campaignIds)
            ->where(fn ($q) => $q->whereNull('platform_id')->orWhere('platform_id', $platform->id))
            ->whereNotNull('exclusive_group')
            ->get(['id', 'exclusive_group']);

        return $selected
            ->groupBy('exclusive_group')
            ->contains(fn (Collection $group) => $group->count() > 1);
    }

    /**
     * Wrapper kompatibilitas untuk pengecekan konflik promo eksklusif ShopeeFood.
     *
     * @param  array<int, int|string>  $campaignIds
     */
    public function hasConflictingShopeeVouchers(Platform $platform, array $campaignIds): bool
    {
        return $this->hasConflictingCampaigns($platform, $campaignIds);
    }

    /**
     * Hitung simulasi harga jual optimal agar uang bersih masuk kantong >= targetKantongIdr.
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
        $allCampaigns = $this->resolveActiveCampaigns($platform, $selectedCampaigns);

        $commissionRate = (float) $platform->commission_rate;
        $vatRate = (float) $platform->vat_on_commission_rate;
        $fixedFee = (int) $platform->fixed_fee_idr;
        $effectiveFixedFee = (int) round($fixedFee * (1.0 + $vatRate));
        $roundingStep = max(100, (int) ($platform->rounding_step_idr ?: 500));

        $extraCommissionRate = $this->sumExtraCommissionRate($allCampaigns);
        $totalEffectiveCommissionRate = ($commissionRate + $extraCommissionRate) * (1.0 + $vatRate);

        $rawPrice = $this->solveRawPrice(
            $targetKantongIdr,
            $platform,
            $allCampaigns,
            $totalEffectiveCommissionRate,
            $effectiveFixedFee
        );

        $recommendedPrice = (int) (ceil($rawPrice / $roundingStep) * $roundingStep);

        return $this->evaluatePrice($recommendedPrice, $hppIdr, $platform, $selectedCampaigns);
    }

    /**
     * Hitung rincian potongan platform, campaign, dan masuk kantong untuk harga jual tertentu.
     *
     * @param  Collection<int, Campaign>  $selectedCampaigns
     * @return array<string, mixed>
     */
    public function evaluatePrice(
        int $sellingPriceIdr,
        int $hppIdr,
        Platform $platform,
        Collection $selectedCampaigns
    ): array {
        $allCampaigns = $this->resolveActiveCampaigns($platform, $selectedCampaigns);

        $commissionRate = (float) $platform->commission_rate;
        $vatRate = (float) $platform->vat_on_commission_rate;
        $fixedFee = (int) $platform->fixed_fee_idr;
        $baseEffectiveCommissionRate = $commissionRate * (1.0 + $vatRate);
        $effectiveFixedFee = (int) round($fixedFee * (1.0 + $vatRate));

        [$premiumCampaign, $ongkirCampaign] = $this->detectShopeePremiumOngkirPair($platform, $allCampaigns);

        $preCommissionDeduction = 0;
        $campaignBreakdown = [];
        $campaignCutTotal = 0;
        $separateAdCutTotal = 0;

        foreach ($allCampaigns as $campaign) {
            if ($this->isPureMandatoryPlatformCampaign($campaign)) {
                $campaignBreakdown[] = [
                    'campaign_id' => $campaign->id,
                    'code' => $campaign->code,
                    'label' => $campaign->label,
                    'campaign_group' => $campaign->campaign_group ?? Campaign::GROUP_MANDATORY,
                    'is_mandatory' => true,
                    'is_separate_ad_fee' => false,
                    'extra_commission_rate' => 0.0,
                    'deduction_idr' => 0, // Diisi setelah $platformCut dihitung
                ];
                continue;
            }

            if ((float) ($campaign->extra_commission_rate ?? 0.0) > 0.0) {
                $campaignBreakdown[] = [
                    'campaign_id' => $campaign->id,
                    'code' => $campaign->code,
                    'label' => $campaign->label,
                    'campaign_group' => $campaign->campaign_group ?? Campaign::GROUP_CO_FUNDING,
                    'is_mandatory' => (bool) $campaign->is_mandatory,
                    'is_separate_ad_fee' => (bool) ($campaign->is_separate_ad_fee ?? false),
                    'extra_commission_rate' => (float) $campaign->extra_commission_rate,
                    'deduction_idr' => 0, // Diisi setelah $commissionBase dihitung
                ];
                continue;
            }

            $vatMultiplier = 1.0 + max(0.0, (float) ($campaign->ad_vat_rate ?? 0.0));
            $baseDeduction = (int) $campaign->subsidy_idr
                + (int) round($sellingPriceIdr * (float) $campaign->promo_rate);
            $deduction = (int) round($baseDeduction * $vatMultiplier);

            $isSeparateAd = (bool) ($campaign->is_separate_ad_fee ?? false);
            $reducesCommissionBase = ! $isSeparateAd && (bool) $campaign->deduct_before_commission;

            // Di paket Premium+ ShopeeFood, total subsidi promo (makanan + ongkir) masuk batas 24% subtotal:
            // porsi ongkir dikeluarkan dari potongan Voucher Makanan agar tidak memotong komisi dua kali.
            if ($premiumCampaign && $ongkirCampaign && $campaign->id === $premiumCampaign->id) {
                $ongkirCap = min((int) $ongkirCampaign->subsidy_idr, $deduction);
                $deduction = max(0, $deduction - $ongkirCap);
                $reducesCommissionBase = true;
            }

            if ($reducesCommissionBase) {
                $preCommissionDeduction += $deduction;
            }

            if ($isSeparateAd) {
                $separateAdCutTotal += $deduction;
            }

            $campaignCutTotal += $deduction;
            $campaignBreakdown[] = [
                'campaign_id' => $campaign->id,
                'code' => $campaign->code,
                'label' => $campaign->label,
                'campaign_group' => $campaign->campaign_group ?? Campaign::GROUP_CO_FUNDING,
                'is_mandatory' => (bool) $campaign->is_mandatory,
                'is_separate_ad_fee' => $isSeparateAd,
                'extra_commission_rate' => 0.0,
                'deduction_idr' => $deduction,
            ];
        }

        $commissionBase = max(0, $sellingPriceIdr - $preCommissionDeduction);
        $platformCut = (int) round($commissionBase * $baseEffectiveCommissionRate) + $effectiveFixedFee;

        foreach ($campaignBreakdown as &$row) {
            if ($row['is_mandatory'] && $row['deduction_idr'] === 0 && (float) ($row['extra_commission_rate'] ?? 0.0) === 0.0) {
                $row['deduction_idr'] = $platformCut;
                continue;
            }

            $extraRate = (float) ($row['extra_commission_rate'] ?? 0.0);
            if ($extraRate > 0.0) {
                $extraCut = (int) round($commissionBase * ($extraRate * (1.0 + $vatRate)));
                $row['deduction_idr'] = $extraCut;
                $campaignCutTotal += $extraCut;
            }
        }
        unset($row);

        $netPayout = $sellingPriceIdr - $platformCut - $campaignCutTotal;
        $netProfit = $netPayout - $hppIdr;
        $isLossAlert = $netProfit <= 0 || $netPayout < $hppIdr;

        return [
            'recommended_price_idr' => $sellingPriceIdr,
            'platform_cut_idr' => $platformCut,
            'campaign_cut_idr' => $campaignCutTotal,
            'separate_ad_cut_idr' => $separateAdCutTotal,
            'net_payout_idr' => $netPayout,
            'net_profit_idr' => $netProfit,
            'is_loss_alert' => $isLossAlert,
            'hpp_is_zero_warning' => $hppIdr === 0,
            'campaigns' => $campaignBreakdown,
        ];
    }

    private function isPureMandatoryPlatformCampaign(Campaign $campaign): bool
    {
        return $campaign->is_mandatory
            && (int) $campaign->subsidy_idr === 0
            && (float) $campaign->promo_rate === 0.0
            && (float) ($campaign->extra_commission_rate ?? 0.0) === 0.0;
    }

    /**
     * @param  Collection<int, Campaign>  $allCampaigns
     */
    private function sumExtraCommissionRate(Collection $allCampaigns): float
    {
        return (float) $allCampaigns->sum(fn (Campaign $c) => max(0.0, (float) ($c->extra_commission_rate ?? 0.0)));
    }

    /**
     * @param  Collection<int, Campaign>  $selectedCampaigns
     * @return Collection<int, Campaign>
     */
    private function resolveActiveCampaigns(Platform $platform, Collection $selectedCampaigns): Collection
    {
        $mandatoryCampaigns = Campaign::query()
            ->where('is_active', true)
            ->where('is_mandatory', true)
            ->where(fn ($q) => $q->whereNull('platform_id')->orWhere('platform_id', $platform->id))
            ->get();

        $validSelected = $selectedCampaigns
            ->where('is_active', true)
            ->filter(fn (Campaign $c) => $c->platform_id === null || (int) $c->platform_id === (int) $platform->id);

        return $mandatoryCampaigns
            ->merge($validSelected)
            ->unique('id')
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * @param  Collection<int, Campaign>  $allCampaigns
     * @return array{0: ?Campaign, 1: ?Campaign}
     */
    private function detectShopeePremiumOngkirPair(Platform $platform, Collection $allCampaigns): array
    {
        if ($platform->code !== 'shopeefood') {
            return [null, null];
        }

        $premium = $allCampaigns->firstWhere('code', 'voucher_premium');
        $ongkir = $allCampaigns->firstWhere('code', 'shopee_ongkir');

        if (! $premium || ! $ongkir || (float) $premium->promo_rate <= 0.0 || (int) $ongkir->subsidy_idr <= 0) {
            return [null, null];
        }

        return [$premium, $ongkir];
    }

    /**
     * @param  Collection<int, Campaign>  $allCampaigns
     */
    private function solveRawPrice(
        int $targetKantongIdr,
        Platform $platform,
        Collection $allCampaigns,
        float $effectiveCommissionRate,
        int $effectiveFixedFee
    ): float {
        [$premiumCampaign, $ongkirCampaign] = $this->detectShopeePremiumOngkirPair($platform, $allCampaigns);

        $preSubsidiRp = 0;
        $preRate = 0.0;
        $postSubsidiRp = 0;
        $postRate = 0.0;

        foreach ($allCampaigns as $campaign) {
            if ($this->isPureMandatoryPlatformCampaign($campaign) || (float) ($campaign->extra_commission_rate ?? 0.0) > 0.0) {
                continue;
            }

            if ($premiumCampaign && $ongkirCampaign && $campaign->id === $ongkirCampaign->id) {
                // Dalam mode Premium+ + Ongkir, subsidi ongkir masuk cap 24% sehingga efek net-nya hanya c * V_o.
                continue;
            }

            $vatMultiplier = 1.0 + max(0.0, (float) ($campaign->ad_vat_rate ?? 0.0));
            $effectiveRp = (int) round((int) $campaign->subsidy_idr * $vatMultiplier);
            $effectivePromoRate = (float) $campaign->promo_rate * $vatMultiplier;
            $reducesBase = ! (bool) ($campaign->is_separate_ad_fee ?? false) && (bool) $campaign->deduct_before_commission;

            if ($reducesBase) {
                $preSubsidiRp += $effectiveRp;
                $preRate += $effectivePromoRate;
            } else {
                $postSubsidiRp += $effectiveRp;
                $postRate += $effectivePromoRate;
            }
        }

        $retentionFactor = ((1.0 - $effectiveCommissionRate) * (1.0 - $preRate)) - $postRate;
        if ($retentionFactor <= 0.10) {
            throw new InvalidArgumentException('Total faktor potongan melebihi batas aman (0.90). Periksa pengaturan platform.');
        }

        $ongkirInsideCap = ($premiumCampaign && $ongkirCampaign) ? (int) $ongkirCampaign->subsidy_idr : 0;
        $numerator = $targetKantongIdr
            + ((1.0 - $effectiveCommissionRate) * $preSubsidiRp)
            + ($effectiveCommissionRate * $ongkirInsideCap)
            + $effectiveFixedFee
            + $postSubsidiRp;

        $rawPrice = $numerator / $retentionFactor;

        // Jika harga terlalu kecil sehingga cap promo_rate < ongkir, hitung dengan ongkir penuh di luar cap
        if ($premiumCampaign && $ongkirCampaign && ($rawPrice * (float) $premiumCampaign->promo_rate) < $ongkirInsideCap) {
            $fallbackRetention = ((1.0 - $effectiveCommissionRate) * (1.0 - ($preRate - (float) $premiumCampaign->promo_rate))) - $postRate;
            if ($fallbackRetention > 0.10) {
                $fallbackNumerator = $targetKantongIdr
                    + ((1.0 - $effectiveCommissionRate) * ($preSubsidiRp - (int) $premiumCampaign->subsidy_idr))
                    + $effectiveFixedFee
                    + $postSubsidiRp
                    + $ongkirInsideCap;

                return $fallbackNumerator / $fallbackRetention;
            }
        }

        return $rawPrice;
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
