<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name_snapshot', 120);
            $table->date('sale_date');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('unit_offline_price_idr');
            $table->unsignedInteger('unit_hpp_idr');
            $table->unsignedBigInteger('total_omzet_idr');
            $table->bigInteger('total_profit_idr');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_profile_id', 'sale_date', 'deleted_at'], 'sales_bp_date_idx');
        });

        Schema::create('daily_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->date('sale_date');
            $table->string('item_note', 150);
            $table->unsignedSmallInteger('qty')->default(1);
            $table->string('customer_name', 100);
            $table->string('order_number', 60);
            $table->unsignedInteger('manual_refund_idr');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_profile_id', 'sale_date', 'deleted_at'], 'refunds_bp_date_idx');
        });

        Schema::create('cashflow_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->date('cash_date');
            $table->bigInteger('opening_balance_idr')->default(0);
            $table->boolean('is_opening_manual_override')->default(false);
            $table->timestamps();

            $table->unique(['business_profile_id', 'cash_date'], 'cashdays_bp_date_uniq');
        });

        Schema::create('cashflow_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->date('cash_date');
            $table->enum('entry_type', ['masuk', 'keluar']);
            $table->enum('expense_category', ['operational', 'cogs_purchase', 'other_income'])->default('operational');
            $table->string('description', 150);
            $table->decimal('qty', 10, 2)->default(1.00);
            $table->string('unit_name', 40);
            $table->boolean('is_custom_unit')->default(false);
            $table->unsignedBigInteger('amount_idr');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_profile_id', 'cash_date', 'deleted_at'], 'cashentries_bp_date_idx');
        });

        Schema::create('cashflow_units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();
            $table->boolean('is_core')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashflow_units');
        Schema::dropIfExists('cashflow_entries');
        Schema::dropIfExists('cashflow_days');
        Schema::dropIfExists('daily_refunds');
        Schema::dropIfExists('daily_sales');
    }
};
