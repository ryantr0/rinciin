<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashflowDay extends Model
{
    protected $fillable = [
        'business_profile_id',
        'cash_date',
        'opening_balance_idr',
        'is_opening_manual_override',
    ];

    protected function casts(): array
    {
        return [
            'cash_date' => 'date',
            'opening_balance_idr' => 'integer',
            'is_opening_manual_override' => 'boolean',
        ];
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }
}
