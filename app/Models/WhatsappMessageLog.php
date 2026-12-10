<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WhatsappMessageLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'whatsapp_number',
        'message_type',
        'message_preview',
        'status',
        'gateway_message_id',
        'delivery_latency_ms',
        'error_message',
        'sent_by_admin_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_latency_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sentByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'sent_by_admin_id');
    }

    /**
     * Mencatat pesan WhatsApp keluar dari sistem maupun CRM Admin.
     *
     * @param  array{ok?: bool, message_id?: ?string, latency_ms?: ?int, error?: ?string}  $gatewayResult
     */
    public static function recordFromResult(
        string $phone62,
        string $message,
        array $gatewayResult,
        string $type = 'notification',
        ?int $userId = null,
        ?int $adminId = null
    ): self {
        return self::query()->create([
            'user_id' => $userId,
            'whatsapp_number' => $phone62,
            'message_type' => $type,
            'message_preview' => Str::limit(trim($message), 295),
            'status' => ($gatewayResult['ok'] ?? false) ? 'sent' : 'failed',
            'gateway_message_id' => $gatewayResult['message_id'] ?? null,
            'delivery_latency_ms' => $gatewayResult['latency_ms'] ?? null,
            'error_message' => isset($gatewayResult['error']) ? Str::limit((string) $gatewayResult['error'], 250) : null,
            'sent_by_admin_id' => $adminId,
            'created_at' => now(),
        ]);
    }
}
