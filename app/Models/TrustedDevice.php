<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrustedDevice extends Model
{
    protected $fillable = [
        'user_id',
        'device_id_hash',
        'device_name',
        'platform',
        'app_version',
        'trusted_at',
        'last_used_at',
        'is_active',
        'revoked_at',
        'revoke_reason',
    ];

    protected function casts(): array
    {
        return [
            'trusted_at' => 'datetime',
            'last_used_at' => 'datetime',
            'is_active' => 'boolean',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
