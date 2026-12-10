<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('daily_sales') && ! Schema::hasColumn('daily_sales', 'sale_time')) {
            Schema::table('daily_sales', function (Blueprint $table) {
                $table->string('sale_time', 5)->nullable()->after('sale_date');
            });
        }

        if (Schema::hasTable('daily_refunds') && ! Schema::hasColumn('daily_refunds', 'sale_time')) {
            Schema::table('daily_refunds', function (Blueprint $table) {
                $table->string('sale_time', 5)->nullable()->after('sale_date');
            });
        }

        if (Schema::hasTable('cashflow_entries')) {
            Schema::table('cashflow_entries', function (Blueprint $table) {
                if (! Schema::hasColumn('cashflow_entries', 'transacted_time')) {
                    $table->string('transacted_time', 5)->nullable()->after('cash_date');
                }

                if (! Schema::hasColumn('cashflow_entries', 'notes')) {
                    $table->string('notes', 500)->nullable()->after('description');
                }

                $table->decimal('qty', 10, 2)->nullable()->default(null)->change();
                $table->string('unit_name', 40)->nullable()->default(null)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cashflow_entries')) {
            Schema::table('cashflow_entries', function (Blueprint $table) {
                $table->decimal('qty', 10, 2)->nullable(false)->default(1.00)->change();
                $table->string('unit_name', 40)->nullable(false)->default('pcs')->change();

                if (Schema::hasColumn('cashflow_entries', 'notes')) {
                    $table->dropColumn('notes');
                }

                if (Schema::hasColumn('cashflow_entries', 'transacted_time')) {
                    $table->dropColumn('transacted_time');
                }
            });
        }

        if (Schema::hasTable('daily_refunds') && Schema::hasColumn('daily_refunds', 'sale_time')) {
            Schema::table('daily_refunds', function (Blueprint $table) {
                $table->dropColumn('sale_time');
            });
        }

        if (Schema::hasTable('daily_sales') && Schema::hasColumn('daily_sales', 'sale_time')) {
            Schema::table('daily_sales', function (Blueprint $table) {
                $table->dropColumn('sale_time');
            });
        }
    }
};
