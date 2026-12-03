<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Console\Command;

class ExpirePendingQrisCommand extends Command
{
    protected $signature = 'rinciin:qris:expire-pending';

    protected $description = 'Tandai tagihan pending yang melewati masa berlaku dan grace period rekonsiliasi menjadi expired';

    public function handle(): int
    {
        $now = now();

        $count = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->whereNull('user_claimed_paid_at')
            ->whereNotNull('qris_expires_at')
            ->where('qris_expires_at', '<', $now)
            ->where(function ($q) use ($now): void {
                $q->whereNull('expires_grace_until')
                    ->orWhere('expires_grace_until', '<', $now);
            })
            ->update(['status' => SubscriptionStatus::Expired]);

        $this->info("Expired {$count} tagihan pembayaran.");

        return self::SUCCESS;
    }
}
