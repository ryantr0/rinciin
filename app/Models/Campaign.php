<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    public const GROUP_MANDATORY = 'mandatory';
    public const GROUP_CO_FUNDING = 'co_funding';
    public const GROUP_MERCHANT_PROMO = 'merchant_promo';
    public const GROUP_ADS = 'ads';
    public const GROUP_OTHER = 'other';

    protected $fillable = [
        'platform_id',
        'code',
        'label',
        'description',
        'campaign_group',
        'exclusive_group',
        'is_mandatory',
        'subsidy_idr',
        'promo_rate',
        'extra_commission_rate',
        'ad_vat_rate',
        'deduct_before_commission',
        'is_separate_ad_fee',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'subsidy_idr' => 'integer',
            'promo_rate' => 'float',
            'extra_commission_rate' => 'float',
            'ad_vat_rate' => 'float',
            'deduct_before_commission' => 'boolean',
            'is_separate_ad_fee' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function groupOptions(): array
    {
        return [
            self::GROUP_MANDATORY => 'Potongan Wajib Platform',
            self::GROUP_CO_FUNDING => 'Campaign & Subsidi Co-Funding',
            self::GROUP_MERCHANT_PROMO => 'Promo Mandiri Toko',
            self::GROUP_ADS => 'Iklan & Biaya Promosi',
            self::GROUP_OTHER => 'Lainnya',
        ];
    }

    public function groupLabel(): string
    {
        return self::groupOptions()[$this->campaign_group ?? self::GROUP_OTHER] ?? 'Lainnya';
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function calculationCampaigns(): HasMany
    {
        return $this->hasMany(CalculationCampaign::class);
    }
}
