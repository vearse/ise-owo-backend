<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanBankAccount extends Model
{
    protected $fillable = [
        'artisan_profile_id', 'bank_name', 'bank_code', 'account_number', 'account_name',
        'is_verified', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }
}
