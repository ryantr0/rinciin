<?php

namespace App\Enums;

enum CashflowExpenseCategory: string
{
    case Operational = 'operational';
    case CogsPurchase = 'cogs_purchase';
    case OtherIncome = 'other_income';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operasional / Gas / Lainnya',
            self::CogsPurchase => 'Belanja Bahan Baku / Stok',
            self::OtherIncome => 'Uang Masuk Tambahan',
        };
    }
}
