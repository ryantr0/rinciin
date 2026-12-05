<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_sales', function (Blueprint $table): void {
            $table->string('platform_code', 32)->default('offline')->after('order_number');
        });

        Schema::table('daily_refunds', function (Blueprint $table): void {
            $table->string('platform_code', 32)->default('offline')->after('order_number');
        });
    }

    public function down(): void
    {
        Schema::table('daily_sales', function (Blueprint $table): void {
            $table->dropColumn('platform_code');
        });

        Schema::table('daily_refunds', function (Blueprint $table): void {
            $table->dropColumn('platform_code');
        });
    }
};
