<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JobDisputeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class JobDispute extends Model
{
    protected $fillable = [
        'uuid', 'job_id', 'raised_by_user_id', 'assigned_admin_id', 'assigned_user_id',
        'status', 'category', 'title', 'description', 'resolution_summary', 'resolved_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobDisputeStatus::class,
            'resolved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JobDispute $row): void {
            if ($row->uuid === null || $row->uuid === '') {
                $row->uuid = (string) Str::uuid();
            }
        });
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function raisedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by_user_id');
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(JobDisputeNote::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeOpenOrInReview(Builder $query): void
    {
        $query->whereIn('status', [
            JobDisputeStatus::Open->value,
            JobDisputeStatus::UnderReview->value,
            JobDisputeStatus::Escalated->value,
        ]);
    }
}
