<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\PaymentWebhookLog;
use App\Models\Subscription;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        if (PaymentWebhookLog::query()->where('external_event_id', $eventId)->exists()) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        $subscription = null;
        if (! empty($parsed['invoice_code'])) {
            $subscription = Subscription::query()->where('invoice_code', $parsed['invoice_code'])->first();
        }
        if (! $subscription && ! empty($parsed['gateway_reference'])) {
            $subscription = Subscription::query()->where('gateway_reference', $parsed['gateway_reference'])->first();
        }

        $log = PaymentWebhookLog::query()->create([
            'subscription_id' => $subscription?->id,
            'provider' => $provider,
            'external_event_id' => $eventId,
            'signature_valid' => true,
            'payload_json' => $request->all(),
            'created_at' => now(),
        ]);

        if ($subscription && $parsed['is_paid']) {
            if ($gateway->code() === 'mayar' && ! empty($subscription->gateway_reference) && config('services.qris.mayar.api_key')) {
                $verifiedStatus = $gateway->queryChargeStatus($subscription);
                if (($verifiedStatus['api_reached'] ?? true) === false) {
                    $log->delete();

                    return response()->json(['ok' => false, 'message' => 'Gagal memverifikasi status invoice ke Mayar'], 503);
                }

                if (! ($verifiedStatus['paid'] ?? false)) {
                    \Illuminate\Support\Facades\Log::error('Mayar webhook paid claim rejected by server status check', [
                        'subscription_id' => $subscription->id,
                        'invoice_code' => $subscription->invoice_code,
                        'gateway_reference' => $subscription->gateway_reference,
                        'verified_status' => $verifiedStatus,
                    ]);

                    if (($verifiedStatus['expired'] ?? false) && $subscription->status !== \App\Enums\SubscriptionStatus::Paid) {
                        $subscription->update(['status' => \App\Enums\SubscriptionStatus::Expired]);
                    }
                    $log->update(['processed_at' => now()]);

                    return response()->json(['ok' => true, 'verified_paid' => false]);
                }
            }

            $billing->markAsPaid($subscription, null, "Lunas via webhook {$provider}", $request->ip());
        } elseif ($subscription && $parsed['is_expired']) {
            if ($subscription->status !== \App\Enums\SubscriptionStatus::Paid) {
                $subscription->update(['status' => \App\Enums\SubscriptionStatus::Expired]);
            }
        }

        $log->update(['processed_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
