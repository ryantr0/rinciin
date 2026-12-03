<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceCalculation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'business_profile_id',
        'product_id',
        'platform_id',
        'product_name_snapshot',
        'offline_price_snapshot_idr',
        'hpp_snapshot_idr',
        'recommended_price_idr',
        'platform_cut_idr',
        'campaign_cut_idr',
        'net_payout_idr',
        'net_profit_idr',
        'is_loss_alert',
        'is_demo_unlock',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'offline_price_snapshot_idr' => 'integer',
            'hpp_snapshot_idr' => 'integer',
            'recommended_price_idr' => 'integer',
            'platform_cut_idr' => 'integer',
            'campaign_cut_idr' => 'integer',
            'net_payout_idr' => 'integer',
            'net_profit_idr' => 'integer',
            'is_loss_alert' => 'boolean',
            'is_demo_unlock' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function calculationCampaigns(): HasMany
    {
        return $this->hasMany(CalculationCampaign::class, 'calculation_id');
    }
}
