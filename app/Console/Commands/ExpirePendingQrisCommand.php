<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Console\Command;

class ExpirePendingQrisCommand extends Command
{
    protected $signature = 'rinciin:qris:expire-pending';

    protected $description = 'Tandai tagihan QRIS pending yang lewat masa berlaku dan belum diklaim user menjadi expired';

    public function handle(): int
    {
        $count = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->whereNull('user_claimed_paid_at')
            ->whereNotNull('qris_expires_at')
            ->where('qris_expires_at', '<', now())
            ->update(['status' => SubscriptionStatus::Expired]);

        $this->info("Expired {$count} tagihan QRIS.");

        return self::SUCCESS;
    }
}
