<?php

namespace App\Http\Middleware;

use App\Services\Billing\Gateways\GatewayRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyQrisWebhookSignature
{
    public function __construct(private readonly GatewayRegistry $registry)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $provider = (string) $request->route('provider', '');
        $gateway = $this->registry->resolve($provider);

        if (! $gateway->verifyWebhookSignature($request)) {
            return response()->json(['message' => 'Invalid webhook signature'], 401);
        }

        return $next($request);
    }
}
