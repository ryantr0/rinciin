<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('plan_tier', 20)->nullable()->after('plan_status')->index();
            $table->string('trial_unlock_tier', 20)->nullable()->after('plan_tier');
            $table->timestamp('trial_unlock_ends_at')->nullable()->after('trial_unlock_tier');
            $table->timestamp('upgrade_offer_starts_at')->nullable()->after('trial_unlock_ends_at');
            $table->timestamp('upgrade_offer_ends_at')->nullable()->after('upgrade_offer_starts_at');
            $table->timestamp('upgrade_offer_consumed_at')->nullable()->after('upgrade_offer_ends_at');
            $table->boolean('has_used_full_trial')->default(false)->after('upgrade_offer_consumed_at');
            $table->boolean('has_completed_first_cycle')->default(false)->after('has_used_full_trial');
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->string('plan_tier', 20)->default('pro')->after('plan_code')->index();
            $table->string('billing_cycle', 10)->default('1m')->after('plan_tier');
            $table->boolean('is_upgrade_offer')->default(false)->after('billing_cycle');
            $table->string('credited_from_plan_tier', 20)->nullable()->after('is_upgrade_offer');
            $table->unsignedInteger('credited_amount_idr')->default(0)->after('credited_from_plan_tier');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropIndex(['plan_tier']);
            $table->dropColumn([
                'plan_tier',
                'billing_cycle',
                'is_upgrade_offer',
                'credited_from_plan_tier',
                'credited_amount_idr',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['plan_tier']);
            $table->dropColumn([
                'plan_tier',
                'trial_unlock_tier',
                'trial_unlock_ends_at',
                'upgrade_offer_starts_at',
                'upgrade_offer_ends_at',
                'upgrade_offer_consumed_at',
                'has_used_full_trial',
                'has_completed_first_cycle',
            ]);
        });
    }
};
