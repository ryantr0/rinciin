<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_otps', function (Blueprint $table) {
            $table->id();
            $table->string('whatsapp_number', 20);
            $table->string('code_hash');
            $table->enum('status', ['pending', 'sent', 'verified', 'failed', 'expired'])->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('last_sent_at')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->string('gateway_provider', 40)->default('vexahost');
            $table->string('gateway_message_id', 100)->nullable();
            $table->unsignedInteger('delivery_latency_ms')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['whatsapp_number', 'created_at'], 'wa_otp_phone_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_otps');
    }
};
