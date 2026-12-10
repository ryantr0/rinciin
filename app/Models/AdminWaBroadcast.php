<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminWaBroadcast extends Model
{
    protected $fillable = [
        'title',
        'audience_segment',
        'message_template',
        'recipient_count',
        'sent_count',
        'failed_count',
        'status',
        'sent_by_admin_id',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'recipient_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function sentByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'sent_by_admin_id');
    }

    /**
     * @return array<string, string>
     */
    public static function audienceLabels(): array
    {
        return [
            'all' => 'Semua Merchant Aktif',
            'free_exhausted' => 'Gratis Mentok Kuota 2/2 (Prospek Hot)',
            'expiring_soon' => 'Pro Akan Berakhir (<= 3 Hari)',
            'pro' => 'Pelanggan Pro Aktif',
            'boncos' => 'Merchant Terdeteksi Alarm Boncos',
        ];
    }
}
