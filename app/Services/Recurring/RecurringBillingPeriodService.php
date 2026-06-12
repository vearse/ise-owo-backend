<?php

namespace App\Services\Recurring;

use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringBillingPeriodStatus;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringPlan;
use Carbon\Carbon;

class RecurringBillingPeriodService
{
    private const PREPAID_BOOKING_FEE_PERCENT = 2.0;

    public function __construct(
        private RecurringDateCalculator $dates,
    ) {}

    public function createInitialPeriodIfNeeded(RecurringPlan $plan): ?RecurringBillingPeriod
    {
        $freq = $plan->billing_frequency;
        if ($freq === RecurringBillingFrequency::PerOccurrence) {
            return null;
        }

        $start = Carbon::today();
        $end = $freq === RecurringBillingFrequency::Weekly
            ? $start->copy()->endOfWeek(Carbon::SUNDAY)
            : $start->copy()->endOfMonth();

        return $this->createPeriod($plan, $start, $end);
    }

    public function createPeriod(RecurringPlan $plan, Carbon $start, Carbon $end): RecurringBillingPeriod
    {
        $sessions = $this->dates->countOccurrencesBetween($plan, $start, $end);
        $total = round((float) $plan->agreed_price * $sessions, 2);
        $fee = round($total * self::PREPAID_BOOKING_FEE_PERCENT / 100, 2);

        return RecurringBillingPeriod::query()->create([
            'recurring_plan_id' => $plan->id,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'total_amount' => $total,
            'booking_fee' => $fee,
            'payment_status' => RecurringBillingPeriodStatus::Pending,
        ]);
    }

    public function canAutoConfirmForPrepaid(?RecurringBillingPeriod $period): bool
    {
        return $period !== null && $period->isPaid();
    }
}
