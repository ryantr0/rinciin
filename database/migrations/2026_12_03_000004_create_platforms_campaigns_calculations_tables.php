<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 60);
            $table->decimal('commission_rate', 6, 4);
            $table->unsignedInteger('fixed_fee_idr')->default(0);
            $table->decimal('vat_on_commission_rate', 6, 4)->default(0.0000);
            $table->unsignedSmallInteger('rounding_step_idr')->default(500);
            $table->date('last_audited_at')->nullable();
            $table->string('audit_note', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->nullable()->constrained('platforms')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('label', 100);
            $table->string('description', 160)->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->unsignedInteger('subsidy_idr')->default(0);
            $table->decimal('promo_rate', 6, 4)->default(0.0000);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('price_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('platform_id')->constrained('platforms');
            $table->string('product_name_snapshot', 120);
            $table->unsignedInteger('offline_price_snapshot_idr');
            $table->unsignedInteger('hpp_snapshot_idr');
            $table->unsignedInteger('recommended_price_idr');
            $table->unsignedInteger('platform_cut_idr');
            $table->unsignedInteger('campaign_cut_idr');
            $table->integer('net_payout_idr');
            $table->integer('net_profit_idr');
            $table->boolean('is_loss_alert')->default(false);
            $table->boolean('is_demo_unlock')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['business_profile_id', 'created_at'], 'calc_bp_created_idx');
        });

        Schema::create('calculation_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculation_id')->constrained('price_calculations')->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained('campaigns');
            $table->string('label_snapshot', 100);
            $table->unsignedInteger('deduction_idr');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculation_campaigns');
        Schema::dropIfExists('price_calculations');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('platforms');
    }
};
