<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isProActive()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'ERR_PRO_REQUIRED',
                    'message' => 'Menu ini khusus akun Rinciin Pro. Aktifkan paket mulai Rp 24.999/bulan via QRIS untuk membuka akses penuh.',
                    'paywall_url' => route('app.billing.paywall', ['from' => $request->path()]),
                ], 402);
            }

            return redirect()->route('app.billing.paywall', [
                'reason' => 'pro_required',
                'from' => $request->path(),
            ]);
        }

        return $next($request);
    }
}
