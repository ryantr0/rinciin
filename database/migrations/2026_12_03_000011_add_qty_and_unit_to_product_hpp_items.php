<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_hpp_items', function (Blueprint $table) {
            $table->decimal('qty_amount', 10, 2)->nullable()->after('item_name');
            $table->string('unit_name', 40)->nullable()->after('qty_amount');
        });
    }

    public function down(): void
    {
        Schema::table('product_hpp_items', function (Blueprint $table) {
            $table->dropColumn(['qty_amount', 'unit_name']);
        });
    }
};
