<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentWebhookLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'subscription_id',
        'provider',
        'external_event_id',
        'signature_valid',
        'status',
        'transaction_id',
        'attempt_count',
        'last_error',
        'locked_until',
        'payload_json',
        'processed_at',
        'completed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'attempt_count' => 'integer',
            'payload_json' => 'array',
            'locked_until' => 'datetime',
            'processed_at' => 'datetime',
            'completed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
