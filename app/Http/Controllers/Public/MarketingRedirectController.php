<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MarketingLink;
use App\Services\Marketing\MarketingAttributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketingRedirectController extends Controller
{
    public function redirect(
        Request $request,
        string $slug,
        MarketingAttributionService $attribution
    ): RedirectResponse {
        $normalized = strtolower(trim($slug));
        $link = MarketingLink::query()
            ->where('slug', $normalized)
            ->where('is_active', true)
            ->first();

        if (! $link) {
            return redirect()->route('landing');
        }

        $utm = [
            'utm_source' => $link->utm_source,
            'utm_medium' => $link->utm_medium,
            'utm_campaign' => $link->utm_campaign,
            'utm_content' => $link->utm_content,
        ];

        $attribution->recordClick($request, $link, $utm, '/go/'.$link->slug);
        $cookie = $attribution->persistAttribution($request, $link, $utm);
        $request->session()->flash(MarketingAttributionService::FLASH_REDIRECT_KEY, true);

        $safeExtra = $request->only(['fbclid', 'ttclid', 'gclid', 'ref']);

        return redirect()->to($link->targetUrlWithUtm($safeExtra))->withCookie($cookie);
    }
}
