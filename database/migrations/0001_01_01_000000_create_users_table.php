<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('whatsapp_number', 20)->unique();
            $table->string('full_name_optional', 120)->nullable();
            $table->string('email_optional', 150)->nullable()->unique();
            $table->dateTime('whatsapp_verified_at')->nullable();
            $table->unsignedTinyInteger('free_calc_used')->default(0);
            $table->enum('plan_status', ['free', 'pro', 'expired'])->default('free');
            $table->dateTime('pro_expires_at')->nullable();
            $table->dateTime('deletion_requested_at')->nullable();
            $table->dateTime('anonymized_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['plan_status', 'pro_expires_at'], 'users_plan_expires_idx');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
