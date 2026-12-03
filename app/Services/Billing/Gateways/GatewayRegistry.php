<?php

namespace App\Services\Billing\Gateways;

use App\Models\AppSetting;

class GatewayRegistry
{
    public function activeCode(): string
    {
        return (string) AppSetting::getValue('active_qris_gateway', config('services.qris.default_gateway', 'manual_static'));
    }

    public function resolve(?string $code = null): PaymentGatewayInterface
    {
        $selected = $code ?: $this->activeCode();

        return match ($selected) {
            'mayar' => config('services.qris.mayar.api_key')
                ? app(MayarQrisGateway::class)
                : app(ManualStaticQrisGateway::class),
            'midtrans' => config('services.qris.midtrans.server_key')
                ? app(MidtransQrisGateway::class)
                : app(ManualStaticQrisGateway::class),
            'xendit' => config('services.qris.xendit.secret_key')
                ? app(XenditQrisGateway::class)
                : app(ManualStaticQrisGateway::class),
            default => app(ManualStaticQrisGateway::class),
        };
    }
}
