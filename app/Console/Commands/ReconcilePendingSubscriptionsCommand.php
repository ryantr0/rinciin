<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Services\Billing\Mayar\MayarApiException;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Console\Command;

class ReconcilePendingSubscriptionsCommand extends Command
{
    protected $signature = 'rinciin:subscriptions:reconcile';

    protected $description = 'Rekonsiliasi tagihan Mayar pending (termasuk masa tenggang VA) bila webhook terlambat';

    public function handle(SubscriptionBillingService $billing): int
    {
        $staleBefore = now()->subMinute();

        $pending = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', 'mayar')
            ->whereNotNull('gateway_transaction_id')
            ->where(function ($q): void {
                $q->whereNull('expires_grace_until')
                    ->orWhere('expires_grace_until', '>', now())
                    ->orWhere('qris_expires_at', '>', now());
            })
            ->where(function ($q) use ($staleBefore): void {
                $q->whereNull('last_checked_at')
                    ->orWhere('last_checked_at', '<', $staleBefore);
            })
            ->orderBy('last_checked_at')
            ->limit(10)
            ->get();

        $settled = 0;

        foreach ($pending as $subscription) {
            try {
                $result = $billing->reconcileSubscription($subscription, 60, null, true);
                if ($result['paid']) {
                    $settled++;
                }
            } catch (MayarApiException $e) {
                if ($e->isRateLimited()) {
                    $this->warn("Rate limit Mayar (429), berhenti sementara (Retry-After: {$e->retryAfterSeconds}s).");
                    break;
                }
            }
        }

        $this->info("Rekonsiliasi selesai: {$pending->count()} dicek, {$settled} lunas.");

        return self::SUCCESS;
    }
}
