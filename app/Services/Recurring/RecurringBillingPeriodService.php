<?php

namespace App\Services\Recurring;

use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringBillingPeriodStatus;
use App\Enums\RecurringPlanStatus;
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

    /**
     * Create the next billing period for active plans that already have periods
     * and whose next_billing_date is due (or missing).
     */
    public function ensureUpcomingPeriodsForActivePlans(): int
    {
        $created = 0;
        $today = Carbon::today();

        RecurringPlan::query()
            ->where('status', RecurringPlanStatus::Active)
            ->whereIn('billing_frequency', [
                RecurringBillingFrequency::Weekly->value,
                RecurringBillingFrequency::Monthly->value,
            ])
            ->chunkById(50, function ($plans) use (&$created, $today): void {
                foreach ($plans as $plan) {
                    if ($this->ensureNextPeriod($plan, $today)) {
                        ++$created;
                    }
                }
            });

        return $created;
    }

    public function ensureNextPeriod(RecurringPlan $plan, ?Carbon $today = null): bool
    {
        $today ??= Carbon::today();
        $freq = $plan->billing_frequency;
        if ($freq === RecurringBillingFrequency::PerOccurrence) {
            return false;
        }

        $latest = RecurringBillingPeriod::query()
            ->where('recurring_plan_id', $plan->id)
            ->orderByDesc('period_end')
            ->first();

        if (! $latest) {
            $period = $this->createInitialPeriodIfNeeded($plan);
            if ($period) {
                $plan->next_billing_date = $period->period_end->copy()->addDay();
                $plan->save();

                return true;
            }

            return false;
        }

        $nextStart = $plan->next_billing_date
            ? Carbon::parse($plan->next_billing_date)->startOfDay()
            : Carbon::parse($latest->period_end)->addDay()->startOfDay();

        if ($nextStart->gt($today)) {
            return false;
        }

        $exists = RecurringBillingPeriod::query()
            ->where('recurring_plan_id', $plan->id)
            ->whereDate('period_start', $nextStart->toDateString())
            ->exists();

        if ($exists) {
            $plan->next_billing_date = $this->periodEndFor($freq, $nextStart)->addDay();
            $plan->save();

            return false;
        }

        $end = $this->periodEndFor($freq, $nextStart);
        $this->createPeriod($plan, $nextStart, $end);
        $plan->next_billing_date = $end->copy()->addDay();
        $plan->save();

        return true;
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

    private function periodEndFor(RecurringBillingFrequency $freq, Carbon $start): Carbon
    {
        return $freq === RecurringBillingFrequency::Weekly
            ? $start->copy()->addWeek()->subDay()
            : $start->copy()->addMonthNoOverflow()->subDay();
    }
}
