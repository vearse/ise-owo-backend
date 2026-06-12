<?php

namespace App\Services\Recurring;

use App\Enums\JobStatus;
use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringFrequency;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Models\Job;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringPlanService
{
    public function __construct(
        private RecurringDateCalculator $dates,
        private RecurringBillingPeriodService $billing,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createFromCompletedJob(User $customer, Job $job, array $payload): RecurringPlan
    {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }
        if ($job->status !== JobStatus::Completed) {
            throw ValidationException::withMessages([
                'original_job_uuid' => ['Recurring plans can only be created from completed jobs.'],
            ]);
        }

        $this->validateFrequencyPayload($payload);

        return DB::transaction(function () use ($customer, $job, $payload): RecurringPlan {
            $anchor = isset($payload['anchor_date'])
                ? Carbon::parse($payload['anchor_date'])->startOfDay()
                : ($job->completed_at
                    ? Carbon::parse($job->completed_at)->startOfDay()
                    : ($job->scheduled_date ? Carbon::parse($job->scheduled_date)->startOfDay() : Carbon::today()));

            $price = $payload['agreed_price'] ?? $job->agreed_price ?? $job->offered_price ?? 0;

            $plan = RecurringPlan::query()->create([
                'customer_id' => $customer->id,
                'original_job_id' => $job->id,
                'service_id' => $job->service_id,
                'service_category_id' => $job->service_category_id,
                'preferred_artisan_id' => $payload['preferred_artisan_id'] ?? $job->artisan_id,
                'country_id' => $job->country_id,
                'state_id' => $job->state_id,
                'lga_id' => $job->lga_id,
                'area' => $job->area,
                'street_address' => $job->street_address,
                'user_location_id' => $job->user_location_id,
                'agreed_price' => $price,
                'frequency' => $payload['frequency'],
                'days_of_week' => $this->resolveDaysOfWeek($payload),
                'biweekly_week1_days' => $payload['biweekly_week1_days'] ?? null,
                'biweekly_week2_days' => $payload['biweekly_week2_days'] ?? null,
                'day_of_month' => $payload['day_of_month'] ?? null,
                'preferred_time' => $payload['preferred_time'] ?? ($job->scheduled_time ? substr((string) $job->scheduled_time, 0, 8) : '09:00:00'),
                'remind_before_days' => (int) ($payload['remind_before_days'] ?? 2),
                'auto_confirm' => (bool) ($payload['auto_confirm'] ?? false),
                'allow_artisan_replacement' => (bool) ($payload['allow_artisan_replacement'] ?? true),
                'auto_payment' => (bool) ($payload['auto_payment'] ?? false),
                'billing_frequency' => $payload['billing_frequency'] ?? RecurringBillingFrequency::PerOccurrence->value,
                'status' => RecurringPlanStatus::Active,
                'anchor_date' => $anchor->toDateString(),
            ]);

            $plan->next_occurrence_date = $this->dates->firstOccurrenceOnOrAfter($plan, Carbon::today());
            $plan->billing_amount = $this->computeMonthlySummaryAmount($plan);
            $plan->save();

            $period = $this->billing->createInitialPeriodIfNeeded($plan);
            if ($period) {
                $plan->next_billing_date = $period->period_end->copy()->addDay();
                $plan->save();
            }

            $this->ensureUpcomingOccurrence($plan);

            return $plan->fresh(['service', 'preferredArtisan', 'originalJob']);
        });
    }

    public function pause(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        $plan->update(['status' => RecurringPlanStatus::Paused]);

        return $plan->fresh();
    }

    public function resume(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        $plan->update(['status' => RecurringPlanStatus::Active]);
        $this->ensureUpcomingOccurrence($plan);

        return $plan->fresh();
    }

    public function cancel(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        $plan->update(['status' => RecurringPlanStatus::Cancelled]);

        return $plan->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updatePlan(RecurringPlan $plan, User $customer, array $payload): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        $this->validateFrequencyPayload(array_merge([
            'frequency' => $plan->frequency->value,
            'days_of_week' => $plan->days_of_week,
            'day_of_month' => $plan->day_of_month,
        ], $payload));

        if (isset($payload['frequency']) || isset($payload['days_of_week']) || isset($payload['biweekly_week1_days'])) {
            $payload['days_of_week'] = $this->resolveDaysOfWeek(array_merge([
                'frequency' => $plan->frequency->value,
                'days_of_week' => $plan->days_of_week,
                'biweekly_week1_days' => $plan->biweekly_week1_days,
                'biweekly_week2_days' => $plan->biweekly_week2_days,
            ], $payload));
        }

        $plan->fill(array_intersect_key($payload, array_flip([
            'agreed_price', 'frequency', 'days_of_week', 'biweekly_week1_days', 'biweekly_week2_days',
            'day_of_month', 'preferred_time', 'remind_before_days', 'auto_confirm',
            'allow_artisan_replacement', 'auto_payment', 'billing_frequency', 'anchor_date',
        ])));

        $plan->next_occurrence_date = $this->dates->firstOccurrenceOnOrAfter($plan, Carbon::today());
        $plan->billing_amount = $this->computeMonthlySummaryAmount($plan);
        $plan->save();

        return $plan->fresh();
    }

    public function computeMonthlySummaryAmount(RecurringPlan $plan): float
    {
        $start = Carbon::today()->startOfMonth();
        $end = Carbon::today()->endOfMonth();
        $sessions = $this->dates->countOccurrencesBetween($plan, $start, $end);

        return round((float) $plan->agreed_price * $sessions, 2);
    }

    public function ensureUpcomingOccurrence(RecurringPlan $plan): void
    {
        if (! $plan->isActive()) {
            return;
        }

        $next = $plan->next_occurrence_date
            ? Carbon::parse($plan->next_occurrence_date)
            : $this->dates->firstOccurrenceOnOrAfter($plan, Carbon::today());

        if ($next === null) {
            return;
        }

        $exists = RecurringOccurrence::query()
            ->where('recurring_plan_id', $plan->id)
            ->whereDate('scheduled_for', $next->toDateString())
            ->exists();

        if (! $exists) {
            RecurringOccurrence::query()->create([
                'recurring_plan_id' => $plan->id,
                'scheduled_for' => $next->toDateString(),
                'status' => RecurringOccurrenceStatus::PendingConfirmation,
            ]);
        }

        if (! $plan->next_occurrence_date) {
            $plan->update(['next_occurrence_date' => $next->toDateString()]);
        }
    }

    public function skipOccurrence(RecurringOccurrence $occurrence, User $customer): RecurringOccurrence
    {
        $occurrence->loadMissing('plan');
        $this->assertOwner($occurrence->plan, $customer);

        if ($occurrence->status !== RecurringOccurrenceStatus::PendingConfirmation) {
            abort(422, 'Only pending occurrences can be skipped.');
        }

        $occurrence->update(['status' => RecurringOccurrenceStatus::Skipped]);
        $plan = $occurrence->plan;
        $plan->next_occurrence_date = $this->dates->advanceNextOccurrenceDate($plan, $occurrence->scheduled_for);
        $plan->save();
        $this->ensureUpcomingOccurrence($plan->fresh());

        return $occurrence->fresh();
    }

    private function assertOwner(RecurringPlan $plan, User $customer): void
    {
        if ((int) $plan->customer_id !== (int) $customer->id) {
            abort(403);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    /**
     * @param  array<string, mixed>  $payload
     * @return list<int>|null
     */
    private function resolveDaysOfWeek(array $payload): ?array
    {
        $frequency = RecurringFrequency::tryFrom((string) ($payload['frequency'] ?? ''));
        if ($frequency === RecurringFrequency::Biweekly) {
            $week1 = $this->normalizedDayList($payload['biweekly_week1_days'] ?? $payload['days_of_week'] ?? []);
            $week2 = $this->normalizedDayList($payload['biweekly_week2_days'] ?? []);

            return array_values(array_unique(array_merge($week1, $week2)));
        }

        $days = $payload['days_of_week'] ?? null;

        return is_array($days) ? $this->normalizedDayList($days) : null;
    }

    /**
     * @param  array<int>  $days
     * @return list<int>
     */
    private function normalizedDayList(array $days): array
    {
        $out = [];
        foreach ($days as $d) {
            $n = (int) $d;
            if ($n >= 1 && $n <= 7) {
                $out[] = $n;
            }
        }
        sort($out);

        return array_values(array_unique($out));
    }

    private function validateFrequencyPayload(array $payload): void
    {
        $frequency = RecurringFrequency::tryFrom((string) ($payload['frequency'] ?? ''));
        if ($frequency === null) {
            throw ValidationException::withMessages(['frequency' => ['Invalid frequency.']]);
        }

        if ($frequency === RecurringFrequency::Weekly) {
            $days = $payload['days_of_week'] ?? [];
            if (! is_array($days) || count($days) < 1) {
                throw ValidationException::withMessages(['days_of_week' => ['Select at least one day.']]);
            }
        }

        if ($frequency === RecurringFrequency::Biweekly) {
            $week1 = $payload['biweekly_week1_days'] ?? $payload['days_of_week'] ?? [];
            $week2 = $payload['biweekly_week2_days'] ?? [];
            if ((! is_array($week1) || count($week1) < 1) && (! is_array($week2) || count($week2) < 1)) {
                throw ValidationException::withMessages([
                    'biweekly_week1_days' => ['Select at least one day in week 1 or week 2.'],
                ]);
            }
        }

        if ($frequency === RecurringFrequency::Monthly) {
            $dom = (int) ($payload['day_of_month'] ?? 0);
            if ($dom < 1 || $dom > 28) {
                throw ValidationException::withMessages(['day_of_month' => ['Pick a day between 1 and 28.']]);
            }
        }

        $remind = (int) ($payload['remind_before_days'] ?? 2);
        if ($remind < 1 || $remind > 3) {
            throw ValidationException::withMessages(['remind_before_days' => ['Must be 1, 2, or 3 days.']]);
        }
    }
}
