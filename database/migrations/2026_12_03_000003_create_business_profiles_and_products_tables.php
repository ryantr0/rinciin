<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('business_name_optional', 120)->default('Usaha Saya');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'deleted_at'], 'bp_user_deleted_idx');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->string('name', 120);
            $table->enum('category', ['Makanan', 'Minuman', 'Camilan'])->default('Makanan');
            $table->unsignedInteger('offline_price_idr');
            $table->unsignedInteger('cached_hpp_idr')->default(0);
            $table->boolean('is_boncos')->default(false);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_profile_id', 'deleted_at', 'is_boncos'], 'products_bp_boncos_idx');
        });

        Schema::create('product_hpp_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('group_type', ['bahan_baku', 'kemasan']);
            $table->string('item_name', 120);
            $table->unsignedInteger('cost_idr');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'group_type'], 'hpp_prod_group_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_hpp_items');
        Schema::dropIfExists('products');
        Schema::dropIfExists('business_profiles');
    }
};
