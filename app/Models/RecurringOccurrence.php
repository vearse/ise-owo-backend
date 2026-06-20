<?php

namespace App\Models;

use App\Enums\RecurringOccurrenceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringOccurrence extends Model
{
    protected $fillable = [
        'recurring_plan_id',
        'billing_period_id',
        'job_id',
        'scheduled_for',
        'status',
        'notification_sent_at',
        'confirmed_at',
        'auto_confirmed',
        'artisan_marked_complete_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'date',
            'status' => RecurringOccurrenceStatus::class,
            'notification_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'auto_confirmed' => 'boolean',
            'artisan_marked_complete_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(RecurringPlan::class, 'recurring_plan_id');
    }

    public function billingPeriod(): BelongsTo
    {
        return $this->belongsTo(RecurringBillingPeriod::class, 'billing_period_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
