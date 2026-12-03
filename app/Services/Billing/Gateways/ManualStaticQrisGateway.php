<?php

namespace App\Services\Billing\Gateways;

use App\Models\Subscription;
use Illuminate\Http\Request;

class ManualStaticQrisGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'manual_static';
    }

    public function createQrisCharge(Subscription $subscription): array
    {
        $expiryMinutes = (int) config('services.qris.expiry_minutes', 15);
        $basePayload = trim((string) config('services.qris.static_payload'));
        if ($basePayload === '') {
            $basePayload = '00020101021126580014ID.CO.QRIS.WWW0215ID10260000000010303UMI51440014ID.CO.QRIS.WWW0215ID10260000000010303UMI5204581253033605802ID5907RINCIIN6007JAKARTA6105121906304A1B2';
        }

        // Sematkan referensi invoice di payload agar unik tiap transaksi
        $payload = $basePayload.'#'.$subscription->invoice_code;

        return [
            'gateway_reference' => 'MAN-'.$subscription->invoice_code.'-'.time(),
            'qris_payload' => $payload,
            'qris_expires_at' => now()->addMinutes($expiryMinutes),
        ];
    }

    public function queryChargeStatus(Subscription $subscription): array
    {
        return [
            'paid' => $subscription->status->value === 'paid',
            'failed' => false,
            'expired' => $subscription->isQrisExpired(),
            'gateway_reference' => $subscription->gateway_reference,
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        return false;
    }

    public function parseWebhookPayload(Request $request): array
    {
        return [
            'external_event_id' => 'manual_'.uniqid(),
            'invoice_code' => null,
            'gateway_reference' => null,
            'is_paid' => false,
            'is_expired' => false,
        ];
    }
}
