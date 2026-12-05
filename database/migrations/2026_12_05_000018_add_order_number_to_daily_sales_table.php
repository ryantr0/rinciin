<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_sales', function (Blueprint $table): void {
            $table->string('order_number', 60)->nullable()->after('product_name_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('daily_sales', function (Blueprint $table): void {
            $table->dropColumn('order_number');
        });
    }
};
