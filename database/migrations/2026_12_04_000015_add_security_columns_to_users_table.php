<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('security_mode', 20)->default('none')->after('theme_color');
            $table->string('pin_hash')->nullable()->after('security_mode');
            $table->string('password_hash')->nullable()->after('pin_hash');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['security_mode', 'pin_hash', 'password_hash']);
        });
    }
};
