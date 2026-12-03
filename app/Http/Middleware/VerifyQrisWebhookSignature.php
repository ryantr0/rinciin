<?php

namespace App\Http\Middleware;

use App\Services\Billing\Gateways\GatewayRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyQrisWebhookSignature
{
    private const MAX_BODY_BYTES = 65536;

    public function __construct(private readonly GatewayRegistry $registry)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $rawBody = (string) $request->getContent();
        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            return response()->json(['message' => 'Payload too large'], 413);
        }

        $provider = (string) $request->route('provider', '');
        $gateway = $this->registry->resolve($provider);

        $pathSecret = (string) $request->route('secret', '');
        if ($pathSecret !== '') {
            $request->attributes->set('webhook_path_secret', $pathSecret);
        }

        if (! $gateway->verifyWebhookSignature($request)) {
            $status = $pathSecret !== '' ? 404 : 401;

            return response()->json(['message' => $status === 404 ? 'Not found' : 'Invalid webhook signature'], $status);
        }

        return $next($request);
    }
}
