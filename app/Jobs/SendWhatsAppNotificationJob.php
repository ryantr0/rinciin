<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\WhatsappMessageLog;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 120];

    public function __construct(
        public readonly string $phoneNumber62,
        public readonly string $message,
        public readonly string $messageType = 'notification',
        public readonly ?int $userId = null,
        public readonly ?int $adminId = null
    ) {
        $this->onQueue('default');
    }

    public function handle(VexaHostWhatsAppGateway $gateway): void
    {
        $result = $gateway->sendText($this->phoneNumber62, $this->message);

        $resolvedUserId = $this->userId ?? User::query()
            ->where('whatsapp_number', $this->phoneNumber62)
            ->value('id');

        WhatsappMessageLog::recordFromResult(
            $this->phoneNumber62,
            $this->message,
            $result,
            $this->messageType,
            $resolvedUserId ? (int) $resolvedUserId : null,
            $this->adminId
        );

        if (! $result['ok'] && $this->attempts() < $this->tries) {
            $this->release($this->backoff[$this->attempts() - 1] ?? 30);
        }
    }
}
