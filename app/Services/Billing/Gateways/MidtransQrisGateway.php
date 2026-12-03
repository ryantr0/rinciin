<?php

namespace App\Services\Billing\Gateways;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransQrisGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'midtrans';
    }

    private function baseUrl(): string
    {
        return config('services.qris.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function serverKey(): string
    {
        return (string) config('services.qris.midtrans.server_key');
    }

    public function createQrisCharge(Subscription $subscription): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans Server Key belum diisi.');
        }

        $expiryMinutes = (int) config('services.qris.expiry_minutes', 15);
        $orderId = ltrim($subscription->invoice_code, '#');

        $response = Http::timeout(12)
            ->withBasicAuth($serverKey, '')
            ->post($this->baseUrl().'/v2/charge', [
                'payment_type' => 'qris',
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $subscription->amount_idr,
                ],
                'custom_expiry' => [
                    'expiry_duration' => $expiryMinutes,
                    'unit' => 'minute',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat tagihan QRIS Midtrans: HTTP '.$response->status());
        }

        $data = $response->json();
        $qrString = $data['qr_string'] ?? ($data['actions'][0]['url'] ?? '');

        return [
            'gateway_reference' => (string) ($data['transaction_id'] ?? $orderId),
            'qris_payload' => (string) $qrString,
            'qris_expires_at' => now()->addMinutes($expiryMinutes),
        ];
    }

    public function queryChargeStatus(Subscription $subscription): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return ['paid' => false, 'failed' => false, 'expired' => false, 'gateway_reference' => $subscription->gateway_reference];
        }

        $orderId = ltrim($subscription->invoice_code, '#');
        $response = Http::timeout(10)
            ->withBasicAuth($serverKey, '')
            ->get($this->baseUrl()."/v2/{$orderId}/status");

        if (! $response->successful()) {
            return ['paid' => false, 'failed' => false, 'expired' => false, 'gateway_reference' => $subscription->gateway_reference];
        }

        $status = (string) ($response->json('transaction_status') ?? '');

        return [
            'paid' => in_array($status, ['settlement', 'capture'], true),
            'failed' => in_array($status, ['deny', 'cancel'], true),
            'expired' => $status === 'expire',
            'gateway_reference' => (string) ($response->json('transaction_id') ?? $subscription->gateway_reference),
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signature = (string) $request->input('signature_key', '');

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signature);
    }

    public function parseWebhookPayload(Request $request): array
    {
        $orderId = (string) $request->input('order_id', '');
        $txStatus = (string) $request->input('transaction_status', '');
        $txId = (string) $request->input('transaction_id', $orderId.'_'.$txStatus);

        return [
            'external_event_id' => $txId.'_'.$txStatus,
            'invoice_code' => $orderId !== '' ? '#'.ltrim($orderId, '#') : null,
            'gateway_reference' => (string) $request->input('transaction_id', ''),
            'is_paid' => in_array($txStatus, ['settlement', 'capture'], true),
            'is_expired' => $txStatus === 'expire',
        ];
    }
}
