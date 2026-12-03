<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\PaymentWebhookLog;
use App\Models\Subscription;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Billing\Gateways\MayarQrisGateway;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class QrisWebhookController extends Controller
{
    public function handle(
        Request $request,
        string $provider,
        GatewayRegistry $registry,
        SubscriptionBillingService $billing
    ): JsonResponse {
        $gateway = $registry->resolve($provider);
        $parsed = $gateway->parseWebhookPayload($request);
        $eventId = $parsed['external_event_id'];

        $sanitizedPayload = $this->sanitizePayload($request->all());

        $log = PaymentWebhookLog::query()->firstOrCreate(
            ['external_event_id' => $eventId],
            [
                'provider' => $provider,
                'signature_valid' => true,
                'status' => 'received',
                'payload_json' => $sanitizedPayload,
                'created_at' => now(),
            ]
        );

        if ($log->status === 'completed') {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        if (! ($parsed['is_paid'] ?? false) && ! ($parsed['is_expired'] ?? false)) {
            $log->update([
                'status' => 'ignored',
                'processed_at' => now(),
            ]);

            return response()->json(['ok' => true]);
        }

        if ($gateway instanceof MayarQrisGateway) {
            if ($parsed['is_paid'] && config('services.qris.mayar.api_key')) {
                $lookup = $billing->findVerifiedCandidateForMayarWebhook($parsed, $gateway);

                if (! $lookup['api_reached']) {
                    $log->update([
                        'status' => 'failed',
                        'last_error' => 'Gagal memverifikasi detail transaksi ke Mayar',
                    ]);

                    return response()->json(['ok' => false, 'message' => 'Verifikasi gateway sementara tidak terjangkau'], 503);
                }

                $verifiedSub = $lookup['subscription'];
                if (! $verifiedSub) {
                    $log->update([
                        'status' => 'ignored',
                        'last_error' => 'Klaim paid tidak terverifikasi di Mayar',
                        'processed_at' => now(),
                    ]);

                    return response()->json(['ok' => true, 'verified_paid' => false]);
                }

                if (! $billing->claimWebhookLease($log)) {
                    return response()->json(['ok' => true, 'duplicate' => true]);
                }

                try {
                    $billing->reconcileSubscription(
                        $verifiedSub,
                        0,
                        $lookup['verified_tx'] ?? null
                    );

                    $log->update([
                        'subscription_id' => $verifiedSub->id,
                        'transaction_id' => $verifiedSub->gateway_transaction_id,
                        'status' => 'completed',
                        'locked_until' => null,
                        'processed_at' => now(),
                        'completed_at' => now(),
                    ]);

                    return response()->json(['ok' => true]);
                } catch (\Throwable $e) {
                    $log->update([
                        'status' => 'failed',
                        'last_error' => Str::limit($e->getMessage(), 450),
                        'locked_until' => null,
                    ]);
                    Log::error('Mayar webhook fulfillment failed', [
                        'log_id' => $log->id,
                        'subscription_id' => $verifiedSub->id,
                        'error' => Str::limit($e->getMessage(), 200),
                    ]);

                    return response()->json(['ok' => false, 'message' => 'Fulfillment error'], 500);
                }
            }

            $log->update([
                'status' => 'ignored',
                'processed_at' => now(),
            ]);

            return response()->json(['ok' => true]);
        }

        // Jalur gateway non-Mayar (Midtrans / Xendit) tetap dengan lease atomic
        $subscription = null;
        if (! empty($parsed['invoice_code'])) {
            $subscription = Subscription::query()->where('invoice_code', $parsed['invoice_code'])->first();
        }
        if (! $subscription && ! empty($parsed['gateway_reference'])) {
            $subscription = Subscription::query()->where('gateway_reference', $parsed['gateway_reference'])->first();
        }

        if (! $subscription) {
            $log->update(['status' => 'ignored', 'processed_at' => now()]);

            return response()->json(['ok' => true]);
        }

        if (! $billing->claimWebhookLease($log)) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        try {
            if ($parsed['is_paid']) {
                $billing->markAsPaid($subscription, null, "Lunas via webhook {$provider}", $request->ip());
            } elseif ($parsed['is_expired'] && $subscription->status !== SubscriptionStatus::Paid) {
                $subscription->update(['status' => SubscriptionStatus::Expired]);
            }

            $log->update([
                'subscription_id' => $subscription->id,
                'status' => 'completed',
                'locked_until' => null,
                'processed_at' => now(),
                'completed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'last_error' => Str::limit($e->getMessage(), 450),
                'locked_until' => null,
            ]);

            return response()->json(['ok' => false, 'message' => 'Fulfillment error'], 500);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Hapus token/rahasia dan PII sensitif sebelum menyimpan ringkasan webhook ke DB.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payload): array
    {
        $clean = Arr::except($payload, ['token', 'api_key', 'apiKey', 'secret', 'signature']);
        if (isset($clean['data']) && is_array($clean['data'])) {
            $clean['data'] = Arr::only($clean['data'], [
                'id',
                'transactionId',
                'paymentLinkId',
                'productId',
                'status',
                'amount',
                'createdAt',
                'updatedAt',
                'extraData',
            ]);
        }

        return $clean;
    }
}
