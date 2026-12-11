<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculation_campaigns', function (Blueprint $table): void {
            $table->unsignedBigInteger('campaign_id')->nullable()->change();
            $table->boolean('is_custom')->default(false)->after('deduction_idr');
            $table->unsignedTinyInteger('custom_rate_percent')->nullable()->after('is_custom');
        });

        Schema::create('custom_campaign_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->foreignId('platform_id')->constrained('platforms')->cascadeOnDelete();
            $table->foreignId('price_calculation_id')->nullable()->constrained('price_calculations')->nullOnDelete();
            $table->string('promo_name', 120);
            $table->string('promo_name_normalized', 120)->index();
            $table->unsignedTinyInteger('promo_percent');
            $table->unsignedInteger('offline_price_idr')->default(0);
            $table->unsignedInteger('recommended_price_idr')->default(0);
            $table->unsignedInteger('computed_deduction_idr')->default(0);
            $table->string('review_status', 20)->default('new')->index();
            $table->foreignId('promoted_campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->timestamps();

            $table->index(['platform_id', 'promo_name_normalized'], 'ccs_platform_norm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_campaign_submissions');

        Schema::table('calculation_campaigns', function (Blueprint $table): void {
            $table->dropColumn(['is_custom', 'custom_rate_percent']);
        });
    }
};
