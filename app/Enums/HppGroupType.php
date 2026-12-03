<?php

namespace App\Enums;

enum HppGroupType: string
{
    case BahanBaku = 'bahan_baku';
    case Kemasan = 'kemasan';

    public function label(): string
    {
        return match ($this) {
            self::BahanBaku => '1. Bahan Baku',
            self::Kemasan => '2. Kemasan & Bungkus',
        };
    }
}
