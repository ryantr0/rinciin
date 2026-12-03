<?php

namespace App\Console\Commands;

use App\Enums\PlanStatus;
use App\Models\User;
use Illuminate\Console\Command;

class ExpireProSubscriptionsCommand extends Command
{
    protected $signature = 'rinciin:subscriptions:expire';

    protected $description = 'Tandai akun Pro yang masa berlakunya sudah habis menjadi expired (read-only aman)';

    public function handle(): int
    {
        $count = User::query()
            ->where('plan_status', PlanStatus::Pro)
            ->whereNotNull('pro_expires_at')
            ->where('pro_expires_at', '<', now())
            ->update(['plan_status' => PlanStatus::Expired]);

        $this->info("Expired {$count} akun.");

        return self::SUCCESS;
    }
}
