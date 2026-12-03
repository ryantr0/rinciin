<?php

namespace App\Services\Billing\Gateways;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class XenditQrisGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'xendit';
    }

    public function createQrisCharge(Subscription $subscription): array
    {
        $secret = (string) config('services.qris.xendit.secret_key');
        if ($secret === '') {
            throw new RuntimeException('Xendit Secret Key belum diisi.');
        }

        $expiryMinutes = (int) config('services.qris.expiry_minutes', 15);
        $ref = ltrim($subscription->invoice_code, '#');
        $expiresAt = now()->addMinutes($expiryMinutes);

        $response = Http::timeout(12)
            ->withBasicAuth($secret, '')
            ->withHeaders(['api-version' => '2022-07-31'])
            ->post('https://api.xendit.co/qr_codes', [
                'reference_id' => $ref,
                'type' => 'DYNAMIC',
                'currency' => 'IDR',
                'amount' => $subscription->amount_idr,
                'expires_at' => $expiresAt->toIso8601String(),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat QRIS Xendit: HTTP '.$response->status());
        }

        $data = $response->json();

        return [
            'gateway_reference' => (string) ($data['id'] ?? $ref),
            'qris_payload' => (string) ($data['qr_string'] ?? ''),
            'qris_expires_at' => $expiresAt,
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
        $expected = (string) config('services.qris.xendit.callback_token');
        if ($expected === '') {
            return false;
        }

        $header = (string) $request->header('x-callback-token', '');

        return hash_equals($expected, $header);
    }

    public function parseWebhookPayload(Request $request): array
    {
        $data = $request->input('data', $request->all());
        $status = strtoupper((string) ($data['status'] ?? $request->input('status', '')));
        $ref = (string) ($data['reference_id'] ?? $request->input('reference_id', ''));
        $id = (string) ($data['id'] ?? $request->input('id', $ref));

        return [
            'external_event_id' => 'xendit_'.$id.'_'.$status,
            'invoice_code' => $ref !== '' ? '#'.ltrim($ref, '#') : null,
            'gateway_reference' => $id,
            'is_paid' => in_array($status, ['SUCCEEDED', 'COMPLETED', 'PAID'], true),
            'is_expired' => $status === 'EXPIRED',
        ];
    }
}
