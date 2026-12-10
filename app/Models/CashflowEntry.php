<?php

namespace App\Models;

use App\Enums\CashflowEntryType;
use App\Enums\CashflowExpenseCategory;
use App\Models\Concerns\HasPlatformTag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashflowEntry extends Model
{
    use HasPlatformTag;
    use SoftDeletes;

    protected $fillable = [
        'business_profile_id',
        'cash_date',
        'transacted_time',
        'entry_type',
        'expense_category',
        'platform_code',
        'description',
        'notes',
        'qty',
        'unit_name',
        'is_custom_unit',
        'amount_idr',
    ];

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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function formattedQty(): string
    {
        if ($this->qty === null || (float) $this->qty <= 0) {
            return '';
        }

        $val = (float) $this->qty;
        if (abs($val - round($val)) < 0.00001) {
            return number_format($val, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
    }

    public function formattedQuantityWithUnit(): ?string
    {
        $qtyText = $this->formattedQty();
        $unit = trim((string) ($this->unit_name ?? ''));

        if ($qtyText === '' && $unit === '') {
            return null;
        }

        if ($qtyText === '') {
            return $unit;
        }

        return trim($qtyText . ($unit !== '' ? ' ' . $unit : ''));
    }
}
