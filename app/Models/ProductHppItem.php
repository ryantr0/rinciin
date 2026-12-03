<?php

namespace App\Models;

use App\Enums\HppGroupType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductHppItem extends Model
{
    protected $fillable = [
        'product_id',
        'group_type',
        'item_name',
        'cost_idr',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'group_type' => HppGroupType::class,
            'cost_idr' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
