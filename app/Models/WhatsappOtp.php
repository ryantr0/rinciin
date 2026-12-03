<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappOtp extends Model
{
    protected $fillable = [
        'whatsapp_number',
        'code_hash',
        'status',
        'attempts',
        'expires_at',
        'last_sent_at',
        'verified_at',
        'gateway_provider',
        'gateway_message_id',
        'delivery_latency_ms',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
            'delivery_latency_ms' => 'integer',
        ];
    }
}
