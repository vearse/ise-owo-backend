<?php

namespace App\Services\Recurring;

use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Jobs\SendRecurringOccurrenceNudgeJob;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringScheduleProcessor
{
    public function __construct(
        private RecurringDateCalculator $dates,
        private RecurringPlanService $plans,
        private RecurringJobFactory $jobFactory,
        private RecurringBillingPeriodService $billing,
    ) {}

    public function run(?Carbon $today = null): void
    {
        $today = ($today ?? Carbon::today())->startOfDay();
        $this->createUpcomingOccurrences($today);
        $this->sendConfirmationNudges($today);
        $this->processOverdueConfirmations($today);
    }

    private function createUpcomingOccurrences(Carbon $today): void
    {
        RecurringPlan::query()
            ->where('status', RecurringPlanStatus::Active)
            ->chunkById(50, function ($plans) use ($today): void {
                foreach ($plans as $plan) {
                    $this->plans->ensureUpcomingOccurrence($plan);

                    $upcoming = $this->dates->upcomingDates($plan, $today, 3);
                    foreach ($upcoming as $date) {
                        $exists = RecurringOccurrence::query()
                            ->where('recurring_plan_id', $plan->id)
                            ->whereDate('scheduled_for', $date->toDateString())
                            ->exists();

                        if (! $exists) {
                            RecurringOccurrence::query()->create([
                                'recurring_plan_id' => $plan->id,
                                'scheduled_for' => $date->toDateString(),
                                'status' => RecurringOccurrenceStatus::PendingConfirmation,
                            ]);
                        }
                    }
                }
            });
    }

    private function sendConfirmationNudges(Carbon $today): void
    {
        RecurringOccurrence::query()
            ->where('status', RecurringOccurrenceStatus::PendingConfirmation)
            ->whereNull('notification_sent_at')
            ->whereHas('plan', fn ($q) => $q->where('status', RecurringPlanStatus::Active))
            ->with('plan.customer')
            ->chunkById(100, function ($occurrences) use ($today): void {
                foreach ($occurrences as $occurrence) {
                    $plan = $occurrence->plan;
                    $target = $today->copy()->addDays((int) $plan->remind_before_days);
                    if ($occurrence->scheduled_for->toDateString() !== $target->toDateString()) {
                        continue;
                    }

                    $customer = $plan->customer;
                    if ($customer instanceof User) {
                        dispatch(new SendRecurringOccurrenceNudgeJob($occurrence->id));
                    }
                    $occurrence->update(['notification_sent_at' => now()]);
                }
            });
    }

    private function processOverdueConfirmations(Carbon $today): void
    {
        $tomorrow = $today->copy()->addDay();

        RecurringOccurrence::query()
            ->where('status', RecurringOccurrenceStatus::PendingConfirmation)
            ->whereDate('scheduled_for', $tomorrow->toDateString())
            ->whereNotNull('notification_sent_at')
            ->with(['plan.customer', 'billingPeriod'])
            ->chunkById(100, function ($occurrences): void {
                foreach ($occurrences as $occurrence) {
                    $plan = $occurrence->plan;
                    $customer = $plan->customer;
                    if (! $customer instanceof User) {
                        continue;
                    }

                    $prepaidOk = $plan->billing_frequency !== RecurringBillingFrequency::PerOccurrence
                        && $this->billing->canAutoConfirmForPrepaid($occurrence->billingPeriod);

                    $canAuto = $plan->auto_confirm
                        && ($plan->billing_frequency === RecurringBillingFrequency::PerOccurrence || $prepaidOk);

                    if ($canAuto) {
                        try {
                            $this->jobFactory->confirmAndSpawnJob($occurrence, $customer, true);
                        } catch (\Throwable) {
                            $this->skipOccurrence($occurrence, $plan);
                        }
                    } else {
                        $this->skipOccurrence($occurrence, $plan);
                    }
                }
            });
    }

    private function skipOccurrence(RecurringOccurrence $occurrence, RecurringPlan $plan): void
    {
        DB::transaction(function () use ($occurrence, $plan): void {
            $occurrence->update(['status' => RecurringOccurrenceStatus::Skipped]);
            $plan->next_occurrence_date = $this->dates->advanceNextOccurrenceDate(
                $plan,
                $occurrence->scheduled_for
            );
            $plan->save();
            $this->plans->ensureUpcomingOccurrence($plan->fresh());
        });
    }
}
