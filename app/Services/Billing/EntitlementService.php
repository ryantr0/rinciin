<?php

namespace App\Services\Billing;

use App\Models\AppSetting;
use App\Models\User;

class EntitlementService
{
    public const FEATURE_CALCULATOR = 'calculator';
    public const FEATURE_HPP = 'hpp';
    public const FEATURE_SALES = 'sales';
    public const FEATURE_CASHFLOW = 'cashflow';

    public function freeQuotaLimit(): int
    {
        return max(1, (int) AppSetting::getValue('free_calc_quota', 2));
    }

    public function subscriptionPriceIdr(): int
    {
        return max(1000, (int) AppSetting::getValue('subscription_price_idr', 12000));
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
            return true;
        }

        return $this->usedCount($user, $feature) < $this->freeQuotaLimit();
    }

    public function remainingFeatureQuota(User $user, string $feature): int
    {
        if ($user->isProActive()) {
            return 999;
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
