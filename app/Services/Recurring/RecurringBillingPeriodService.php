<?php

namespace App\Services\Recurring;

use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringBillingPeriodStatus;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringPlan;
use Carbon\Carbon;

class RecurringBillingPeriodService
{
    public function __construct(
        private RecurringDateCalculator $dates,
        private RecurringBillingScheduleService $schedule,
    ) {}

    public function createInitialPeriodIfNeeded(RecurringPlan $plan): ?RecurringBillingPeriod
    {
        $freq = $plan->billing_frequency;
        if ($freq === RecurringBillingFrequency::PerOccurrence) {
            return null;
        }

        $start = $this->schedule->nextPeriodStart($freq);
        $end = $freq === RecurringBillingFrequency::Weekly
            ? $start->copy()->addWeek()->subDay()
            : $start->copy()->addMonthNoOverflow()->subDay();

        return $this->createPeriod($plan, $start, $end);
    }

    public function createPeriod(RecurringPlan $plan, Carbon $start, Carbon $end): RecurringBillingPeriod
    {
        $total = round((float) $plan->agreed_price, 2);
        $feePercent = (float) config('payments.recurring_booking_fee_percent', 2.5);
        $fee = round($total * $feePercent / 100, 2);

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
