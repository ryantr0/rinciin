<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CustomerTag extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'color_hex',
        'description',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'customer_tag_assignments', 'customer_tag_id', 'user_id')
            ->withPivot('assigned_by_admin_id', 'created_at');
    }
}
