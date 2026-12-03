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
            $billing->markAsPaid($subscription, null, "Lunas via webhook {$provider}", $request->ip());
        } elseif ($subscription && $parsed['is_expired']) {
            $subscription->update(['status' => \App\Enums\SubscriptionStatus::Expired]);
        }

        $log->update(['processed_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
