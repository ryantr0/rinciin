<?php

namespace App\Http\Middleware;

use App\Models\MarketingLink;
use App\Services\Marketing\MarketingAttributionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class CaptureMarketingAttribution
{
    public function __construct(private readonly MarketingAttributionService $attribution)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! $request->isMethod('GET')
            || $request->expectsJson()
            || $request->is('admin*', 'app*', 'webhooks/*', 'go/*', 'up', 'health', 'sitemap.xml')
        ) {
            return $next($request);
        }

        $path = '/'.ltrim($request->path(), '/');
        if (! in_array($path, ['/', '/masuk', '/tutorial', '/docs'], true)) {
            return $next($request);
        }

        if ($request->session()->pull(MarketingAttributionService::FLASH_REDIRECT_KEY, false)) {
            return $next($request);
        }

        $utm = $this->attribution->detectDirectUtm($request);
        if ($utm === null) {
            return $next($request);
        }

        if (! Schema::hasTable('marketing_link_clicks')) {
            return $next($request);
        }

        $matchedLink = null;
        if (! empty($utm['utm_campaign'])) {
            $matchedLink = MarketingLink::query()
                ->where('is_active', true)
                ->where('utm_campaign', $utm['utm_campaign'])
                ->when(! empty($utm['utm_source']), fn ($q) => $q->where('utm_source', $utm['utm_source']))
                ->first();
        }

        $this->attribution->recordClick($request, $matchedLink, $utm, $path);
        $this->attribution->persistAttribution($request, $matchedLink, $utm);

        return $next($request);
    }
}
