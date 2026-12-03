<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'business_name_optional',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function priceCalculations(): HasMany
    {
        return $this->hasMany(PriceCalculation::class);
    }

    public function dailySales(): HasMany
    {
        return $this->hasMany(DailySale::class);
    }

    public function dailyRefunds(): HasMany
    {
        return $this->hasMany(DailyRefund::class);
    }

    public function cashflowDays(): HasMany
    {
        return $this->hasMany(CashflowDay::class);
    }

    public function cashflowEntries(): HasMany
    {
        return $this->hasMany(CashflowEntry::class);
    }
}
