<?php

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const APPEARANCE_MODES = ['light', 'dark'];

    public const THEME_COLORS = ['shopeefood', 'gofood', 'grabfood', 'maximfood'];

    public const SECURITY_MODES = ['none', 'pin', 'password', 'otp'];

    public const ACQUISITION_SOURCES = [
        'instagram',
        'tiktok',
        'threads',
        'x_twitter',
        'facebook',
        'youtube',
        'google_search',
        'referral_friend',
        'community',
        'webinar_event',
        'other',
    ];

    /**
     * @return array<string, string>
     */
    public static function acquisitionSourceLabels(): array
    {
        return [
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
            'threads' => 'Threads',
            'x_twitter' => 'X / Twitter',
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'google_search' => 'Pencarian Google',
            'referral_friend' => 'Rekomendasi Teman / Kolega',
            'community' => 'Komunitas / Grup Bisnis',
            'webinar_event' => 'Webinar / Event',
            'other' => 'Lainnya',
        ];
    }

    public function acquisitionSourceLabel(): string
    {
        if (! $this->acquisition_source) {
            return 'Belum dicatat';
        }

        $label = self::acquisitionSourceLabels()[$this->acquisition_source] ?? (string) $this->acquisition_source;
        if ($this->acquisition_source === 'other' && filled($this->acquisition_source_other)) {
            return $label.' ('.$this->acquisition_source_other.')';
        }

        return $label;
    }

    public const PLAN_TIER_FREE = 'free';
    public const PLAN_TIER_PRO = 'pro';
    public const PLAN_TIER_PRO_PLUS = 'pro_plus';
    public const PLAN_TIER_PRO_MAX = 'pro_max';

    public const PAID_PLAN_TIERS = [
        self::PLAN_TIER_PRO,
        self::PLAN_TIER_PRO_PLUS,
        self::PLAN_TIER_PRO_MAX,
    ];

    protected $fillable = [
        'whatsapp_number',
        'full_name_optional',
        'email_optional',
        'avatar_path',
        'whatsapp_verified_at',
        'free_calc_used',
        'free_hpp_used',
        'free_sales_used',
        'free_cashflow_used',
        'plan_status',
        'plan_tier',
        'trial_unlock_tier',
        'trial_unlock_ends_at',
        'upgrade_offer_starts_at',
        'upgrade_offer_ends_at',
        'upgrade_offer_consumed_at',
        'has_used_full_trial',
        'has_completed_first_cycle',
        'appearance_mode',
        'theme_color',
        'security_mode',
        'pin_hash',
        'password_hash',
        'pro_expires_at',
        'last_login_at',
        'last_active_at',
        'blocked_at',
        'blocked_reason',
        'blocked_by_admin_id',
        'is_partner',
        'partner_note',
        'deletion_requested_at',
        'anonymized_at',
        'acquisition_source',
        'acquisition_source_other',
        'marketing_link_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'attributed_at',
    ];

    protected $hidden = [
        'remember_token',
        'pin_hash',
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_verified_at' => 'datetime',
            'pro_expires_at' => 'datetime',
            'attributed_at' => 'datetime',
            'trial_unlock_ends_at' => 'datetime',
            'upgrade_offer_starts_at' => 'datetime',
            'upgrade_offer_ends_at' => 'datetime',
            'upgrade_offer_consumed_at' => 'datetime',
            'has_used_full_trial' => 'boolean',
            'has_completed_first_cycle' => 'boolean',
            'last_login_at' => 'datetime',
            'last_active_at' => 'datetime',
            'blocked_at' => 'datetime',
            'is_partner' => 'boolean',
            'deletion_requested_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'free_calc_used' => 'integer',
            'free_hpp_used' => 'integer',
            'free_sales_used' => 'integer',
            'free_cashflow_used' => 'integer',
            'plan_status' => PlanStatus::class,
        ];
    }

    public function marketingLink(): BelongsTo
    {
        return $this->belongsTo(MarketingLink::class);
    }

    public function businessProfiles(): HasMany
    {
        return $this->hasMany(BusinessProfile::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, BusinessProfile>
     */
    public function orderedBusinessProfiles(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->businessProfiles()->orderByDesc('is_default')->orderBy('id')->get();
    }

    public function ownsBusinessProfileId(int $businessProfileId): bool
    {
        return $this->businessProfiles()->where('id', $businessProfileId)->exists();
    }

    public function resolveOwnedBusinessProfile(?int $businessProfileId, BusinessProfile $fallback): BusinessProfile
    {
        if (! $businessProfileId || $businessProfileId === $fallback->id) {
            return $fallback;
        }

        $target = $this->businessProfiles()->find($businessProfileId);
        abort_if(! $target, 403);

        return $target;
    }

    /**
     * Resolve tab toko aktif ('all' untuk gabungan semua toko milik user atau 1 cabang tertentu).
     *
     * @return array{
     *     stores: \Illuminate\Database\Eloquent\Collection<int, BusinessProfile>,
     *     selected_toko: string,
     *     target_store: BusinessProfile,
     *     scope: BusinessProfile|\Illuminate\Database\Eloquent\Collection<int, BusinessProfile>,
     *     is_all: bool,
     * }
     */
    public function resolveStoreScope(?string $rawToko, BusinessProfile $fallback): array
    {
        $stores = $this->orderedBusinessProfiles();
        if ($stores->isEmpty()) {
            $stores = new \Illuminate\Database\Eloquent\Collection([$fallback]);
        }

        if ($stores->count() <= 1) {
            $only = $stores->first() ?? $fallback;
            $raw = trim((string) $rawToko);

            return [
                'stores' => $stores,
                'selected_toko' => $raw === (string) $only->id ? (string) $only->id : 'all',
                'target_store' => $only,
                'scope' => $only,
                'is_all' => $raw !== (string) $only->id,
            ];
        }

        $raw = trim((string) $rawToko);
        if ($raw !== '' && $raw !== 'all' && ctype_digit($raw)) {
            $matched = $stores->firstWhere('id', (int) $raw);
            if ($matched) {
                return [
                    'stores' => $stores,
                    'selected_toko' => (string) $matched->id,
                    'target_store' => $matched,
                    'scope' => $matched,
                    'is_all' => false,
                ];
            }
        }

        $defaultStore = $stores->firstWhere('id', $fallback->id) ?? $stores->first();

        return [
            'stores' => $stores,
            'selected_toko' => 'all',
            'target_store' => $defaultStore,
            'scope' => $stores,
            'is_all' => true,
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function dataDeletionRequests(): HasMany
    {
        return $this->hasMany(DataDeletionRequest::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(CustomerTag::class, 'customer_tag_assignments', 'user_id', 'customer_tag_id')
            ->withPivot('assigned_by_admin_id', 'created_at');
    }

    public function customerNotes(): HasMany
    {
        return $this->hasMany(CustomerNote::class)->orderByDesc('is_pinned')->orderByDesc('id');
    }

    public function whatsappMessageLogs(): HasMany
    {
        return $this->hasMany(WhatsappMessageLog::class)->orderByDesc('id');
    }

    public function blockedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'blocked_by_admin_id');
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function maxFreeQuotaUsed(): int
    {
        return max(
            (int) $this->free_calc_used,
            (int) $this->free_hpp_used,
            (int) $this->free_sales_used,
            (int) $this->free_cashflow_used
        );
    }

    public function isQuotaExhausted(int $limit = 2): bool
    {
        return ! $this->isProActive() && $this->maxFreeQuotaUsed() >= $limit;
    }

    public function isProActive(): bool
    {
        if ($this->plan_status !== PlanStatus::Pro) {
            return false;
        }

        return $this->pro_expires_at === null || $this->pro_expires_at->isFuture();
    }

    public function resolvedPlanTier(): string
    {
        if (! $this->isProActive()) {
            return self::PLAN_TIER_FREE;
        }

        $tier = (string) ($this->plan_tier ?? '');
        if (in_array($tier, self::PAID_PLAN_TIERS, true)) {
            return $tier;
        }

        // Akun Pro eksisting / legacy sebelum skema 3 tier tetap memperoleh akses penuh (grandfathered).
        return self::PLAN_TIER_PRO_MAX;
    }

    public function isTrialUnlockActive(): bool
    {
        return $this->isProActive()
            && $this->trial_unlock_ends_at !== null
            && $this->trial_unlock_ends_at->isFuture();
    }

    public function effectivePlanTier(): string
    {
        if ($this->isTrialUnlockActive()) {
            $trialTier = (string) ($this->trial_unlock_tier ?? '');

            return in_array($trialTier, self::PAID_PLAN_TIERS, true)
                ? $trialTier
                : self::PLAN_TIER_PRO_MAX;
        }

        return $this->resolvedPlanTier();
    }

    public function isUpgradeOfferWindowActive(): bool
    {
        if (! $this->isProActive() || $this->upgrade_offer_consumed_at !== null) {
            return false;
        }

        if ($this->upgrade_offer_starts_at === null || $this->upgrade_offer_ends_at === null) {
            return false;
        }

        return now()->greaterThanOrEqualTo($this->upgrade_offer_starts_at)
            && now()->lessThanOrEqualTo($this->upgrade_offer_ends_at);
    }

    public function planTierLabel(?string $tier = null): string
    {
        return match ($tier ?? $this->resolvedPlanTier()) {
            self::PLAN_TIER_PRO => 'Pro',
            self::PLAN_TIER_PRO_PLUS => 'Pro+',
            self::PLAN_TIER_PRO_MAX => 'Pro Max',
            default => 'Gratis',
        };
    }

    public function resolvedAppearanceMode(): string
    {
        return in_array($this->appearance_mode, self::APPEARANCE_MODES, true)
            ? (string) $this->appearance_mode
            : 'light';
    }

    public function resolvedThemeColor(): string
    {
        return in_array($this->theme_color, self::THEME_COLORS, true)
            ? (string) $this->theme_color
            : 'shopeefood';
    }

    public function hasPin(): bool
    {
        return ! empty($this->pin_hash);
    }

    public function hasPassword(): bool
    {
        return ! empty($this->password_hash);
    }

    public function resolvedSecurityMode(bool $waConfigured = true): string
    {
        $mode = in_array($this->security_mode, self::SECURITY_MODES, true)
            ? (string) $this->security_mode
            : 'none';

        return match ($mode) {
            'pin' => $this->hasPin() ? 'pin' : 'none',
            'password' => $this->hasPassword() ? 'password' : 'none',
            'otp' => $waConfigured ? 'otp' : 'none',
            default => 'none',
        };
    }

    public function displayName(): string
    {
        if ($this->full_name_optional) {
            return $this->full_name_optional;
        }

        $firstProfile = $this->businessProfiles()->first();
        if ($firstProfile && $firstProfile->business_name_optional) {
            return $firstProfile->business_name_optional;
        }

        return $this->formattedWhatsapp();
    }

    public function initials(): string
    {
        $source = $this->full_name_optional ?: ($this->businessProfiles()->first()?->business_name_optional ?: 'RN');
        $parts = preg_split('/\s+/', trim($source)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($source, 0, 2));
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? '/storage/'.ltrim($this->avatar_path, '/') : null;
    }

    public function formattedWhatsapp(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number) ?: '';
        if (str_starts_with($digits, '62')) {
            $local = substr($digits, 2);
            return '+62 '.preg_replace('/(\d{3})(\d{4})(\d+)/', '$1-$2-$3', $local);
        }

        return '+'.$digits;
    }
}
