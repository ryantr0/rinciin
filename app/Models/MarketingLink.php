<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingLink extends Model
{
    public const CHANNELS = [
        'meta_ads' => 'Meta Ads (FB / IG)',
        'tiktok_ads' => 'TikTok Ads',
        'google_ads' => 'Google Ads',
        'instagram' => 'Instagram Organik',
        'tiktok' => 'TikTok Organik',
        'facebook' => 'Facebook / Grup',
        'youtube' => 'YouTube',
        'threads' => 'Threads',
        'whatsapp' => 'WhatsApp / Broadcast',
        'community' => 'Komunitas UMKM',
        'referral' => 'KOL / Partner',
        'other' => 'Lainnya',
    ];

    public const TARGET_PATHS = [
        '/' => 'Landing Page (/)',
        '/masuk' => 'Halaman Daftar / Masuk (/masuk)',
        '/tutorial' => 'Halaman Tutorial (/tutorial)',
        '/docs' => 'Dokumentasi (/docs)',
    ];

    protected $fillable = [
        'name',
        'slug',
        'channel',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'target_path',
        'budget_idr',
        'notes',
        'is_active',
        'clicks_count',
        'unique_clicks_count',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'budget_idr' => 'integer',
            'is_active' => 'boolean',
            'clicks_count' => 'integer',
            'unique_clicks_count' => 'integer',
        ];
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(MarketingLinkClick::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? ucfirst(str_replace('_', ' ', (string) $this->channel));
    }

    public function shortUrl(): string
    {
        return route('marketing.redirect', ['slug' => $this->slug]);
    }

    public function targetUrlWithUtm(array $extraQuery = []): string
    {
        $basePath = array_key_exists($this->target_path, self::TARGET_PATHS) ? $this->target_path : '/';
        $utm = array_filter([
            'utm_source' => $this->utm_source,
            'utm_medium' => $this->utm_medium,
            'utm_campaign' => $this->utm_campaign,
            'utm_content' => $this->utm_content,
        ], static fn ($v) => filled($v));

        $merged = array_merge($extraQuery, $utm);

        return $merged === [] ? url($basePath) : url($basePath).'?'.http_build_query($merged);
    }
}
