<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusIncident extends Model
{
    protected $fillable = [
        'component_key',
        'title',
        'status',
        'impact',
        'updates_json',
        'resolved_at',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'updates_json' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    /**
     * @return array<string, string>
     */
    public static function componentLabels(): array
    {
        return [
            'webapp' => 'Aplikasi Web Rinciin',
            'calculator' => 'Mesin Hitung 4 Platform',
            'payment_qris' => 'Pembayaran QRIS / Mayar',
            'whatsapp_gateway' => 'WhatsApp Gateway VexaHost',
        ];
    }
}
