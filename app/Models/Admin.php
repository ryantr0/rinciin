<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'appearance_mode',
        'theme_color',
        'is_active',
        'blocked_at',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'blocked_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AdminAuditLog::class);
    }

    public function isSuperadmin(): bool
    {
        return ($this->role ?? 'superadmin') === 'superadmin';
    }

    public function isBlockedOrInactive(): bool
    {
        return ! ($this->is_active ?? true) || $this->blocked_at !== null;
    }

    public function resolvedAppearanceMode(): string
    {
        return in_array($this->appearance_mode, User::APPEARANCE_MODES, true)
            ? (string) $this->appearance_mode
            : 'light';
    }

    public function resolvedThemeColor(): string
    {
        return in_array($this->theme_color, User::THEME_COLORS, true)
            ? (string) $this->theme_color
            : 'shopeefood';
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr((string) ($this->name ?: 'AD'), 0, 2));
    }
}
