<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingLinkClick extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'marketing_link_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'visitor_hash',
        'is_unique_daily',
        'is_bot',
        'referrer',
        'landing_path',
        'clicked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_unique_daily' => 'boolean',
            'is_bot' => 'boolean',
            'clicked_at' => 'datetime',
        ];
    }

    public function marketingLink(): BelongsTo
    {
        return $this->belongsTo(MarketingLink::class);
    }
}
