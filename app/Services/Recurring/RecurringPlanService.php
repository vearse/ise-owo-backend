<?php

namespace App\Services\Recurring;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobStatus;
use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringFrequency;
use App\Enums\RecurringOccurrenceActionType;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Models\Job;
use App\Models\RecurringArtisanUnavailabilityLog;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Jobs\JobBookingService;
use App\Services\Notifications\RecurringPlanNotifier;
use App\Services\Payments\CustomerPaymentMethodService;
use App\Services\Payments\RecurringPaymentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringPlanService
{
    public function __construct(
        private RecurringDateCalculator $dates,
        private RecurringBillingPeriodService $billing,
        private RecurringPlanDispatchService $dispatch,
        private RecurringPlanNotifier $notifier,
        private RecurringOccurrenceWindowService $windows,
        private RecurringJobFactory $jobFactory,
        private JobBookingService $jobBookings,
        private AuditService $audit,
        private RecurringPaymentService $recurringPayments,
        private CustomerPaymentMethodService $paymentMethods,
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

        $autoPayment = (bool) ($payload['auto_payment'] ?? false);
        if ($autoPayment && ! $this->paymentMethods->defaultForUser($customer)) {
            throw ValidationException::withMessages([
                'auto_payment' => ['Add a card before enabling auto-payment for recurring bookings.'],
            ]);
        }

        return DB::transaction(function () use ($customer, $job, $payload, $autoPayment): RecurringPlan {
            $anchor = isset($payload['anchor_date'])
                ? Carbon::parse($payload['anchor_date'])->startOfDay()
                : ($job->completed_at
                    ? Carbon::parse($job->completed_at)->startOfDay()
                    : ($job->scheduled_date ? Carbon::parse($job->scheduled_date)->startOfDay() : Carbon::today()));

            $price = $payload['agreed_price'] ?? $job->agreed_price ?? $job->offered_price ?? 0;

            $daysOfMonth = $this->resolveDaysOfMonth($payload);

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
                'day_of_month' => $daysOfMonth[0] ?? null,
                'days_of_month' => $daysOfMonth !== [] ? $daysOfMonth : null,
                'preferred_time' => $payload['preferred_time'] ?? ($job->scheduled_time ? substr((string) $job->scheduled_time, 0, 8) : '09:00:00'),
                'remind_before_days' => (int) ($payload['remind_before_days'] ?? 2),
                'auto_confirm' => (bool) ($payload['auto_confirm'] ?? true),
                'allow_artisan_replacement' => (bool) ($payload['allow_artisan_replacement'] ?? true),
                'auto_payment' => $autoPayment,
                'billing_frequency' => $payload['billing_frequency'] ?? RecurringBillingFrequency::Weekly->value,
                'status' => RecurringPlanStatus::PendingArtisan,
                'anchor_date' => $anchor->toDateString(),
            ]);

            $plan->next_occurrence_date = $this->dates->firstOccurrenceOnOrAfter($plan, Carbon::today());
            $billingFreq = $this->resolveBillingFrequency($plan->billing_frequency);
            $plan->billing_amount = $this->computeBillingAmount($plan, $billingFreq);
            $plan->save();

            if (! $autoPayment) {
                $billingFreq = $this->resolveBillingFrequency($plan->billing_frequency);
                if ($billingFreq !== RecurringBillingFrequency::PerOccurrence) {
                    $this->recurringPayments->holdPublishFeeForPlan($plan, $customer);
                }
            }

            $notified = $this->dispatch->dispatchPlan($plan, $customer);
            if ($notified === [] && ! $plan->allow_artisan_replacement) {
                throw ValidationException::withMessages([
                    'preferred_artisan_id' => ['Preferred artisan is unavailable and replacement is disabled.'],
                ]);
            }

            $this->audit->log(
                action: 'recurring_plan.created',
                auditable: $plan,
                actor: $customer,
                metadata: ['original_job_id' => $job->id],
            );

            return $plan->fresh(['service', 'preferredArtisan', 'originalJob']);
        });
    }

    public function pause(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        if ($plan->status !== RecurringPlanStatus::Active) {
            abort(422, 'Only active plans can be paused.');
        }
        $plan->update(['status' => RecurringPlanStatus::Paused]);

        $this->audit->log(action: 'recurring_plan.paused', auditable: $plan, actor: $customer);

        return $plan->fresh();
    }

    /**
     * System pause after a failed recurring charge (wallet fee or card).
     */
    public function pauseDueToBillingFailure(RecurringPlan $plan): RecurringPlan
    {
        if ($plan->status !== RecurringPlanStatus::Active) {
            return $plan;
        }

        $plan->update([
            'status' => RecurringPlanStatus::Paused,
            'stopped_reason' => 'billing_failed',
        ]);

        $this->audit->log(
            action: 'recurring_plan.paused_billing_failed',
            auditable: $plan,
            actor: null,
            oldValues: null,
            newValues: null,
            metadata: ['reason' => 'billing_failed'],
        );

        return $plan->fresh();
    }

    public function pauseByArtisan(RecurringPlan $plan, User $artisan): RecurringPlan
    {
        if ((int) $plan->preferred_artisan_id !== (int) $artisan->id) {
            abort(403);
        }
        if ($plan->status !== RecurringPlanStatus::Active) {
            abort(422, 'Only active plans can be paused.');
        }
        $plan->update(['status' => RecurringPlanStatus::Paused]);

        $this->audit->log(action: 'recurring_plan.paused', auditable: $plan, actor: $artisan);

        return $plan->fresh();
    }

    public function resumeByArtisan(RecurringPlan $plan, User $artisan): RecurringPlan
    {
        if ((int) $plan->preferred_artisan_id !== (int) $artisan->id) {
            abort(403);
        }
        if ($plan->status !== RecurringPlanStatus::Paused) {
            abort(422, 'Plan is not paused.');
        }
        $plan->update(['status' => RecurringPlanStatus::Active]);
        $this->ensureUpcomingOccurrence($plan);
        $this->autoBookPendingOccurrencesForPlan($plan->fresh());

        $this->audit->log(action: 'recurring_plan.resumed', auditable: $plan, actor: $artisan);

        return $plan->fresh();
    }

    public function resume(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        $plan->update(['status' => RecurringPlanStatus::Active]);
        $this->ensureUpcomingOccurrence($plan);
        $this->autoBookPendingOccurrencesForPlan($plan->fresh());

        $this->audit->log(action: 'recurring_plan.resumed', auditable: $plan, actor: $customer);

        return $plan->fresh();
    }

    public function cancel(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        $plan->update([
            'status' => RecurringPlanStatus::Cancelled,
            'stop_requested_at' => null,
            'stop_request_note' => null,
        ]);

        $this->audit->log(action: 'recurring_plan.cancelled', auditable: $plan, actor: $customer);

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
            'day_of_month', 'days_of_month', 'preferred_time', 'remind_before_days', 'auto_confirm',
            'allow_artisan_replacement', 'auto_payment', 'billing_frequency', 'anchor_date',
        ])));

        if (array_key_exists('days_of_month', $payload) || array_key_exists('day_of_month', $payload)) {
            $daysOfMonth = $this->resolveDaysOfMonth(array_merge([
                'frequency' => $plan->frequency?->value ?? $payload['frequency'] ?? 'monthly',
                'day_of_month' => $plan->day_of_month,
                'days_of_month' => $plan->days_of_month,
            ], $payload));
            $plan->days_of_month = $daysOfMonth !== [] ? $daysOfMonth : null;
            $plan->day_of_month = $daysOfMonth[0] ?? null;
        }

        $plan->next_occurrence_date = $this->dates->firstOccurrenceOnOrAfter($plan, Carbon::today());
        $billingFreq = $this->resolveBillingFrequency($payload['billing_frequency'] ?? $plan->billing_frequency);
        $plan->billing_amount = $this->computeBillingAmount($plan, $billingFreq);
        $plan->save();

        return $plan->fresh();
    }

    public function computeMonthlySummaryAmount(RecurringPlan $plan): float
    {
        return $this->computeBillingAmount(
            $plan,
            RecurringBillingFrequency::Monthly,
        );
    }

    public function computeBillingAmount(RecurringPlan $plan, RecurringBillingFrequency $billingFrequency): float
    {
        // agreed_price is the customer-set amount per billing period (weekly or monthly).
        return match ($billingFrequency) {
            RecurringBillingFrequency::PerOccurrence,
            RecurringBillingFrequency::Weekly,
            RecurringBillingFrequency::Monthly => round((float) $plan->agreed_price, 2),
        };
    }

    public function activateAfterArtisanAccept(RecurringPlan $plan): RecurringPlan
    {
        if (! $plan->isPendingArtisan()) {
            abort(422, 'Plan is not pending artisan acceptance.');
        }

        return DB::transaction(function () use ($plan): RecurringPlan {
            $plan->update(['status' => RecurringPlanStatus::Active]);

            $period = $this->billing->createInitialPeriodIfNeeded($plan);
            if ($period) {
                $plan->next_billing_date = $period->period_end->copy()->addDay();
                $plan->save();
            }

            $this->ensureUpcomingOccurrence($plan->fresh());
            $this->autoBookPendingOccurrencesForPlan($plan->fresh());
            $this->notifier->notifyCustomerPlanAccepted($plan);

            return $plan->fresh(['service', 'preferredArtisan', 'occurrences']);
        });
    }

    public function continueWithReplacement(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        if ($plan->status !== RecurringPlanStatus::StoppedByArtisan) {
            abort(422, 'Only stopped plans can be continued with a replacement.');
        }

        return DB::transaction(function () use ($plan, $customer): RecurringPlan {
            $stoppedArtisanId = $plan->preferred_artisan_id;

            $clone = RecurringPlan::query()->create([
                'customer_id' => $plan->customer_id,
                'original_job_id' => $plan->original_job_id,
                'replaced_from_plan_id' => $plan->id,
                'service_id' => $plan->service_id,
                'service_category_id' => $plan->service_category_id,
                'preferred_artisan_id' => null,
                'country_id' => $plan->country_id,
                'state_id' => $plan->state_id,
                'lga_id' => $plan->lga_id,
                'area' => $plan->area,
                'street_address' => $plan->street_address,
                'user_location_id' => $plan->user_location_id,
                'agreed_price' => $plan->agreed_price,
                'frequency' => $plan->frequency,
                'days_of_week' => $plan->days_of_week,
                'biweekly_week1_days' => $plan->biweekly_week1_days,
                'biweekly_week2_days' => $plan->biweekly_week2_days,
                'day_of_month' => $plan->day_of_month,
                'days_of_month' => $plan->days_of_month,
                'preferred_time' => $plan->preferred_time,
                'remind_before_days' => $plan->remind_before_days,
                'auto_confirm' => $plan->auto_confirm,
                'allow_artisan_replacement' => true,
                'auto_payment' => $plan->auto_payment,
                'billing_frequency' => $plan->billing_frequency,
                'billing_amount' => $plan->billing_amount,
                'status' => RecurringPlanStatus::PendingArtisan,
                'anchor_date' => $plan->anchor_date,
                'next_occurrence_date' => $plan->next_occurrence_date,
            ]);

            $exclude = $stoppedArtisanId ? [(int) $stoppedArtisanId] : [];
            $notified = $this->dispatch->dispatchPlan($clone, $customer, $exclude);
            if ($notified === []) {
                throw ValidationException::withMessages([
                    'plan' => ['No artisans are available for this recurring booking right now. Please try again later.'],
                ]);
            }

            $plan->update(['status' => RecurringPlanStatus::Cancelled]);

            return $clone->fresh(['service', 'preferredArtisan', 'originalJob']);
        });
    }

    public function redispatchAfterDecline(RecurringPlan $plan, User $customer): RecurringPlan
    {
        $this->assertOwner($plan, $customer);
        if ($plan->status !== RecurringPlanStatus::PendingArtisan) {
            abort(422, 'Only pending recurring bookings can be redispatched.');
        }

        $state = $this->dispatch->customerPendingDispatchState($plan);
        if (! $state['can_redispatch']) {
            abort(422, 'Redispatch is not available while artisans are being contacted.');
        }

        $exclude = \App\Models\RecurringPlanDispatch::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('status', \App\Enums\RecurringPlanDispatchStatus::Rejected)
            ->pluck('artisan_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $notified = $this->dispatch->dispatchPlan($plan->fresh(), $customer, $exclude, forcePool: true);
        if ($notified === []) {
            throw ValidationException::withMessages([
                'plan' => ['No artisans are available for this recurring booking right now. Please try again later.'],
            ]);
        }

        return $plan->fresh(['service', 'preferredArtisan', 'originalJob']);
    }

    public function markOccurrenceUnavailable(
        RecurringOccurrence $occurrence,
        User $artisan,
    ): RecurringOccurrence {
        $occurrence->loadMissing('plan');
        $plan = $occurrence->plan;

        if ((int) $plan->preferred_artisan_id !== (int) $artisan->id) {
            abort(403);
        }

        if (! in_array($occurrence->status, [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ], true)) {
            abort(422, 'This occurrence cannot be marked unavailable.');
        }

        $permissions = $this->scheduleActionPermissions($plan);
        if (! $permissions['can_mark_unavailable']) {
            abort(422, 'Unavailable is not allowed for this month.');
        }

        $windowFlags = $this->windows->actionFlags($occurrence, $plan);
        if (! $windowFlags['can_artisan_mark_unavailable']) {
            abort(422, 'Unavailable can only be marked from one day before until three hours before the visit.');
        }

        return $this->recordScheduleActionAndSkipOccurrence(
            $occurrence,
            $plan,
            RecurringOccurrenceActionType::Unavailable,
            $artisan->id,
            $artisan->id,
        );
    }

    public function breakOccurrence(RecurringOccurrence $occurrence, User $customer): RecurringOccurrence
    {
        $occurrence->loadMissing('plan');
        $plan = $occurrence->plan;
        $this->assertOwner($plan, $customer);

        if (! in_array($occurrence->status, [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ], true)) {
            abort(422, 'This occurrence cannot be broken.');
        }

        $permissions = $this->scheduleActionPermissions($plan);
        if (! $permissions['can_break_occurrence']) {
            abort(422, 'Break is not allowed for this month.');
        }

        $windowFlags = $this->windows->actionFlags($occurrence, $plan);
        if (! $windowFlags['can_customer_break']) {
            abort(422, 'Break is only available until three hours before the visit.');
        }

        return $this->recordScheduleActionAndSkipOccurrence(
            $occurrence,
            $plan,
            RecurringOccurrenceActionType::Break,
            $customer->id,
            $plan->preferred_artisan_id ? (int) $plan->preferred_artisan_id : null,
        );
    }

    public function tryAutoBookOccurrence(RecurringOccurrence $occurrence, bool $notifyCustomer = false): bool
    {
        $occurrence->loadMissing(['plan', 'plan.customer']);
        $plan = $occurrence->plan;

        if ($occurrence->status !== RecurringOccurrenceStatus::PendingConfirmation) {
            return true;
        }

        if (! $plan->isActive() || ! $plan->preferred_artisan_id) {
            return false;
        }

        $customer = $plan->customer;
        if (! $customer instanceof User) {
            return false;
        }

        if ($plan->billing_frequency !== RecurringBillingFrequency::PerOccurrence) {
            $occurrence->loadMissing('billingPeriod');
            if (! $this->billing->canAutoConfirmForPrepaid($occurrence->billingPeriod)) {
                return false;
            }
        }

        try {
            $this->jobFactory->confirmAndSpawnJob($occurrence, $customer, true);
            if ($notifyCustomer) {
                $this->notifier->notifyCustomerOccurrenceAutoBooked($occurrence->fresh(['plan']));
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function autoBookPendingOccurrencesForPlan(RecurringPlan $plan): void
    {
        if (! $plan->isActive()) {
            return;
        }

        RecurringOccurrence::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('status', RecurringOccurrenceStatus::PendingConfirmation)
            ->orderBy('scheduled_for')
            ->each(fn (RecurringOccurrence $occurrence) => $this->tryAutoBookOccurrence($occurrence));
    }

    public function ensureOccurrenceReadyForOutcome(RecurringOccurrence $occurrence): RecurringOccurrence
    {
        if ($occurrence->status === RecurringOccurrenceStatus::PendingConfirmation) {
            if (! $this->tryAutoBookOccurrence($occurrence)) {
                abort(422, 'This visit could not be booked yet.');
            }

            return $occurrence->fresh(['job', 'plan']);
        }

        return $occurrence;
    }

    public function markOccurrenceCompleteByArtisan(
        RecurringOccurrence $occurrence,
        User $artisan,
    ): RecurringOccurrence {
        $occurrence->loadMissing(['plan', 'job']);
        $plan = $occurrence->plan;

        if ((int) $plan->preferred_artisan_id !== (int) $artisan->id) {
            abort(403);
        }

        $occurrence = $this->ensureOccurrenceReadyForOutcome($occurrence);
        $plan = $occurrence->plan ?? $plan;

        $windowFlags = $this->windows->actionFlags($occurrence, $plan);
        if (! $windowFlags['can_artisan_mark_complete']) {
            abort(422, 'Visit completion can only be reported from three hours before until six hours after the visit.');
        }

        $occurrence->update([
            'status' => RecurringOccurrenceStatus::AwaitingCustomerCompletion,
            'artisan_marked_complete_at' => now(),
        ]);

        $this->notifier->notifyCustomerOccurrenceAwaitingConfirmation($occurrence->fresh(['plan']));

        return $occurrence->fresh(['job']);
    }

    public function markOccurrenceNotCompleteByArtisan(
        RecurringOccurrence $occurrence,
        User $artisan,
    ): RecurringOccurrence {
        $occurrence->loadMissing(['plan', 'job']);
        $plan = $occurrence->plan;

        if ((int) $plan->preferred_artisan_id !== (int) $artisan->id) {
            abort(403);
        }

        $occurrence = $this->ensureOccurrenceReadyForOutcome($occurrence);
        $plan = $occurrence->plan ?? $plan;

        $windowFlags = $this->windows->actionFlags($occurrence, $plan);
        if (! $windowFlags['can_artisan_report_visit_missed']) {
            abort(422, 'Visit missed can only be reported from three hours before until six hours after the visit.');
        }

        $fresh = $this->failOccurrence(
            $occurrence,
            $plan,
            $artisan,
            CancellationParty::Artisan,
            CancellationReasonCode::ArtisanUnavailable,
        );

        $this->notifier->notifyCustomerOccurrenceVisitMissed($fresh);

        return $fresh;
    }

    public function confirmOccurrenceCompleteByCustomer(
        RecurringOccurrence $occurrence,
        User $customer,
    ): RecurringOccurrence {
        $occurrence->loadMissing(['plan', 'job']);
        $plan = $occurrence->plan;
        $this->assertOwner($plan, $customer);

        $occurrence = $this->ensureOccurrenceReadyForOutcome($occurrence);
        $plan = $occurrence->plan ?? $plan;

        $windowFlags = $this->windows->actionFlags($occurrence, $plan);
        if (! $windowFlags['can_customer_confirm_complete']) {
            abort(422, 'This visit can only be confirmed from three hours before until six hours after the scheduled time.');
        }

        $fresh = $this->jobFactory->completeOccurrenceByCustomer($occurrence, $customer);
        $fresh->loadMissing('plan');
        if ($fresh->plan) {
            $this->notifier->notifyArtisanOccurrenceCompleted($fresh, $fresh->plan);
            $this->ensureUpcomingOccurrence($fresh->plan->fresh());
        }

        return $fresh;
    }

    public function reportOccurrenceNotSatisfiedByCustomer(
        RecurringOccurrence $occurrence,
        User $customer,
    ): RecurringOccurrence {
        $occurrence->loadMissing(['plan', 'job']);
        $plan = $occurrence->plan;
        $this->assertOwner($plan, $customer);

        $occurrence = $this->ensureOccurrenceReadyForOutcome($occurrence);
        $plan = $occurrence->plan ?? $plan;

        $windowFlags = $this->windows->actionFlags($occurrence, $plan);
        if (! $windowFlags['can_customer_report_not_satisfied']) {
            abort(422, 'Visit feedback can only be submitted from three hours before until six hours after the scheduled time.');
        }

        $fresh = $this->failOccurrence(
            $occurrence,
            $plan,
            $customer,
            CancellationParty::Customer,
            CancellationReasonCode::ScheduleConflict,
        );

        $this->notifier->notifyArtisanOccurrenceNotSatisfied($fresh, $plan);

        return $fresh;
    }

    public function requestStopByArtisan(RecurringPlan $plan, User $artisan, ?string $note = null): RecurringPlan
    {
        if ((int) $plan->preferred_artisan_id !== (int) $artisan->id) {
            abort(403);
        }

        $permissions = $this->scheduleActionPermissions($plan);
        if (! $permissions['can_stop_recurring']) {
            abort(422, 'Stop is available after schedule limits are reached this month.');
        }

        if ($plan->stop_requested_at !== null) {
            abort(422, 'A stop request is already pending customer review.');
        }

        $note = trim((string) $note);
        $note = $note !== '' ? $note : null;

        return DB::transaction(function () use ($plan, $note): RecurringPlan {
            $plan->update([
                'stop_requested_at' => now(),
                'stop_request_note' => $note,
            ]);

            $this->notifier->notifyCustomerStopRequested($plan->fresh());

            return $plan->fresh(['service', 'preferredArtisan', 'customer']);
        });
    }

    /**
     * @return array{
     *   break_count_this_month: int,
     *   unavailability_count_this_month: int,
     *   combined_actions_this_month: int,
     *   schedule_actions_locked: bool,
     *   can_break_occurrence: bool,
     *   can_mark_unavailable: bool,
     *   can_confirm_occurrence: bool,
     *   can_stop_recurring: bool
     * }
     */
    public function scheduleActionPermissions(RecurringPlan $plan): array
    {
        $counts = $this->monthlyScheduleActionCounts($plan);
        $breakCount = $counts['break'];
        $unavailableCount = $counts['unavailable'];
        $combined = $counts['combined'];

        $locked = $breakCount >= 2 || $unavailableCount >= 2 || $combined >= 3;

        return [
            'break_count_this_month' => $breakCount,
            'unavailability_count_this_month' => $unavailableCount,
            'combined_actions_this_month' => $combined,
            'schedule_actions_locked' => $locked,
            'can_break_occurrence' => ! $locked && $breakCount < 2 && $combined < 3,
            'can_mark_unavailable' => ! $locked && $unavailableCount < 2 && $combined < 3,
            'can_confirm_occurrence' => ! $locked && $combined < 3,
            'can_stop_recurring' => $locked && $plan->status === RecurringPlanStatus::Active,
        ];
    }

    /**
     * @return array{break: int, unavailable: int, combined: int}
     */
    public function monthlyScheduleActionCounts(RecurringPlan $plan): array
    {
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $break = RecurringArtisanUnavailabilityLog::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('action_type', RecurringOccurrenceActionType::Break->value)
            ->whereBetween('marked_at', [$monthStart, $monthEnd])
            ->count();

        $unavailable = RecurringArtisanUnavailabilityLog::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('action_type', RecurringOccurrenceActionType::Unavailable->value)
            ->whereBetween('marked_at', [$monthStart, $monthEnd])
            ->count();

        return [
            'break' => $break,
            'unavailable' => $unavailable,
            'combined' => $break + $unavailable,
        ];
    }

    public function unavailabilityCountThisMonth(RecurringPlan $plan, int $artisanUserId): int
    {
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        return RecurringArtisanUnavailabilityLog::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('artisan_id', $artisanUserId)
            ->where('action_type', RecurringOccurrenceActionType::Unavailable->value)
            ->whereBetween('marked_at', [$monthStart, $monthEnd])
            ->count();
    }

    private function recordScheduleActionAndSkipOccurrence(
        RecurringOccurrence $occurrence,
        RecurringPlan $plan,
        RecurringOccurrenceActionType $actionType,
        int $actorUserId,
        ?int $artisanId,
    ): RecurringOccurrence {
        return DB::transaction(function () use ($occurrence, $plan, $actionType, $actorUserId, $artisanId): RecurringOccurrence {
            $wasPending = $occurrence->status === RecurringOccurrenceStatus::PendingConfirmation;
            $wasConfirmed = $occurrence->status === RecurringOccurrenceStatus::Confirmed;

            if ($wasConfirmed && $occurrence->job_id) {
                $occurrence->loadMissing('job');
                $job = $occurrence->job;
                if ($job instanceof Job && ! in_array($job->status, [JobStatus::Cancelled, JobStatus::Completed], true)) {
                    $actor = User::query()->find($actorUserId);
                    $party = $actionType === RecurringOccurrenceActionType::Break
                        ? CancellationParty::Customer
                        : CancellationParty::Artisan;
                    $reason = $actionType === RecurringOccurrenceActionType::Break
                        ? CancellationReasonCode::ScheduleConflict
                        : CancellationReasonCode::ArtisanUnavailable;

                    $this->jobBookings->cancel($job, $actor, $reason, null, $party);
                }

                if ((int) $plan->total_occurrences > 0) {
                    $plan->decrement('total_occurrences');
                }
            }

            RecurringArtisanUnavailabilityLog::query()->create([
                'recurring_plan_id' => $plan->id,
                'recurring_occurrence_id' => $occurrence->id,
                'artisan_id' => $artisanId,
                'action_type' => $actionType->value,
                'actor_user_id' => $actorUserId,
                'marked_at' => now(),
            ]);

            $occurrence->update(['status' => RecurringOccurrenceStatus::Skipped]);

            if ($wasPending) {
                $plan->next_occurrence_date = $this->dates->advanceNextOccurrenceDate($plan, $occurrence->scheduled_for);
            }

            $plan->save();

            if ($wasPending) {
                $this->ensureUpcomingOccurrence($plan->fresh());
            }

            $fresh = $occurrence->fresh(['plan']);

            if ($actionType === RecurringOccurrenceActionType::Break) {
                $this->notifier->notifyArtisanOccurrenceBreak($fresh);
            } elseif ($actionType === RecurringOccurrenceActionType::Unavailable) {
                $this->notifier->notifyCustomerOccurrenceUnavailable($fresh);
            }

            return $fresh;
        });
    }

    private function failOccurrence(
        RecurringOccurrence $occurrence,
        RecurringPlan $plan,
        User $actor,
        CancellationParty $party,
        CancellationReasonCode $reason,
    ): RecurringOccurrence {
        return DB::transaction(function () use ($occurrence, $plan, $actor, $party, $reason): RecurringOccurrence {
            $hadBookedJob = in_array($occurrence->status, [
                RecurringOccurrenceStatus::Confirmed,
                RecurringOccurrenceStatus::AwaitingCustomerCompletion,
            ], true);

            if ($occurrence->job_id) {
                $occurrence->loadMissing('job');
                $job = $occurrence->job;
                if ($job instanceof Job && ! in_array($job->status, [JobStatus::Cancelled, JobStatus::Completed], true)) {
                    $this->jobBookings->cancel($job, $actor, $reason, null, $party);
                }
            }

            if ($hadBookedJob && $occurrence->job_id && (int) $plan->total_occurrences > 0) {
                $plan->decrement('total_occurrences');
            }

            $occurrence->update(['status' => RecurringOccurrenceStatus::Failed]);
            $plan->save();

            $this->ensureUpcomingOccurrence($plan->fresh());

            return $occurrence->fresh(['plan', 'job']);
        });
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
            $occurrence = RecurringOccurrence::query()->create([
                'recurring_plan_id' => $plan->id,
                'scheduled_for' => $next->toDateString(),
                'status' => RecurringOccurrenceStatus::PendingConfirmation,
            ]);
            $this->tryAutoBookOccurrence($occurrence);
        } else {
            $occurrence = RecurringOccurrence::query()
                ->where('recurring_plan_id', $plan->id)
                ->whereDate('scheduled_for', $next->toDateString())
                ->first();

            if ($occurrence instanceof RecurringOccurrence) {
                $this->tryAutoBookOccurrence($occurrence);
            }
        }

        if (! $plan->next_occurrence_date) {
            $plan->update(['next_occurrence_date' => $next->toDateString()]);
        }
    }

    public function skipOccurrence(RecurringOccurrence $occurrence, User $customer): RecurringOccurrence
    {
        return $this->breakOccurrence($occurrence, $customer);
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
    private function resolveBillingFrequency(mixed $value): RecurringBillingFrequency
    {
        if ($value instanceof RecurringBillingFrequency) {
            return $value;
        }

        return RecurringBillingFrequency::tryFrom((string) $value) ?? RecurringBillingFrequency::PerOccurrence;
    }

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

    /**
     * @param  array<string, mixed>  $payload
     * @return list<int>
     */
    private function resolveDaysOfMonth(array $payload): array
    {
        $raw = $payload['days_of_month'] ?? null;
        if (is_array($raw) && $raw !== []) {
            $out = [];
            foreach ($raw as $d) {
                $n = (int) $d;
                if ($n >= 1 && $n <= 28) {
                    $out[] = $n;
                }
            }
            sort($out);

            return array_values(array_unique($out));
        }

        $dom = (int) ($payload['day_of_month'] ?? 0);
        if ($dom >= 1 && $dom <= 28) {
            return [$dom];
        }

        return [];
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
            $days = $this->resolveDaysOfMonth($payload);
            if ($days === []) {
                throw ValidationException::withMessages([
                    'days_of_month' => ['Select at least one day between 1 and 28.'],
                ]);
            }
            if (count($days) > 10) {
                throw ValidationException::withMessages([
                    'days_of_month' => ['Select at most 10 days per month.'],
                ]);
            }
        }

        $remind = (int) ($payload['remind_before_days'] ?? 2);
        if ($remind < 1 || $remind > 3) {
            throw ValidationException::withMessages(['remind_before_days' => ['Must be 1, 2, or 3 days.']]);
        }
    }
}
