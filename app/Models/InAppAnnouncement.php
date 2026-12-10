<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InAppAnnouncement extends Model
{
    protected $fillable = [
        'title',
        'body',
        'tone',
        'target_plan',
        'cta_label',
        'cta_url',
        'is_active',
        'starts_at',
        'ends_at',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public static function currentForPlan(string $planCode): ?self
    {
        return self::query()
            ->where('is_active', true)
            ->whereIn('target_plan', ['all', $planCode])
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderByDesc('id')
            ->first();
    }
}
