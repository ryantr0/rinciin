<?php

namespace App\Models;

use App\Models\Concerns\HasPlatformTag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailyRefund extends Model
{
    use HasPlatformTag;
    use SoftDeletes;

    protected $fillable = [
        'business_profile_id',
        'product_id',
        'sale_date',
        'sale_time',
        'item_note',
        'qty',
        'customer_name',
        'order_number',
        'order_group_key',
        'platform_code',
        'manual_refund_idr',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'qty' => 'integer',
            'manual_refund_idr' => 'integer',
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
