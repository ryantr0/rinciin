<?php

namespace App\Models;

use App\Models\Concerns\HasPlatformTag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailySale extends Model
{
    use HasPlatformTag;
    use SoftDeletes;

    protected $fillable = [
        'business_profile_id',
        'product_id',
        'product_name_snapshot',
        'order_number',
        'order_group_key',
        'platform_code',
        'sale_date',
        'sale_time',
        'qty',
        'unit_offline_price_idr',
        'unit_hpp_idr',
        'total_omzet_idr',
        'total_profit_idr',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'qty' => 'integer',
            'unit_offline_price_idr' => 'integer',
            'unit_hpp_idr' => 'integer',
            'total_omzet_idr' => 'integer',
            'total_profit_idr' => 'integer',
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
}
