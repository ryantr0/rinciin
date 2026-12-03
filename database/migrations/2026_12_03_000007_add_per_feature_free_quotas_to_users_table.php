<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('free_hpp_used')->default(0)->after('free_calc_used');
            $table->unsignedTinyInteger('free_sales_used')->default(0)->after('free_hpp_used');
            $table->unsignedTinyInteger('free_cashflow_used')->default(0)->after('free_sales_used');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['free_hpp_used', 'free_sales_used', 'free_cashflow_used']);
        });
    }
};
