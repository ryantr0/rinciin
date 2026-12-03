<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->string('name', 60);
            $table->timestamps();

            $table->unique(['business_profile_id', 'name'], 'mc_bp_name_uniq');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE products MODIFY category VARCHAR(60) NOT NULL DEFAULT 'Makanan'");
        } else {
            Schema::table('products', function (Blueprint $table) {
                $table->string('category', 60)->default('Makanan')->change();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('is_boncos');
            $table->index(['business_profile_id', 'deleted_at', 'is_active'], 'products_bp_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_bp_active_idx');
            $table->dropColumn('is_active');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE products MODIFY category ENUM('Makanan', 'Minuman', 'Camilan') NOT NULL DEFAULT 'Makanan'");
        }

        Schema::dropIfExists('menu_categories');
    }
};
