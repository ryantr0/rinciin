<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('invoice_code', 30)->unique();
            $table->string('plan_code', 40)->default('pro_monthly');
            $table->unsignedInteger('amount_idr');
            $table->unsignedSmallInteger('duration_days')->default(30);
            $table->string('payment_method', 30)->default('qris');
            $table->string('gateway_provider', 40)->default('manual_static');
            $table->string('gateway_reference', 120)->nullable()->unique();
            $table->text('qris_payload')->nullable();
            $table->dateTime('qris_expires_at')->nullable();
            $table->enum('status', ['pending', 'paid', 'expired', 'failed'])->default('pending');
            $table->dateTime('user_claimed_paid_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('verification_note', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'user_claimed_paid_at', 'created_at'], 'subs_status_claimed_idx');
        });

        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('provider', 40);
            $table->string('external_event_id', 120)->unique();
            $table->boolean('signature_valid')->default(false);
            $table->json('payload_json');
            $table->dateTime('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('docs_articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->enum('section', ['mulai', 'menu', 'akun', 'hukum']);
            $table->string('title', 160);
            $table->string('summary', 255);
            $table->longText('body_markdown');
            $table->string('version', 20)->default('1.0');
            $table->date('effective_date')->nullable();
            $table->unsignedTinyInteger('read_minutes')->default(4);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('data_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('whatsapp_number', 20);
            $table->string('requester_name', 120)->nullable();
            $table->string('reason', 500);
            $table->enum('status', ['pending', 'completed', 'rejected'])->default('pending');
            $table->foreignId('processed_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('admin_note', 255)->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_deletion_requests');
        Schema::dropIfExists('docs_articles');
        Schema::dropIfExists('payment_webhook_logs');
        Schema::dropIfExists('subscriptions');
    }
};
