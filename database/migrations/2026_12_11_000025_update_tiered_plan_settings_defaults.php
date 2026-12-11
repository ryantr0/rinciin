<?php

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_settings')) {
            return;
        }

        $currentPrice = AppSetting::query()->find('subscription_price_idr');
        if ($currentPrice === null || in_array((int) ($currentPrice->value['data'] ?? 0), [12000, 25000], true)) {
            AppSetting::setValue('subscription_price_idr', 24999);
        }

        $currentProPlus = AppSetting::query()->find('pro_plus_price_idr');
        if ($currentProPlus === null || in_array((int) ($currentProPlus->value['data'] ?? 0), [35000, 34999], true)) {
            AppSetting::setValue('pro_plus_price_idr', 39999);
        }

        $currentProMax = AppSetting::query()->find('pro_max_price_idr');
        if ($currentProMax === null || (int) ($currentProMax->value['data'] ?? 0) === 50000) {
            AppSetting::setValue('pro_max_price_idr', 49999);
        }

        $currentQuota = AppSetting::query()->find('free_calc_quota');
        if ($currentQuota === null || (int) ($currentQuota->value['data'] ?? 0) === 2) {
            AppSetting::setValue('free_calc_quota', 3);
        }
    }

    public function down(): void
    {
        // Biarkan nilai konfigurasi admin tetap utuh saat rollback
    }
};
