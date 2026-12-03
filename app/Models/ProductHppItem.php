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
        'qty_amount',
        'unit_name',
        'cost_idr',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'group_type' => HppGroupType::class,
            'qty_amount' => 'float',
            'cost_idr' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function formattedQty(): ?string
    {
        if ($this->qty_amount === null || $this->qty_amount <= 0) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $this->qty_amount, 2, ',', '.'), '0'), ',');
    }

    public function unitSummary(): ?string
    {
        $qty = $this->formattedQty();
        $unit = trim((string) $this->unit_name);

        if ($qty !== null && $unit !== '') {
            return "{$qty} {$unit}";
        }

        return $qty ?? ($unit !== '' ? $unit : null);
    }
}
