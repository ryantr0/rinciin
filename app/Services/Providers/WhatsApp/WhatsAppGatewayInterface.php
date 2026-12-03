<?php

namespace App\Services\Providers\WhatsApp;

interface WhatsAppGatewayInterface
{
    /**
     * @return array{ok: bool, message_id: ?string, latency_ms: int, error: ?string}
     */
    public function sendText(string $phoneNumber62, string $message): array;
}
