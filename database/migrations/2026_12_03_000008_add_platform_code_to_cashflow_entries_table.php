<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashflow_entries', function (Blueprint $table) {
            $table->string('platform_code', 30)->default('offline')->after('expense_category');
        });
    }

    public function down(): void
    {
        Schema::table('cashflow_entries', function (Blueprint $table) {
            $table->dropColumn('platform_code');
        });
    }
};
