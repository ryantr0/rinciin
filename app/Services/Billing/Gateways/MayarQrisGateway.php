<?php

namespace App\Services\Billing\Gateways;

use App\Models\Subscription;
use App\Services\Billing\Mayar\MayarApiException;
use App\Services\Billing\Mayar\MayarPaymentChannels;
use App\Services\Billing\Mayar\MayarPaymentDetailParser;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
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

    private function v1BaseUrl(): string
    {
        return rtrim((string) config('services.qris.mayar.base_url', 'https://api.mayar.id/hl/v1'), '/');
    }

    private function v2BaseUrl(): string
    {
        return rtrim((string) config('services.qris.mayar.v2_base_url', 'https://api.mayar.id/hl/v2'), '/');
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

        $channel = MayarPaymentChannels::normalizeOrFail(
            (string) ($subscription->payment_method ?: MayarPaymentChannels::DEFAULT_CHANNEL)
        );

        $expiryMinutes = max(15, (int) config('services.qris.expiry_minutes', 60));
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
            'paymentMethod' => $channel,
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
            ->post($this->v2BaseUrl().'/invoices/create', $payload);

        $data = $this->unwrapEnvelope($response, 'membuat tagihan Mayar');
        $invoiceId = (string) ($data['id'] ?? '');
        if ($invoiceId === '') {
            throw new RuntimeException('Respons Mayar V2 tidak menyertakan ID invoice.');
        }

        $transactionId = trim((string) ($data['transactionId'] ?? ''));
        $checkoutUrl = $this->normalizeCheckoutUrl(
            (string) ($data['link'] ?? $data['paymentUrl'] ?? ''),
            $invoiceId
        );

        $rawDetail = $data['paymentDetail'] ?? null;
        $paymentDetail = MayarPaymentDetailParser::parseFresh($rawDetail);
        $isKnownUpstreamValidationFallback = is_array($rawDetail)
            && strtoupper(trim((string) ($rawDetail['code'] ?? ''))) === 'API_VALIDATION_ERROR';
        if ($rawDetail !== null && $paymentDetail === null && ! $isKnownUpstreamValidationFallback) {
            Log::warning('Unrecognized Mayar V2 paymentDetail shape, falling back to hosted link', [
                'subscription_id' => $subscription->id,
                'payment_method' => $channel,
            ]);
        }

        $effectiveExpiry = $expiresAt;
        if (! empty($paymentDetail['expires_at'])) {
            try {
                $channelExpiry = CarbonImmutable::parse((string) $paymentDetail['expires_at'])
                    ->setTimezone(config('app.timezone'));
                if ($channelExpiry->isFuture() && $channelExpiry->lessThan($effectiveExpiry)) {
                    $effectiveExpiry = $channelExpiry;
                }
            } catch (\Throwable) {
            }
        }

        $graceMinutes = MayarPaymentChannels::graceMinutesFor($channel);
        $expiresGraceUntil = $graceMinutes > 0
            ? $effectiveExpiry->copy()->addMinutes($graceMinutes)
            : $effectiveExpiry->copy();

        return [
            'gateway_reference' => $invoiceId,
            'gateway_transaction_id' => $transactionId !== '' ? $transactionId : null,
            'qris_payload' => $checkoutUrl,
            'payment_detail_json' => $paymentDetail,
            'qris_expires_at' => $effectiveExpiry,
            'expires_grace_until' => $expiresGraceUntil,
        ];
    }

    /**
     * Ambil detail transaksi V2 sebagai satu-satunya bukti sah pelunasan.
     *
     * @return array{api_reached: bool, transaction: array<string, mixed>|null}
     */
    public function fetchTransactionDetail(string $transactionId): array
    {
        $apiKey = $this->apiKey();
        if ($apiKey === '' || trim($transactionId) === '') {
            return ['api_reached' => false, 'transaction' => null];
        }

        $response = Http::timeout(12)
            ->acceptJson()
            ->withToken($apiKey)
            ->get($this->v2BaseUrl().'/transactions/'.urlencode(trim($transactionId)));

        $body = $response->json();
        $envelopeStatus = is_array($body) && isset($body['statusCode'])
            ? (int) $body['statusCode']
            : $response->status();

        if ($response->status() === 429 || $envelopeStatus === 429) {
            $retryAfter = $this->parseRetryAfter($response);
            $msg = is_array($body) ? (string) ($body['messages'] ?? $body['message'] ?? 'Rate limit Mayar tercapai.') : 'Rate limit Mayar tercapai.';
            throw new MayarApiException($msg, 429, $retryAfter);
        }

        if (! $response->successful() || $envelopeStatus >= 400 || ! is_array($body)) {
            return ['api_reached' => false, 'transaction' => null];
        }

        $rawData = $body['data'] ?? null;
        if (! is_array($rawData)) {
            return ['api_reached' => true, 'transaction' => null];
        }

        return [
            'api_reached' => true,
            'transaction' => [
                'id' => (string) ($rawData['id'] ?? $transactionId),
                'status' => strtolower(trim((string) ($rawData['status'] ?? ''))),
                'amount' => isset($rawData['amount']) ? (int) $rawData['amount'] : null,
                'payment_method' => (string) ($rawData['paymentMethod'] ?? ''),
                'payment_link_id' => (string) ($rawData['paymentLinkId'] ?? data_get($rawData, 'paymentLink.id', '')),
                'extra_data' => MayarPaymentDetailParser::decodeExtraData($rawData['extraData'] ?? null),
            ],
        ];
    }

    /**
     * Evaluasi apakah detail transaksi V2 membuktikan pelunasan sah untuk subscription ini.
     *
     * @param array<string, mixed> $tx
     */
    public function transactionMatchesPaidSubscription(array $tx, Subscription $subscription): bool
    {
        $status = strtolower(trim((string) ($tx['status'] ?? '')));
        if (! in_array($status, ['paid', 'settled', 'completed', 'success'], true)) {
            return false;
        }

        $amount = $tx['amount'] ?? null;
        if ($amount === null || (int) $amount !== (int) $subscription->amount_idr) {
            return false;
        }

        $extra = MayarPaymentDetailParser::decodeExtraData($tx['extra_data'] ?? []);
        $subIdMatch = trim((string) ($extra['subscription_id'] ?? '')) === (string) $subscription->id;
        $invMatch = ltrim(trim((string) ($extra['invoice_code'] ?? '')), '#') === ltrim((string) $subscription->invoice_code, '#');

        return $subIdMatch || $invMatch;
    }

    public function queryChargeStatus(Subscription $subscription): array
    {
        $apiKey = $this->apiKey();
        $txId = trim((string) $subscription->gateway_transaction_id);

        if ($apiKey !== '' && $txId !== '') {
            $result = $this->fetchTransactionDetail($txId);
            if (! $result['api_reached'] || $result['transaction'] === null) {
                return [
                    'paid' => false,
                    'failed' => false,
                    'expired' => $subscription->isQrisExpired() && ! $subscription->isWithinReconcileGrace(),
                    'gateway_reference' => $subscription->gateway_reference,
                    'api_reached' => $result['api_reached'],
                    'verified_tx' => null,
                ];
            }

            $tx = $result['transaction'];
            $txStatus = strtolower(trim((string) ($tx['status'] ?? '')));
            $isPaid = $this->transactionMatchesPaidSubscription($tx, $subscription);
            $isExpired = ! $isPaid && in_array($txStatus, ['expired', 'closed'], true) && ! $subscription->isWithinReconcileGrace();

            return [
                'paid' => $isPaid,
                'failed' => in_array($txStatus, ['failed', 'cancelled', 'void'], true),
                'expired' => $isExpired || ($subscription->isQrisExpired() && ! $subscription->isWithinReconcileGrace()),
                'gateway_reference' => $subscription->gateway_reference,
                'api_reached' => true,
                'verified_tx' => $tx,
            ];
        }

        // Fallback baca invoice hanya untuk baris lama (pre-V2) yang belum menyimpan gateway_transaction_id
        $ref = trim((string) $subscription->gateway_reference);
        if ($apiKey === '' || $ref === '') {
            return [
                'paid' => $subscription->status->value === 'paid',
                'failed' => false,
                'expired' => $subscription->isQrisExpired(),
                'gateway_reference' => $subscription->gateway_reference,
                'api_reached' => false,
                'verified_tx' => null,
            ];
        }

        $response = Http::timeout(12)
            ->acceptJson()
            ->withToken($apiKey)
            ->get($this->v1BaseUrl()."/invoice/{$ref}");

        if (! $response->successful()) {
            return [
                'paid' => false,
                'failed' => false,
                'expired' => $subscription->isQrisExpired(),
                'gateway_reference' => $subscription->gateway_reference,
                'api_reached' => false,
                'verified_tx' => null,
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
            'verified_tx' => null,
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $expected = trim((string) config('services.qris.mayar.webhook_token'));
        if ($expected === '') {
            return false;
        }

        $candidates = [
            $request->attributes->get('webhook_path_secret'),
            $request->route('secret'),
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

        Log::warning('Mayar webhook authentication rejected', [
            'event' => $request->input('event'),
            'ip' => $request->ip(),
            'header_keys' => array_keys($request->headers->all()),
            'has_query_token' => $request->query->has('token'),
            'has_path_secret' => $request->route('secret') !== null,
        ]);

        return false;
    }

    public function parseWebhookPayload(Request $request): array
    {
        $event = strtolower(trim((string) ($request->input('event') ?? $request->input('event.received') ?? '')));
        $data = (array) $request->input('data', $request->all());
        $extraData = MayarPaymentDetailParser::decodeExtraData($data['extraData'] ?? null);

        if ($event === 'testing') {
            return [
                'external_event_id' => 'mayar_testing_'.md5(json_encode($request->all()).'|'.microtime(true)),
                'event_type' => 'testing',
                'invoice_code' => null,
                'gateway_reference' => null,
                'customer_email' => null,
                'customer_mobile' => null,
                'amount' => null,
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
        $customerEmail = isset($data['customerEmail']) && is_string($data['customerEmail'])
            ? strtolower(trim($data['customerEmail']))
            : null;
        $customerMobile = isset($data['customerMobile']) && is_string($data['customerMobile'])
            ? trim($data['customerMobile'])
            : null;
        $amount = isset($data['amount']) && is_numeric($data['amount'])
            ? (int) $data['amount']
            : null;

        return [
            'external_event_id' => 'mayar_'.$eventKey.'_'.($event ?: $statusStr ?: 'event'),
            'event_type' => $event ?: ($statusStr ?: 'event'),
            'invoice_code' => $invoiceCode !== '' ? '#'.ltrim($invoiceCode, '#') : null,
            'gateway_reference' => $ref !== '' ? $ref : null,
            'hinted_transaction_id' => isset($data['transactionId']) && is_string($data['transactionId']) ? trim($data['transactionId']) : null,
            'customer_email' => $customerEmail !== '' ? $customerEmail : null,
            'customer_mobile' => $customerMobile !== '' ? $customerMobile : null,
            'amount' => $amount,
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

    /**
     * @return array<string, mixed>
     */
    private function unwrapEnvelope(Response $response, string $context): array
    {
        $body = $response->json();
        $envelopeStatus = is_array($body) && isset($body['statusCode'])
            ? (int) $body['statusCode']
            : $response->status();

        $rawMsg = is_array($body)
            ? (string) ($body['messages'] ?? $body['message'] ?? ('HTTP '.$response->status()))
            : ('HTTP '.$response->status());

        if ($response->status() === 429 || $envelopeStatus === 429) {
            $retryAfter = $this->parseRetryAfter($response);
            $isDuplicate = str_contains(strtolower($rawMsg), 'duplicate');
            $friendly = $isDuplicate
                ? 'Permintaan tagihan serupa baru saja dibuat. Tunggu sekitar 1 menit atau lanjutkan tagihan yang sudah ada.'
                : 'Batas permintaan ke Mayar tercapai. Silakan coba lagi sebentar lagi.';

            throw new MayarApiException($friendly, 429, $retryAfter, $isDuplicate);
        }

        if (! $response->successful() || $envelopeStatus >= 400 || ! is_array($body)) {
            throw new MayarApiException("Gagal {$context}: {$rawMsg}", $envelopeStatus);
        }

        return (array) ($body['data'] ?? []);
    }

    private function parseRetryAfter(Response $response): int
    {
        $header = trim((string) $response->header('Retry-After'));

        return is_numeric($header) && (int) $header > 0 ? (int) $header : 60;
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
