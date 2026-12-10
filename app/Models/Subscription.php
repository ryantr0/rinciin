<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Services\Billing\Mayar\MayarPaymentChannels;
use App\Services\Billing\Mayar\MayarPaymentDetailParser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'user_id',
        'invoice_code',
        'plan_code',
        'promo_code_id',
        'amount_idr',
        'discount_idr',
        'duration_days',
        'payment_method',
        'gateway_provider',
        'gateway_reference',
        'gateway_transaction_id',
        'qris_payload',
        'payment_detail_json',
        'qris_expires_at',
        'expires_grace_until',
        'last_checked_at',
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
            'discount_idr' => 'integer',
            'duration_days' => 'integer',
            'status' => SubscriptionStatus::class,
            'payment_detail_json' => 'array',
            'qris_expires_at' => 'datetime',
            'expires_grace_until' => 'datetime',
            'last_checked_at' => 'datetime',
            'user_claimed_paid_at' => 'datetime',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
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

    public function isWithinReconcileGrace(): bool
    {
        return $this->status === SubscriptionStatus::Pending
            && $this->expires_grace_until !== null
            && $this->expires_grace_until->isFuture();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function parsedPaymentDetail(): ?array
    {
        return MayarPaymentDetailParser::readStored($this->payment_detail_json);
    }

    public function channelLabel(): string
    {
        return MayarPaymentChannels::labelFor($this->payment_method);
    }
}
