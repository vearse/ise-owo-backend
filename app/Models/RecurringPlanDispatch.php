<?php

namespace App\Models;

use App\Enums\RecurringPlanDispatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringPlanDispatch extends Model
{
    protected $fillable = [
        'recurring_plan_id',
        'artisan_id',
        'status',
        'sent_at',
        'expires_at',
        'responded_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => RecurringPlanDispatchStatus::class,
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(RecurringPlan::class, 'recurring_plan_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function isOpen(): bool
    {
        return $this->status === RecurringPlanDispatchStatus::Sent
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
