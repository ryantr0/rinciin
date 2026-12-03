<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Platform extends Model
{
    protected $fillable = [
        'code',
        'name',
        'commission_rate',
        'fixed_fee_idr',
        'vat_on_commission_rate',
        'rounding_step_idr',
        'last_audited_at',
        'audit_note',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'float',
            'fixed_fee_idr' => 'integer',
            'vat_on_commission_rate' => 'float',
            'rounding_step_idr' => 'integer',
            'last_audited_at' => 'date',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function logoPath(): string
    {
        return match ($this->code) {
            'shopeefood' => '/images/platforms/shopeefood_icon.svg',
            'grabfood' => '/images/platforms/grabfood_green.png',
            'gofood' => '/images/platforms/gofood_icon.svg',
            'maxim' => '/images/platforms/maxim_badge.png',
            default => '/images/platforms/warung_icon.svg',
        };
    }

    public function fullLogoPath(): string
    {
        return match ($this->code) {
            'shopeefood' => '/images/platforms/shopeefood_full.svg',
            'grabfood' => '/images/platforms/grabfood_green.png',
            'gofood' => '/images/platforms/gofood_full.svg',
            'maxim' => '/images/platforms/maxim_badge.png',
            default => '/images/platforms/warung_icon.svg',
        };
    }
}
