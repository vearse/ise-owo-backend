<?php

namespace App\Models;

use App\Enums\StrikeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanStrike extends Model
{
    protected $fillable = [
        'artisan_profile_id',
        'job_id',
        'reason_code',
        'description',
        'suspension_hours',
        'suspended_until',
        'issued_by_type',
        'issued_by_id',
        'status',
        'cleared_by_id',
        'cleared_at',
        'clear_reason',
    ];

    protected function casts(): array
    {
        return [
            'suspension_hours' => 'decimal:1',
            'suspended_until' => 'datetime',
            'status' => StrikeStatus::class,
            'cleared_at' => 'datetime',
        ];
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }

    public function clearedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'cleared_by_id');
    }
}
