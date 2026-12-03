<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'business_profile_id',
        'name',
        'category',
        'photo_path',
        'offline_price_idr',
        'cached_hpp_idr',
        'is_boncos',
        'is_active',
        'is_sample',
    ];

    protected function casts(): array
    {
        return [
            'offline_price_idr' => 'integer',
            'cached_hpp_idr' => 'integer',
            'is_boncos' => 'boolean',
            'is_active' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function hppItems(): HasMany
    {
        return $this->hasMany(ProductHppItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function priceCalculations(): HasMany
    {
        return $this->hasMany(PriceCalculation::class);
    }

    public function dailySales(): HasMany
    {
        return $this->hasMany(DailySale::class);
    }

    public function offlineProfitIdr(): int
    {
        return $this->offline_price_idr - $this->cached_hpp_idr;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? '/storage/'.ltrim($this->photo_path, '/') : null;
    }
}
