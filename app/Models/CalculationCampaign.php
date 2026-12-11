<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationCampaign extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'calculation_id',
        'campaign_id',
        'label_snapshot',
        'deduction_idr',
        'is_custom',
        'custom_rate_percent',
    ];

    protected function casts(): array
    {
        return [
            'deduction_idr' => 'integer',
            'is_custom' => 'boolean',
            'custom_rate_percent' => 'integer',
        ];
    }

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(PriceCalculation::class, 'calculation_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
