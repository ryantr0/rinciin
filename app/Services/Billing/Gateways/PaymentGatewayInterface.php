<?php

namespace App\Services\Billing\Gateways;

use App\Models\Subscription;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    public function code(): string;

    /**
     * @return array{gateway_reference: string, qris_payload: string, qris_expires_at: \Carbon\CarbonInterface}
     */
    public function createQrisCharge(Subscription $subscription): array;

    /**
     * @return array{paid: bool, failed: bool, expired: bool, gateway_reference: ?string}
     */
    public function queryChargeStatus(Subscription $subscription): array;

    public function verifyWebhookSignature(Request $request): bool;

    /**
     * @return array{external_event_id: string, invoice_code: ?string, gateway_reference: ?string, is_paid: bool, is_expired: bool}
     */
    public function parseWebhookPayload(Request $request): array;
}
