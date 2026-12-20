<?php

use App\Http\Middleware\EnsureActiveBusinessProfile;
use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\EnsureProSubscription;
use App\Http\Middleware\EnsureSuperadmin;
use App\Http\Middleware\VerifyQrisWebhookSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->validateCsrfTokens(except: [
            'webhooks/qris/*',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\CaptureMarketingAttribution::class,
        ]);

        $middleware->alias([
            'active.profile' => EnsureActiveBusinessProfile::class,
            'pro.active' => EnsureProSubscription::class,
            'admin.auth' => EnsureAdminAuthenticated::class,
            'admin.super' => EnsureSuperadmin::class,
            'qris.signature' => VerifyQrisWebhookSignature::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi halaman habis, silakan muat ulang dan masuk kembali.'], 419);
            }

            return redirect()->back()->with('error', 'Sesi halaman habis, silakan kirim ulang formulir Anda.');
        });
    })->create();
