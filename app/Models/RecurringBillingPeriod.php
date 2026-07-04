<?php

namespace App\Models;

use App\Enums\RecurringBillingPeriodStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringBillingPeriod extends Model
{
    protected $fillable = [
        'recurring_plan_id',
        'period_start',
        'period_end',
        'total_amount',
        'booking_fee',
        'payment_status',
        'paystack_reference',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'total_amount' => 'decimal:2',
            'booking_fee' => 'decimal:2',
            'payment_status' => RecurringBillingPeriodStatus::class,
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(RecurringPlan::class, 'recurring_plan_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(RecurringOccurrence::class, 'billing_period_id');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === RecurringBillingPeriodStatus::Paid;
    }
}
