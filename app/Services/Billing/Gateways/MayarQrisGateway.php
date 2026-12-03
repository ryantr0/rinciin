<?php

namespace App\Services\Billing\Gateways;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MayarQrisGateway implements PaymentGatewayInterface
{
    public function code(): string
    {
        return 'mayar';
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.qris.mayar.base_url', 'https://api.mayar.id/hl/v1'), '/');
    }

    private function apiKey(): string
    {
        return trim((string) config('services.qris.mayar.api_key'));
    }

    public function createQrisCharge(Subscription $subscription): array
    {
        $apiKey = $this->apiKey();
        if ($apiKey === '') {
            throw new RuntimeException('MAYAR_API_KEY belum diisi.');
        }

        $subscription->loadMissing('user');
        $user = $subscription->user;

        $expiryMinutes = max(5, (int) config('services.qris.expiry_minutes', 15));
        $expiresAt = now()->addMinutes($expiryMinutes);

        $digits = preg_replace('/\D+/', '', (string) $user->whatsapp_number) ?: '6281200000000';
        if (str_starts_with($digits, '62')) {
            $mobile = '0'.substr($digits, 2);
        } elseif (! str_starts_with($digits, '0')) {
            $mobile = '0'.$digits;
        } else {
            $mobile = $digits;
        }

        $email = trim((string) $user->email_optional);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = 'merchant-'.$user->id.'@rinciin.com';
        }

        $payload = [
            'name' => $user->displayName(),
            'email' => $email,
            'mobile' => $mobile,
            'redirectUrl' => route('app.billing.qris.show', $subscription),
            'description' => "Langganan Rinciin Unlimited 1 Bulan ({$subscription->invoice_code})",
            'expiredAt' => $expiresAt->copy()->utc()->toIso8601String(),
            'items' => [
                [
                    'quantity' => 1,
                    'rate' => (int) $subscription->amount_idr,
                    'description' => 'Rinciin Unlimited (30 Hari)',
                ],
            ],
            'extraData' => [
                'invoice_code' => $subscription->invoice_code,
                'subscription_id' => (string) $subscription->id,
                'user_id' => (string) $user->id,
            ],
        ];

        $response = Http::timeout(15)
            ->acceptJson()
            ->withToken($apiKey)
            ->post($this->baseUrl().'/invoice/create', $payload);

        if (! $response->successful()) {
            $msg = $response->json('messages') ?? ('HTTP '.$response->status());
            throw new RuntimeException('Gagal membuat tagihan Mayar: '.$msg);
        }

        $data = (array) $response->json('data', []);
        $invoiceId = (string) ($data['id'] ?? '');
        if ($invoiceId === '') {
            throw new RuntimeException('Respons Mayar tidak menyertakan ID invoice.');
        }

        $checkoutUrl = $this->normalizeCheckoutUrl(
            (string) ($data['paymentUrl'] ?? $data['link'] ?? ''),
            $invoiceId
        );

        return [
            'gateway_reference' => $invoiceId,
            'qris_payload' => $checkoutUrl,
            'qris_expires_at' => $expiresAt,
        ];
    }

    public function queryChargeStatus(Subscription $subscription): array
    {
        $apiKey = $this->apiKey();
        $ref = trim((string) $subscription->gateway_reference);

        if ($apiKey === '' || $ref === '') {
            return [
                'paid' => $subscription->status->value === 'paid',
                'failed' => false,
                'expired' => $subscription->isQrisExpired(),
                'gateway_reference' => $subscription->gateway_reference,
            ];
        }

        $response = Http::timeout(12)
            ->acceptJson()
            ->withToken($apiKey)
            ->get($this->baseUrl()."/invoice/{$ref}");

        if (! $response->successful()) {
            return [
                'paid' => false,
                'failed' => false,
                'expired' => $subscription->isQrisExpired(),
                'gateway_reference' => $subscription->gateway_reference,
                'api_reached' => false,
            ];
        }

        $rawData = $response->json('data');
        $data = is_array($rawData) && array_is_list($rawData)
            ? (array) ($rawData[0] ?? [])
            : (array) $rawData;

        $status = strtolower((string) ($data['status'] ?? ''));
        $transactions = (array) ($data['transactions'] ?? []);
        $txPaid = collect($transactions)->contains(function ($tx): bool {
            $txStatus = strtolower((string) ($tx['status'] ?? ''));

            return in_array($txStatus, ['paid', 'settled', 'completed', 'success'], true);
        });

        $isPaid = $txPaid || in_array($status, ['paid', 'settled', 'completed', 'success'], true);
        $isExpired = ! $isPaid && in_array($status, ['expired', 'closed'], true);

        return [
            'paid' => $isPaid,
            'failed' => in_array($status, ['failed', 'cancelled', 'void'], true),
            'expired' => $isExpired || $subscription->isQrisExpired(),
            'gateway_reference' => (string) ($data['id'] ?? $subscription->gateway_reference),
            'api_reached' => true,
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $expected = trim((string) config('services.qris.mayar.webhook_token'));
        if ($expected === '') {
            return false;
        }

        $candidates = [
            $request->header('x-callback-token'),
            $request->header('x-mayar-token'),
            $request->header('x-webhook-token'),
            $request->header('token'),
            $request->bearerToken(),
            $request->query('token'),
        ];

        foreach ($candidates as $candidate) {
            $val = trim((string) $candidate);
            if ($val !== '' && hash_equals($expected, $val)) {
                return true;
            }
        }

        $raw = $request->getContent();
        $sigHeader = trim((string) (
            $request->header('x-mayar-signature')
            ?? $request->header('x-callback-signature')
            ?? $request->header('x-signature')
            ?? $request->header('x-hub-signature-256')
            ?? ''
        ));

        if ($sigHeader !== '') {
            $normalizedSig = preg_replace('/^(sha256|sha512)=/i', '', $sigHeader) ?? $sigHeader;
            $hmacCandidates = [
                hash_hmac('sha256', $raw, $expected),
                hash_hmac('sha512', $raw, $expected),
                base64_encode(hash_hmac('sha256', $raw, $expected, true)),
                base64_encode(hash_hmac('sha512', $raw, $expected, true)),
            ];

            foreach ($hmacCandidates as $hmacVal) {
                if (hash_equals($hmacVal, $normalizedSig) || hash_equals($hmacVal, strtolower($normalizedSig))) {
                    return true;
                }
            }
        }

        Log::error('Mayar webhook signature mismatch', [
            'event' => $request->input('event'),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'header_keys' => array_keys($request->headers->all()),
            'has_query_token' => $request->query->has('token'),
            'sig_header_present' => $sigHeader !== '',
        ]);

        return false;
    }

    public function parseWebhookPayload(Request $request): array
    {
        $event = strtolower(trim((string) ($request->input('event') ?? $request->input('event.received') ?? '')));
        $data = (array) $request->input('data', $request->all());
        $extraData = (array) ($data['extraData'] ?? []);

        if ($event === 'testing') {
            return [
                'external_event_id' => 'mayar_testing_'.md5(json_encode($request->all()).'|'.microtime(true)),
                'invoice_code' => null,
                'gateway_reference' => null,
                'is_paid' => false,
                'is_expired' => false,
            ];
        }

        $paidEvents = ['payment.received', 'payment.success', 'invoice.paid'];
        $ignoredNonPaidEvents = [
            'payment.reminder',
            'invoice.created',
            'membership.newmemberregistered',
            'membership.memberexpired',
            'membership.memberunsubscribed',
            'shipper.status',
        ];

        $rawStatus = $data['status'] ?? null;
        $statusStr = is_bool($rawStatus)
            ? ''
            : strtolower(trim((string) $rawStatus));

        $isExplicitPaidString = in_array($statusStr, ['paid', 'settled', 'completed', 'success'], true);
        $isExplicitUnpaid = ($rawStatus === false)
            || in_array($statusStr, ['unpaid', 'created', 'pending', 'expired', 'closed', 'failed', 'cancelled', 'void'], true);

        $invoiceCode = (string) ($extraData['invoice_code'] ?? $extraData['invoice_number'] ?? '');
        if ($invoiceCode === '') {
            $desc = (string) ($data['description'] ?? $data['productDescription'] ?? '');
            if (preg_match('/#QR-\d{6}-[A-Za-z0-9]+/', $desc, $m)) {
                $invoiceCode = $m[0];
            }
        }

        $ref = (string) (
            $data['paymentLinkId']
            ?? $data['productId']
            ?? $data['invoiceId']
            ?? $data['id']
            ?? $data['transactionId']
            ?? ''
        );

        $isPaid = false;
        if (! in_array($event, $ignoredNonPaidEvents, true) && ! $isExplicitUnpaid) {
            if (in_array($event, $paidEvents, true)) {
                $isPaid = $rawStatus === true || $statusStr === '' || $isExplicitPaidString;
            } elseif ($event === '' && $isExplicitPaidString) {
                $isPaid = true;
            }
        }

        $isExpired = ! $isPaid && (
            in_array($event, ['invoice.expired', 'invoice.closed', 'payment.expired'], true)
            || in_array($statusStr, ['expired', 'closed'], true)
        );

        $eventKey = (string) ($data['id'] ?? $data['transactionId'] ?? $ref ?: uniqid());

        return [
            'external_event_id' => 'mayar_'.$eventKey.'_'.($event ?: $statusStr ?: 'event'),
            'invoice_code' => $invoiceCode !== '' ? '#'.ltrim($invoiceCode, '#') : null,
            'gateway_reference' => $ref !== '' ? $ref : null,
            'is_paid' => $isPaid,
            'is_expired' => $isExpired,
        ];
    }

    public function normalizeCheckoutUrl(string $rawLink, string $invoiceId): string
    {
        $clean = trim($rawLink);
        if ($clean === '') {
            return 'https://web.mayar.id/invoices/'.$invoiceId;
        }

        $configuredSlug = $this->configuredMerchantSlug();

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            if ($configuredSlug !== '') {
                $parts = parse_url($clean);
                $host = strtolower((string) ($parts['host'] ?? ''));
                if ($host !== '' && str_ends_with($host, '.myr.id')) {
                    $scheme = (string) ($parts['scheme'] ?? 'https');
                    $path = (string) ($parts['path'] ?? '');
                    $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

                    return "{$scheme}://{$configuredSlug}.myr.id{$path}{$query}";
                }
            }

            return $clean;
        }

        if (str_contains($clean, '.')) {
            return $this->normalizeCheckoutUrl('https://'.$clean, $invoiceId);
        }

        $merchantSub = $configuredSlug !== '' ? $configuredSlug : $this->extractMerchantSlugFromApiKey();

        return $merchantSub !== ''
            ? "https://{$merchantSub}.myr.id/invoices/{$clean}"
            : "https://web.mayar.id/invoices/{$invoiceId}";
    }

    private function configuredMerchantSlug(): string
    {
        $raw = trim((string) config('services.qris.mayar.merchant_slug', ''));
        if ($raw === '') {
            return '';
        }

        $host = parse_url($raw, PHP_URL_HOST) ?: $raw;
        $host = strtolower(trim($host, '/ '));
        if (str_ends_with($host, '.myr.id')) {
            $host = substr($host, 0, -strlen('.myr.id'));
        }

        return preg_match('/^[a-z0-9-]+$/', $host) ? $host : '';
    }

    private function extractMerchantSlugFromApiKey(): string
    {
        $parts = explode('.', $this->apiKey());
        if (count($parts) < 2) {
            return '';
        }

        $decoded = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);

        return is_array($decoded) ? trim((string) ($decoded['link'] ?? '')) : '';
    }
}
