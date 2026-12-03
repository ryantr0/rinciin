<?php

namespace App\Jobs;

use App\Models\WhatsappOtp;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppOtpJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [5, 15, 60];

    public function __construct(
        public readonly int $otpId,
        public readonly string $plainCode
    ) {
        $this->onQueue('high');
    }

    public function handle(VexaHostWhatsAppGateway $gateway): void
    {
        $otp = WhatsappOtp::query()->find($this->otpId);
        if (! $otp || $otp->status === 'verified') {
            return;
        }

        $message = "Kode masuk Rinciin Anda: *{$this->plainCode}*\nBerlaku 5 menit. Jangan berikan kode ini kepada siapa pun.";
        $result = $gateway->sendText($otp->whatsapp_number, $message);

        if ($result['ok']) {
            $otp->update([
                'status' => 'sent',
                'last_sent_at' => now(),
                'gateway_message_id' => $result['message_id'],
                'delivery_latency_ms' => $result['latency_ms'],
            ]);
            return;
        }

        $otp->update([
            'status' => 'failed',
            'delivery_latency_ms' => $result['latency_ms'],
        ]);

        if ($this->attempts() < $this->tries) {
            $this->release($this->backoff[$this->attempts() - 1] ?? 15);
        }
    }
}
