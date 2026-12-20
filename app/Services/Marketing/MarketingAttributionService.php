<?php

namespace App\Services\Marketing;

use App\Models\MarketingLink;
use App\Models\MarketingLinkClick;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class MarketingAttributionService
{
    public const COOKIE_NAME = 'rinciin_attr';
    public const SESSION_KEY = 'rinciin_attribution';
    public const FLASH_REDIRECT_KEY = 'just_redirected_from_go';
    public const COOKIE_MINUTES = 60 * 24 * 30; // 30 hari

    public function isBot(?string $userAgent): bool
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return true;
        }

        if (preg_match('/^WhatsApp\//i', $ua) === 1 && ! str_contains($ua, 'Mozilla/')) {
            return true;
        }

        return preg_match(
            '/(facebookexternalhit|facebot|meta-externalagent|googlebot|bingbot|yandexbot|duckduckbot|bytespider|tiktokbot|twitterbot|linkedinbot|slackbot|discordbot|telegrambot|applebot|headlesschrome|lighthouse|curl\/|wget\/|python-requests|go-http-client|crawler|spider|preview)/i',
            $ua
        ) === 1;
    }

    public function visitorHash(Request $request): string
    {
        $ip = (string) ($request->ip() ?? '0.0.0.0');
        $ua = substr((string) ($request->userAgent() ?? ''), 0, 200);
        $secret = (string) config('app.key', 'rinciin-attr');

        return hash('sha256', $ip.'|'.$ua.'|'.$secret);
    }

    /**
     * @param  array{utm_source?:?string,utm_medium?:?string,utm_campaign?:?string,utm_content?:?string}  $utm
     */
    public function recordClick(
        Request $request,
        ?MarketingLink $link,
        array $utm,
        string $landingPath
    ): MarketingLinkClick {
        $isBot = $this->isBot($request->userAgent());
        $hash = $this->visitorHash($request);
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $uniqueQuery = MarketingLinkClick::query()
            ->where('visitor_hash', $hash)
            ->whereBetween('clicked_at', [$todayStart, $todayEnd]);

        if ($link) {
            $uniqueQuery->where('marketing_link_id', $link->id);
        } else {
            $uniqueQuery->whereNull('marketing_link_id')
                ->where('utm_campaign', $utm['utm_campaign'] ?? null)
                ->where('utm_source', $utm['utm_source'] ?? null);
        }

        $isUniqueDaily = ! $isBot && ! $uniqueQuery->exists();

        $referer = trim((string) $request->headers->get('referer', ''));
        $referer = $referer !== '' ? Str::limit($referer, 250, '') : null;

        $click = MarketingLinkClick::query()->create([
            'marketing_link_id' => $link?->id,
            'utm_source' => $this->cleanToken($utm['utm_source'] ?? null, 60),
            'utm_medium' => $this->cleanToken($utm['utm_medium'] ?? null, 60),
            'utm_campaign' => $this->cleanToken($utm['utm_campaign'] ?? null, 100),
            'utm_content' => $this->cleanToken($utm['utm_content'] ?? null, 100),
            'visitor_hash' => $hash,
            'is_unique_daily' => $isUniqueDaily,
            'is_bot' => $isBot,
            'referrer' => $referer,
            'landing_path' => Str::limit($landingPath !== '' ? $landingPath : '/', 155, ''),
            'clicked_at' => now(),
        ]);

        if ($link && ! $isBot) {
            $increments = ['clicks_count' => 1];
            if ($isUniqueDaily) {
                $increments['unique_clicks_count'] = 1;
            }
            MarketingLink::query()->where('id', $link->id)->incrementEach($increments);
        }

        return $click;
    }

    /**
     * @param  array{utm_source?:?string,utm_medium?:?string,utm_campaign?:?string,utm_content?:?string}  $utm
     */
    public function persistAttribution(Request $request, ?MarketingLink $link, array $utm): SymfonyCookie
    {
        $payload = [
            'link_id' => $link?->id,
            'utm_source' => $this->cleanToken($utm['utm_source'] ?? $link?->utm_source, 60),
            'utm_medium' => $this->cleanToken($utm['utm_medium'] ?? $link?->utm_medium, 60),
            'utm_campaign' => $this->cleanToken($utm['utm_campaign'] ?? $link?->utm_campaign, 100),
            'utm_content' => $this->cleanToken($utm['utm_content'] ?? $link?->utm_content, 100),
            'captured_at' => now()->toIso8601String(),
        ];

        $request->session()->put(self::SESSION_KEY, $payload);

        $cookie = Cookie::make(
            self::COOKIE_NAME,
            json_encode($payload, JSON_UNESCAPED_SLASHES),
            self::COOKIE_MINUTES,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        );

        Cookie::queue($cookie);

        return $cookie;
    }

    /**
     * @return array{link_id:?int,utm_source:?string,utm_medium:?string,utm_campaign:?string,utm_content:?string,captured_at:?string}|null
     */
    public function readAttribution(Request $request): ?array
    {
        $raw = $request->session()->get(self::SESSION_KEY);
        if (! is_array($raw)) {
            $cookieVal = $request->cookie(self::COOKIE_NAME);
            if (is_string($cookieVal) && $cookieVal !== '') {
                $decoded = json_decode($cookieVal, true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                }
            }
        }

        if (! is_array($raw)) {
            return null;
        }

        $linkId = isset($raw['link_id']) && is_numeric($raw['link_id']) && (int) $raw['link_id'] > 0
            ? (int) $raw['link_id']
            : null;
        $utmSource = $this->cleanToken($raw['utm_source'] ?? null, 60);
        $utmCampaign = $this->cleanToken($raw['utm_campaign'] ?? null, 100);

        if ($linkId === null && $utmSource === null && $utmCampaign === null) {
            return null;
        }

        return [
            'link_id' => $linkId,
            'utm_source' => $utmSource,
            'utm_medium' => $this->cleanToken($raw['utm_medium'] ?? null, 60),
            'utm_campaign' => $utmCampaign,
            'utm_content' => $this->cleanToken($raw['utm_content'] ?? null, 100),
            'captured_at' => isset($raw['captured_at']) ? (string) $raw['captured_at'] : null,
        ];
    }

    public function attachToNewUser(Request $request, User $user): void
    {
        if ($user->attributed_at !== null) {
            return;
        }

        $attr = $this->readAttribution($request);
        if ($attr === null) {
            return;
        }

        $validLinkId = null;
        if ($attr['link_id'] !== null && MarketingLink::query()->whereKey($attr['link_id'])->exists()) {
            $validLinkId = $attr['link_id'];
        }

        $user->forceFill([
            'marketing_link_id' => $validLinkId,
            'utm_source' => $attr['utm_source'],
            'utm_medium' => $attr['utm_medium'],
            'utm_campaign' => $attr['utm_campaign'],
            'utm_content' => $attr['utm_content'],
            'attributed_at' => now(),
        ])->save();
    }

    public function detectDirectUtm(Request $request): ?array
    {
        $source = $this->cleanToken($request->query('utm_source'), 60);
        $medium = $this->cleanToken($request->query('utm_medium'), 60);
        $campaign = $this->cleanToken($request->query('utm_campaign'), 100);
        $content = $this->cleanToken($request->query('utm_content'), 100);

        if ($source === null && $campaign === null) {
            if ($request->filled('fbclid')) {
                $source = 'meta_ads';
                $medium = $medium ?? 'paid_social';
                $campaign = $campaign ?? 'fbclid_auto';
            } elseif ($request->filled('ttclid')) {
                $source = 'tiktok_ads';
                $medium = $medium ?? 'paid_social';
                $campaign = $campaign ?? 'ttclid_auto';
            } elseif ($request->filled('gclid')) {
                $source = 'google_ads';
                $medium = $medium ?? 'cpc';
                $campaign = $campaign ?? 'gclid_auto';
            } else {
                return null;
            }
        }

        return [
            'utm_source' => $source,
            'utm_medium' => $medium,
            'utm_campaign' => $campaign,
            'utm_content' => $content,
        ];
    }

    private function cleanToken(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        return Str::limit($trimmed, $maxLength, '');
    }
}
