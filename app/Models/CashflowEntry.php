<?php

namespace App\Models;

use App\Enums\CashflowEntryType;
use App\Enums\CashflowExpenseCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashflowEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'business_profile_id',
        'cash_date',
        'entry_type',
        'expense_category',
        'platform_code',
        'description',
        'qty',
        'unit_name',
        'is_custom_unit',
        'amount_idr',
    ];

    /**
     * Daftar platform resmi untuk tagging transaksi Arus Kas.
     *
     * @return array<string, array{code: string, name: string, logo: string}>
     */
    public static function platformOptions(): array
    {
        return [
            'offline' => [
                'code' => 'offline',
                'name' => 'Offline / Warung',
                'logo' => '/images/platforms/warung_icon.svg',
            ],
            'shopeefood' => [
                'code' => 'shopeefood',
                'name' => 'ShopeeFood',
                'logo' => '/images/platforms/shopeefood_icon.svg',
            ],
            'grabfood' => [
                'code' => 'grabfood',
                'name' => 'GrabFood',
                'logo' => '/images/platforms/grabfood_green.png',
            ],
            'gofood' => [
                'code' => 'gofood',
                'name' => 'GoFood',
                'logo' => '/images/platforms/gofood_icon.svg',
            ],
            'maxim' => [
                'code' => 'maxim',
                'name' => 'Maxim Food',
                'logo' => '/images/platforms/maxim_badge.png',
            ],
            'umum' => [
                'code' => 'umum',
                'name' => 'Umum / Lainnya',
                'logo' => '/images/platforms/warung_icon.svg',
            ],
        ];
    }

    public function platformLabel(): string
    {
        $code = $this->platform_code ?: 'offline';

        return self::platformOptions()[$code]['name'] ?? 'Offline / Warung';
    }

    public function platformLogo(): string
    {
        $code = $this->platform_code ?: 'offline';

        return self::platformOptions()[$code]['logo'] ?? '/images/platforms/warung_icon.svg';
    }

    protected function casts(): array
    {
        return [
            'cash_date' => 'date',
            'entry_type' => CashflowEntryType::class,
            'expense_category' => CashflowExpenseCategory::class,
            'qty' => 'float',
            'is_custom_unit' => 'boolean',
            'amount_idr' => 'integer',
        ];
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function formattedQty(): string
    {
        $qty = $this->qty;
        return fmod($qty, 1.0) === 0.0
            ? number_format($qty, 0, ',', '.')
            : rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
    }
}
