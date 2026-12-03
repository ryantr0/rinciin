<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'key',
        'value',
        'updated_by_admin_id',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'updated_at' => 'datetime',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = Cache::remember("app_setting:{$key}", 60, fn () => self::query()->find($key));

        return $row?->value['data'] ?? $default;
    }

    public static function setValue(string $key, mixed $value, ?int $adminId = null): self
    {
        $record = self::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => ['data' => $value],
                'updated_by_admin_id' => $adminId,
                'updated_at' => now(),
            ]
        );
        Cache::forget("app_setting:{$key}");

        return $record;
    }
}
