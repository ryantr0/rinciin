<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table): void {
            $table->string('category_optional', 80)->nullable()->after('business_name_optional');
            $table->string('phone_optional', 30)->nullable()->after('category_optional');
            $table->string('city_optional', 80)->nullable()->after('phone_optional');
            $table->string('address_optional', 255)->nullable()->after('city_optional');
            $table->string('notes_optional', 500)->nullable()->after('address_optional');
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'category_optional',
                'phone_optional',
                'city_optional',
                'address_optional',
                'notes_optional',
            ]);
        });
    }
};
