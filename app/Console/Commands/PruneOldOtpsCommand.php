<?php

namespace App\Console\Commands;

use App\Models\WhatsappOtp;
use Illuminate\Console\Command;

class PruneOldOtpsCommand extends Command
{
    protected $signature = 'rinciin:otp:prune';

    protected $description = 'Hapus log kode OTP WhatsApp yang berumur lebih dari 30 hari';

    public function handle(): int
    {
        $deleted = WhatsappOtp::query()
            ->where('created_at', '<', now()->subDays(30))
            ->delete();

        $this->info("Terhapus {$deleted} log OTP lama.");

        return self::SUCCESS;
    }
}
