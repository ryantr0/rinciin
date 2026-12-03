<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashflowUnit extends Model
{
    protected $fillable = [
        'name',
        'is_core',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_core' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
