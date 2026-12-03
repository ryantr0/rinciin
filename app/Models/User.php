<?php

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'whatsapp_number',
        'full_name_optional',
        'email_optional',
        'avatar_path',
        'whatsapp_verified_at',
        'free_calc_used',
        'free_hpp_used',
        'free_sales_used',
        'free_cashflow_used',
        'plan_status',
        'pro_expires_at',
        'deletion_requested_at',
        'anonymized_at',
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_verified_at' => 'datetime',
            'pro_expires_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'free_calc_used' => 'integer',
            'free_hpp_used' => 'integer',
            'free_sales_used' => 'integer',
            'free_cashflow_used' => 'integer',
            'plan_status' => PlanStatus::class,
        ];
    }

    public function businessProfiles(): HasMany
    {
        return $this->hasMany(BusinessProfile::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function dataDeletionRequests(): HasMany
    {
        return $this->hasMany(DataDeletionRequest::class);
    }

    public function isProActive(): bool
    {
        if ($this->plan_status !== PlanStatus::Pro) {
            return false;
        }

        return $this->pro_expires_at === null || $this->pro_expires_at->isFuture();
    }

    public function displayName(): string
    {
        if ($this->full_name_optional) {
            return $this->full_name_optional;
        }

        $firstProfile = $this->businessProfiles()->first();
        if ($firstProfile && $firstProfile->business_name_optional) {
            return $firstProfile->business_name_optional;
        }

        return $this->formattedWhatsapp();
    }

    public function initials(): string
    {
        $source = $this->full_name_optional ?: ($this->businessProfiles()->first()?->business_name_optional ?: 'RN');
        $parts = preg_split('/\s+/', trim($source)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($source, 0, 2));
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? '/storage/'.ltrim($this->avatar_path, '/') : null;
    }

    public function formattedWhatsapp(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number) ?: '';
        if (str_starts_with($digits, '62')) {
            $local = substr($digits, 2);
            return '+62 '.preg_replace('/(\d{3})(\d{4})(\d+)/', '$1-$2-$3', $local);
        }

        return '+'.$digits;
    }
}
