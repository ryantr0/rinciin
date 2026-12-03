<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->string('gateway_transaction_id', 120)->nullable()->unique()->after('gateway_reference');
            $table->json('payment_detail_json')->nullable()->after('qris_payload');
            $table->dateTime('expires_grace_until')->nullable()->after('qris_expires_at');
            $table->dateTime('last_checked_at')->nullable()->after('expires_grace_until');

            $table->index(['status', 'last_checked_at', 'expires_grace_until'], 'subs_reconcile_idx');
        });

        Schema::table('payment_webhook_logs', function (Blueprint $table): void {
            $table->string('status', 20)->default('received')->after('signature_valid');
            $table->string('transaction_id', 120)->nullable()->index()->after('status');
            $table->unsignedInteger('attempt_count')->default(0)->after('transaction_id');
            $table->string('last_error', 500)->nullable()->after('attempt_count');
            $table->dateTime('locked_until')->nullable()->after('last_error');
            $table->dateTime('completed_at')->nullable()->after('processed_at');
        });
    }

    public function down(): void
    {
        Schema::table('payment_webhook_logs', function (Blueprint $table): void {
            $table->dropColumn([
                'status',
                'transaction_id',
                'attempt_count',
                'last_error',
                'locked_until',
                'completed_at',
            ]);
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropIndex('subs_reconcile_idx');
            $table->dropUnique(['gateway_transaction_id']);
            $table->dropColumn([
                'gateway_transaction_id',
                'payment_detail_json',
                'expires_grace_until',
                'last_checked_at',
            ]);
        });
    }
};
