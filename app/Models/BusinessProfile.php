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
        'category_optional',
        'phone_optional',
        'city_optional',
        'address_optional',
        'notes_optional',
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

    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class);
    }

    /**
     * Daftar kategori menu milik usaha (tanpa template Makanan/Minuman; wajib tambah kategori dulu).
     *
     * @return list<string>
     */
    public function availableCategories(): array
    {
        $custom = $this->menuCategories()->orderBy('id')->pluck('name')->all();
        $fromProducts = $this->products()->whereNotNull('category')->distinct()->pluck('category')->all();

        $merged = [];
        $seen = [];

        foreach (array_merge($custom, $fromProducts) as $cat) {
            $clean = trim((string) $cat);
            if ($clean === '') {
                continue;
            }
            $lower = mb_strtolower($clean);
            if (! isset($seen[$lower])) {
                $seen[$lower] = true;
                $merged[] = $clean;
            }
        }

        return $merged;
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
