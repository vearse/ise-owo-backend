<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobSosAlert extends Model
{
    /** Implicit route binding for `/admin/sos/{job_sos_alert}` uses UUID, not id. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $fillable = [
        'uuid',
        'job_id',
        'raised_by_user_id',
        'role',
        'started_at',
        'ended_at',
        'last_latitude',
        'last_longitude',
        'last_accuracy',
        'admin_notes',
        'acknowledged_at',
        'acknowledged_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'last_latitude' => 'decimal:7',
            'last_longitude' => 'decimal:7',
            'last_accuracy' => 'decimal:4',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function raisedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by_user_id');
    }

    public function acknowledgedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'acknowledged_by_admin_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(JobSosLocation::class)->orderByDesc('recorded_at');
    }

    public function isOpen(): bool
    {
        return $this->ended_at === null;
    }
}
