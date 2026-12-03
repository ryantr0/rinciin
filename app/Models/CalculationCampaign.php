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
    ];

    protected function casts(): array
    {
        return [
            'deduction_idr' => 'integer',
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
