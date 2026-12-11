<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomCampaignSubmission extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_REVIEWED = 'reviewed';
    public const STATUS_PROMOTED = 'promoted';
    public const STATUS_IGNORED = 'ignored';

    protected $fillable = [
        'user_id',
        'business_profile_id',
        'platform_id',
        'price_calculation_id',
        'promo_name',
        'promo_name_normalized',
        'promo_percent',
        'offline_price_idr',
        'recommended_price_idr',
        'computed_deduction_idr',
        'review_status',
        'promoted_campaign_id',
    ];

    protected function casts(): array
    {
        return [
            'promo_percent' => 'integer',
            'offline_price_idr' => 'integer',
            'recommended_price_idr' => 'integer',
            'computed_deduction_idr' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function priceCalculation(): BelongsTo
    {
        return $this->belongsTo(PriceCalculation::class);
    }

    public function promotedCampaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'promoted_campaign_id');
    }

    public static function normalizeName(string $name): string
    {
        $clean = preg_replace('/\s+/', ' ', trim(mb_strtolower($name))) ?: '';

        return mb_substr($clean, 0, 120);
    }
}
