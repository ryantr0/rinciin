<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'user_id',
        'invoice_code',
        'plan_code',
        'amount_idr',
        'duration_days',
        'payment_method',
        'gateway_provider',
        'gateway_reference',
        'qris_payload',
        'qris_expires_at',
        'status',
        'user_claimed_paid_at',
        'paid_at',
        'expires_at',
        'verified_by_admin_id',
        'verification_note',
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'duration_days' => 'integer',
            'status' => SubscriptionStatus::class,
            'qris_expires_at' => 'datetime',
            'user_claimed_paid_at' => 'datetime',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by_admin_id');
    }

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(PaymentWebhookLog::class);
    }

    public function isQrisExpired(): bool
    {
        return $this->status === SubscriptionStatus::Pending
            && $this->qris_expires_at !== null
            && $this->qris_expires_at->isPast()
            && $this->user_claimed_paid_at === null;
    }
}
