<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionStatus;
use App\Models\AppSetting;
use App\Models\User;

class EntitlementService
{
    public const FEATURE_CALCULATOR = 'calculator';
    public const FEATURE_HPP = 'hpp';
    public const FEATURE_SALES = 'sales';
    public const FEATURE_CASHFLOW = 'cashflow';

    public const CYCLE_1M = '1m';
    public const CYCLE_3M = '3m';
    public const CYCLE_6M = '6m';
    public const CYCLE_1Y = '1y';

    public const VALID_CYCLES = [
        self::CYCLE_1M,
        self::CYCLE_3M,
        self::CYCLE_6M,
        self::CYCLE_1Y,
    ];

    public const TRIAL_UNLOCK_DAYS = 7;

    public const UPGRADE_OFFER_WINDOW_DAYS = 7;

    public function freeQuotaLimit(): int
    {
        return max(1, (int) AppSetting::getValue('free_calc_quota', 3));
    }

    public function subscriptionPriceIdr(): int
    {
        return $this->planMonthlyPriceIdr(User::PLAN_TIER_PRO);
    }

    public function planMonthlyPriceIdr(string $planTier): int
    {
        return match ($planTier) {
            User::PLAN_TIER_PRO_PLUS => max(1000, (int) AppSetting::getValue('pro_plus_price_idr', 39999)),
            User::PLAN_TIER_PRO_MAX => max(1000, (int) AppSetting::getValue('pro_max_price_idr', 49999)),
            default => max(1000, (int) AppSetting::getValue('subscription_price_idr', 24999)),
        };
    }

    public function cycleMonths(string $cycle): int
    {
        return match ($cycle) {
            self::CYCLE_3M => 3,
            self::CYCLE_6M => 6,
            self::CYCLE_1Y => 12,
            default => 1,
        };
    }

    public function cycleDurationDays(string $cycle): int
    {
        return match ($cycle) {
            self::CYCLE_3M => 90,
            self::CYCLE_6M => 180,
            self::CYCLE_1Y => 365,
            default => 30,
        };
    }

    public function cycleLabel(string $cycle): string
    {
        return match ($cycle) {
            self::CYCLE_3M => '3 Bulan',
            self::CYCLE_6M => '6 Bulan',
            self::CYCLE_1Y => '1 Tahun',
            default => '1 Bulan',
        };
    }

    public function priceForPlanAndCycle(string $planTier, string $cycle = self::CYCLE_1M): int
    {
        $monthly = $this->planMonthlyPriceIdr($planTier);

        return match ($cycle) {
            self::CYCLE_3M => match ($monthly) {
                24999 => 64999,
                39999 => 99999,
                49999 => 129999,
                default => max(1000, (int) (round(($monthly * 3 * 0.85) / 1000) * 1000) - 1),
            },
            self::CYCLE_6M => match ($monthly) {
                24999 => 119999,
                39999 => 189999,
                49999 => 239999,
                default => max(1000, (int) (round(($monthly * 6 * 0.79) / 1000) * 1000) - 1),
            },
            self::CYCLE_1Y => match ($monthly) {
                24999 => 199999,
                39999 => 319999,
                49999 => 399999,
                default => max(1000, (int) (round(($monthly * 12 * 0.667) / 1000) * 1000) - 1),
            },
            default => $monthly,
        };
    }

    /**
     * Harga pembelian pertama (1 Bulan): hanya Pro Max yang mendapat diskon 20% pembelian awal.
     *
     * @return array{price_idr: int, normal_price_idr: int, discount_idr: int, has_discount: bool, badge: ?string}
     */
    public function firstPurchasePricing(string $planTier): array
    {
        $normal = $this->planMonthlyPriceIdr($planTier);

        if ($planTier === User::PLAN_TIER_PRO_MAX) {
            $discounted = max(1000, (int) (round(($normal * 0.80) / 1000) * 1000) - 1);

            return [
                'price_idr' => $discounted,
                'normal_price_idr' => $normal,
                'discount_idr' => max(0, $normal - $discounted),
                'has_discount' => $discounted < $normal,
                'badge' => 'Diskon 20% Pembelian Awal',
            ];
        }

        return [
            'price_idr' => $normal,
            'normal_price_idr' => $normal,
            'discount_idr' => 0,
            'has_discount' => false,
            'badge' => null,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function cycleCatalog(): array
    {
        return [
            self::CYCLE_1M => ['code' => self::CYCLE_1M, 'label' => '1 Bulan', 'months' => 1, 'days' => 30, 'badge' => null],
            self::CYCLE_3M => ['code' => self::CYCLE_3M, 'label' => '3 Bulan', 'months' => 3, 'days' => 90, 'badge' => 'Lebih Hemat'],
            self::CYCLE_6M => ['code' => self::CYCLE_6M, 'label' => '6 Bulan', 'months' => 6, 'days' => 180, 'badge' => 'Hemat 1 Bln+'],
            self::CYCLE_1Y => ['code' => self::CYCLE_1Y, 'label' => '1 Tahun', 'months' => 12, 'days' => 365, 'badge' => 'Paling Hemat'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function planCatalog(): array
    {
        $buildPrices = fn (string $tier): array => [
            self::CYCLE_1M => $this->priceForPlanAndCycle($tier, self::CYCLE_1M),
            self::CYCLE_3M => $this->priceForPlanAndCycle($tier, self::CYCLE_3M),
            self::CYCLE_6M => $this->priceForPlanAndCycle($tier, self::CYCLE_6M),
            self::CYCLE_1Y => $this->priceForPlanAndCycle($tier, self::CYCLE_1Y),
        ];

        $buildCycleMeta = function (string $tier): array {
            $monthly = $this->planMonthlyPriceIdr($tier);
            $meta = [];

            foreach (self::VALID_CYCLES as $cycle) {
                $months = $this->cycleMonths($cycle);
                $price = $this->priceForPlanAndCycle($tier, $cycle);
                $normalTotal = $monthly * $months;
                $savings = max(0, $normalTotal - $price);
                $effectiveMonthly = (int) floor($price / max(1, $months));

                $meta[$cycle] = [
                    'price_idr' => $price,
                    'normal_total_idr' => $normalTotal,
                    'savings_idr' => $savings,
                    'effective_monthly_idr' => $effectiveMonthly,
                ];
            }

            return $meta;
        };

        $proFirst = $this->firstPurchasePricing(User::PLAN_TIER_PRO);
        $proPlusFirst = $this->firstPurchasePricing(User::PLAN_TIER_PRO_PLUS);
        $proMaxFirst = $this->firstPurchasePricing(User::PLAN_TIER_PRO_MAX);

        return [
            User::PLAN_TIER_PRO => [
                'code' => User::PLAN_TIER_PRO,
                'name' => 'Pro',
                'tagline' => 'Cocok untuk mulai 1 usaha',
                'max_stores' => 1,
                'max_stores_label' => '1 Toko',
                'monthly_price_idr' => $this->planMonthlyPriceIdr(User::PLAN_TIER_PRO),
                'first_purchase' => $proFirst,
                'prices' => $buildPrices(User::PLAN_TIER_PRO),
                'cycle_meta' => $buildCycleMeta(User::PLAN_TIER_PRO),
                'features' => [
                    'Hitung Cepat 4 Platform unlimited',
                    'Tambah Menu & Modal HPP sederhana',
                    'Penjualan & Pendapatan Harian',
                    'Maksimal 1 Toko aktif',
                ],
                'bonus_trial' => 'Bonus 7 Hari Full Akses (HPP, Arus Kas & Unlimited Toko)',
            ],
            User::PLAN_TIER_PRO_PLUS => [
                'code' => User::PLAN_TIER_PRO_PLUS,
                'name' => 'Pro+',
                'tagline' => 'Lengkap dengan HPP & Arus Kas',
                'max_stores' => 2,
                'max_stores_label' => 'Maks. 2 Toko',
                'monthly_price_idr' => $this->planMonthlyPriceIdr(User::PLAN_TIER_PRO_PLUS),
                'first_purchase' => $proPlusFirst,
                'prices' => $buildPrices(User::PLAN_TIER_PRO_PLUS),
                'cycle_meta' => $buildCycleMeta(User::PLAN_TIER_PRO_PLUS),
                'features' => [
                    'Semua fitur paket Pro',
                    'Rincian HPP bahan & kemasan lengkap',
                    'Arus Kas harian & Rekap PDF/CSV',
                    'Maksimal 2 Toko aktif',
                ],
                'bonus_trial' => 'Bonus 7 Hari Trial Unlimited Toko',
            ],
            User::PLAN_TIER_PRO_MAX => [
                'code' => User::PLAN_TIER_PRO_MAX,
                'name' => 'Pro Max',
                'tagline' => 'Bebas tambah cabang tak terbatas',
                'max_stores' => null,
                'max_stores_label' => 'Unlimited Toko',
                'monthly_price_idr' => $this->planMonthlyPriceIdr(User::PLAN_TIER_PRO_MAX),
                'first_purchase' => $proMaxFirst,
                'prices' => $buildPrices(User::PLAN_TIER_PRO_MAX),
                'cycle_meta' => $buildCycleMeta(User::PLAN_TIER_PRO_MAX),
                'features' => [
                    'Semua fitur paket Pro & Pro+',
                    'Rincian HPP & Arus Kas lintas cabang',
                    'Unlimited Toko / Cabang usaha',
                    'Prioritas dukungan WhatsApp',
                ],
                'bonus_trial' => null,
            ],
        ];
    }

    public function planRank(string $tier): int
    {
        return match ($tier) {
            User::PLAN_TIER_PRO => 1,
            User::PLAN_TIER_PRO_PLUS => 2,
            User::PLAN_TIER_PRO_MAX => 3,
            default => 0,
        };
    }

    public function isFirstTimePurchase(User $user): bool
    {
        if ($user->isProActive()) {
            return false;
        }

        if ($user->has_completed_first_cycle || $user->has_used_full_trial) {
            return false;
        }

        return ! $user->subscriptions()
            ->where('status', SubscriptionStatus::Paid)
            ->exists();
    }

    public function isMandatoryFirstProPurchase(User $user): bool
    {
        return $this->isFirstTimePurchase($user);
    }

    public function canChooseMultiMonthCycles(User $user): bool
    {
        if ($user->has_completed_first_cycle) {
            return true;
        }

        $hasPaidBefore = $user->subscriptions()
            ->where('status', SubscriptionStatus::Paid)
            ->exists();

        if (! $hasPaidBefore) {
            return false;
        }

        // Setelah masa aktif bulan pertama selesai / mendekati akhir (<= 7 hari) atau sudah naik tier
        if (! $user->isProActive()) {
            return true;
        }

        if (in_array($user->resolvedPlanTier(), [User::PLAN_TIER_PRO_PLUS, User::PLAN_TIER_PRO_MAX], true)) {
            return true;
        }

        return $user->pro_expires_at !== null && $user->pro_expires_at->lte(now()->addDays(7));
    }

    /**
     * Daftar tawaran upgrade diskon selisih bagi pelanggan aktif yang belum di Pro Max.
     *
     * @return array<string, array<string, mixed>>
     */
    public function availableUpgradeOffers(User $user): array
    {
        if (! $user->isProActive()) {
            return [];
        }

        $currentTier = $user->resolvedPlanTier();
        if ($currentTier === User::PLAN_TIER_PRO_MAX) {
            return [];
        }

        $currentMonthly = $this->planMonthlyPriceIdr($currentTier);
        $isDay8Offer = $user->isUpgradeOfferWindowActive();
        $isTrial = $user->isTrialUnlockActive();
        $catalog = $this->planCatalog();
        $offers = [];

        foreach ([User::PLAN_TIER_PRO_PLUS, User::PLAN_TIER_PRO_MAX] as $targetTier) {
            if ($this->planRank($targetTier) <= $this->planRank($currentTier)) {
                continue;
            }

            $targetMonthly = $this->planMonthlyPriceIdr($targetTier);
            // Selisih murni 100% (akhiran .999):
            // Pro (24.999) -> Pro+ (39.999) = Rp 14.999 (hemat Rp 25.000)
            // Pro (24.999) -> Pro Max (49.999) = Rp 24.999 (hemat Rp 25.000)
            // Pro+ (39.999) -> Pro Max (49.999) = Rp 9.999 (hemat Rp 40.000)
            $rawDiff = max(1000, $targetMonthly - $currentMonthly);
            $payable = ($rawDiff >= 2000 && $rawDiff % 1000 === 0) ? ($rawDiff - 1) : $rawDiff;
            $credited = max(0, $targetMonthly - $payable);

            $offers[$targetTier] = [
                'from_tier' => $currentTier,
                'from_label' => $user->planTierLabel($currentTier),
                'target_tier' => $targetTier,
                'target_label' => $catalog[$targetTier]['name'],
                'normal_price_idr' => $targetMonthly,
                'credited_amount_idr' => $credited,
                'payable_idr' => $payable,
                'is_day8_offer_window' => $isDay8Offer,
                'is_trial_active' => $isTrial,
                'bonus_days_note' => $isDay8Offer
                    ? 'Masa aktif otomatis ditambah 1 minggu (penuh 30 hari dari tanggal upgrade)'
                    : ($isTrial
                        ? 'Masa aktif penuh 30 hari terhitung dari hari upgrade'
                        : 'Langsung buka semua fitur paket '.$catalog[$targetTier]['name']),
                'features' => $catalog[$targetTier]['features'],
            ];
        }

        return $offers;
    }

    public function maxStoresForUser(User $user): ?int
    {
        return match ($user->effectivePlanTier()) {
            User::PLAN_TIER_PRO_MAX => null,
            User::PLAN_TIER_PRO_PLUS => 2,
            default => 1,
        };
    }

    /**
     * ID toko yang terkunci (soft-lock) karena jumlah toko melebihi batas paket aktif saat ini.
     * Data tidak dihapus; toko utama tetap aktif penuh dan cabang tambahan terbuka lagi saat upgrade.
     *
     * @return array<int, int>
     */
    public function lockedStoreIds(User $user): array
    {
        $max = $this->maxStoresForUser($user);
        if ($max === null) {
            return [];
        }

        return $user->orderedBusinessProfiles()
            ->slice($max)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function isStoreLocked(User $user, int $businessProfileId): bool
    {
        return in_array($businessProfileId, $this->lockedStoreIds($user), true);
    }

    public function canCreateStore(User $user): bool
    {
        $max = $this->maxStoresForUser($user);
        if ($max === null) {
            return true;
        }

        return $user->businessProfiles()->count() < $max;
    }

    public function columnForFeature(string $feature): string
    {
        return match ($feature) {
            self::FEATURE_HPP => 'free_hpp_used',
            self::FEATURE_SALES => 'free_sales_used',
            self::FEATURE_CASHFLOW => 'free_cashflow_used',
            default => 'free_calc_used',
        };
    }

    public function featureLabel(string $feature): string
    {
        return match ($feature) {
            self::FEATURE_HPP => 'Rincian HPP',
            self::FEATURE_SALES => 'Penjualan & Refund',
            self::FEATURE_CASHFLOW => 'Arus Kas',
            default => 'Hitung Cepat',
        };
    }

    public function usedCount(User $user, string $feature): int
    {
        $col = $this->columnForFeature($feature);

        return (int) ($user->{$col} ?? 0);
    }

    public function canUseFeature(User $user, string $feature): bool
    {
        if ($user->isProActive()) {
            if (in_array($feature, [self::FEATURE_HPP, self::FEATURE_CASHFLOW], true)) {
                return in_array($user->effectivePlanTier(), [
                    User::PLAN_TIER_PRO_PLUS,
                    User::PLAN_TIER_PRO_MAX,
                ], true);
            }

            return true;
        }

        return $this->usedCount($user, $feature) < $this->freeQuotaLimit();
    }

    public function isFeatureLockedByPlan(User $user, string $feature): bool
    {
        return $user->isProActive() && ! $this->canUseFeature($user, $feature);
    }

    public function canAccessHppDetail(User $user): bool
    {
        return $this->canUseFeature($user, self::FEATURE_HPP);
    }

    public function canAccessCashflow(User $user): bool
    {
        return $this->canUseFeature($user, self::FEATURE_CASHFLOW);
    }

    public function remainingFeatureQuota(User $user, string $feature): int
    {
        if ($user->isProActive()) {
            return $this->canUseFeature($user, $feature) ? 999 : 0;
        }

        return max(0, $this->freeQuotaLimit() - $this->usedCount($user, $feature));
    }

    public function consumeFeature(User $user, string $feature): void
    {
        if (! $user->isProActive()) {
            $user->increment($this->columnForFeature($feature));
        }
    }

    public function canCalculateQuickPrice(User $user): bool
    {
        return $this->canUseFeature($user, self::FEATURE_CALCULATOR);
    }

    public function remainingFreeQuota(User $user): int
    {
        return $this->remainingFeatureQuota($user, self::FEATURE_CALCULATOR);
    }

    public function consumeFreeCalculation(User $user): void
    {
        $this->consumeFeature($user, self::FEATURE_CALCULATOR);
    }

    public function resetAllFreeQuotas(User $user): void
    {
        $user->update([
            'free_calc_used' => 0,
            'free_hpp_used' => 0,
            'free_sales_used' => 0,
            'free_cashflow_used' => 0,
        ]);
    }
}
