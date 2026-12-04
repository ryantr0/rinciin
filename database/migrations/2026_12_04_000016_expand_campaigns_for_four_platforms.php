<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('campaign_group', 32)->default('co_funding')->after('deduct_before_commission');
            $table->string('exclusive_group', 48)->nullable()->after('campaign_group');
            $table->decimal('extra_commission_rate', 6, 4)->default(0.0000)->after('exclusive_group');
            $table->decimal('ad_vat_rate', 6, 4)->default(0.0000)->after('extra_commission_rate');
            $table->boolean('is_separate_ad_fee')->default(false)->after('ad_vat_rate');
        });

        // Hapus atau nonaktifkan Standard+ (voucher_standar) serta item global lama yang belum terikat platform_id
        $legacyCodes = ['voucher_standar', 'platform_mandatory', 'flash_sale'];
        foreach ($legacyCodes as $code) {
            $ids = DB::table('campaigns')->where('code', $code)->pluck('id');
            foreach ($ids as $id) {
                $isReferenced = DB::table('calculation_campaigns')->where('campaign_id', $id)->exists();
                if ($isReferenced) {
                    DB::table('campaigns')->where('id', $id)->update(['is_active' => false]);
                } else {
                    DB::table('campaigns')->where('id', $id)->delete();
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn([
                'campaign_group',
                'exclusive_group',
                'extra_commission_rate',
                'ad_vat_rate',
                'is_separate_ad_fee',
            ]);
        });
    }
};
