<?php

namespace App\Services\Recurring;

use App\Enums\JobAssignmentMode;
use App\Enums\JobStatus;
use App\Enums\RecurringOccurrenceStatus;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\RecurringOccurrence;
use App\Models\User;
use App\Services\Jobs\JobBookingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringJobFactory
{
    public function __construct(
        private JobBookingService $jobBookings,
    ) {}

    public function confirmAndSpawnJob(RecurringOccurrence $occurrence, User $customer, bool $autoConfirmed = false): Job
    {
        return DB::transaction(function () use ($occurrence, $customer, $autoConfirmed): Job {
            $occurrence = $occurrence->fresh(['plan', 'job']);
            $plan = $occurrence->plan;

            if ((int) $plan->customer_id !== (int) $customer->id) {
                abort(403, 'Not your recurring plan.');
            }

            if ($occurrence->job_id) {
                $existing = $occurrence->job;
                if ($existing instanceof Job) {
                    if ($occurrence->status === RecurringOccurrenceStatus::PendingConfirmation) {
                        $occurrence->update([
                            'status' => RecurringOccurrenceStatus::Confirmed,
                            'confirmed_at' => $occurrence->confirmed_at ?? now(),
                            'auto_confirmed' => $autoConfirmed || $occurrence->auto_confirmed,
                        ]);
                    }

                    return $existing->fresh();
                }
            }

            if ($occurrence->status !== RecurringOccurrenceStatus::PendingConfirmation) {
                abort(422, 'Occurrence is not pending confirmation.');
            }

            if ($plan->preferred_artisan_id) {
                $artisanProfile = ArtisanProfile::query()
                    ->where('user_id', $plan->preferred_artisan_id)
                    ->first();

                if (! $artisanProfile || ! $artisanProfile->is_available) {
                    abort(422, 'Your artisan is currently unavailable. This visit cannot be booked right now.');
                }
            }

            $time = is_string($plan->preferred_time)
                ? substr($plan->preferred_time, 0, 5)
                : Carbon::parse($plan->preferred_time)->format('H:i');

            $scheduledDate = $occurrence->scheduled_for->format('Y-m-d');
            $scheduledAt = Carbon::parse($scheduledDate.' '.$time);
            $windowService = app(RecurringOccurrenceWindowService::class);
            if ($scheduledAt->isPast() && $windowService->visitOutcomeWindow($occurrence, $plan)['in_outcome_window']) {
                $time = now()->addMinutes(15)->format('H:i');
            }

            // A recurring plan already has an agreed artisan, so each spawned visit is
            // assigned directly to them (no fresh dispatch/accept dance). This lets the
            // artisan confirm the visit and lets chat open during the visit window without
            // waiting for the customer to book or the artisan to re-accept every occurrence.
            $assignmentMode = JobAssignmentMode::Broadcast;
            $targetArtisanId = null;
            if ($plan->preferred_artisan_id) {
                $assignmentMode = JobAssignmentMode::Direct;
                $targetArtisanId = $plan->preferred_artisan_id;
            }

            $payload = [
                'service_id' => $plan->service_id,
                'service_category_id' => $plan->service_category_id,
                'user_location_id' => $plan->user_location_id,
                'country_id' => $plan->country_id,
                'state_id' => $plan->state_id,
                'lga_id' => $plan->lga_id,
                'area' => $plan->area,
                'street_address' => $plan->street_address,
                'scheduled_date' => $occurrence->scheduled_for->format('Y-m-d'),
                'scheduled_time' => $time,
                'offered_price' => $plan->agreed_price,
                'price_type' => 'fixed',
                'assignment_mode' => $assignmentMode->value,
                'target_artisan_id' => $targetArtisanId,
            ];

            $job = $this->jobBookings->createDraft($customer, $payload);
            $job->recurring_plan_id = $plan->id;
            $job->save();

            $job = $this->jobBookings->publish($job, $customer);

            // Auto-accept on behalf of the preferred artisan so the visit is fully booked
            // (artisan assigned + job accepted). This is what enables in-app chat during the
            // visit window and removes the "waiting for artisan to accept" friction. If it
            // cannot be auto-accepted, fall back to the normal dispatch/accept flow.
            if ($plan->preferred_artisan_id) {
                $preferredArtisan = User::query()->find($plan->preferred_artisan_id);
                if ($preferredArtisan instanceof User) {
                    try {
                        $job = $this->jobBookings->acceptDispatch($job->fresh(), $preferredArtisan);
                    } catch (\Throwable) {
                        $job = $job->fresh();
                    }
                }
            }

            $occurrence->update([
                'job_id' => $job->id,
                'status' => RecurringOccurrenceStatus::Confirmed,
                'confirmed_at' => now(),
                'auto_confirmed' => $autoConfirmed,
            ]);

            $plan->increment('total_occurrences');
            $plan->next_occurrence_date = app(RecurringDateCalculator::class)
                ->advanceNextOccurrenceDate($plan, $occurrence->scheduled_for);
            $plan->save();

            return $job->fresh();
        });
    }

    public function markOccurrenceCompletedForJob(Job $job): void
    {
        $occurrence = RecurringOccurrence::query()
            ->where('job_id', $job->id)
            ->first();

        if ($occurrence && in_array($occurrence->status, [
            RecurringOccurrenceStatus::Confirmed,
            RecurringOccurrenceStatus::AwaitingCustomerCompletion,
        ], true)) {
            $occurrence->update(['status' => RecurringOccurrenceStatus::Completed]);
        }
    }

    public function completeOccurrenceByCustomer(RecurringOccurrence $occurrence, User $customer): RecurringOccurrence
    {
        return DB::transaction(function () use ($occurrence, $customer): RecurringOccurrence {
            $occurrence->loadMissing(['plan', 'job']);
            $job = $occurrence->job;

            if ($job && $job->status !== JobStatus::Completed) {
                if ($job->status !== JobStatus::InProgress) {
                    $job->update(['status' => JobStatus::InProgress]);
                }
                app(\App\Services\Jobs\JobBookingService::class)->markCompletedByCustomer($job->fresh(), $customer);
            } else {
                $occurrence->update(['status' => RecurringOccurrenceStatus::Completed]);
            }

            $fresh = $occurrence->fresh(['job', 'plan']);

            return $fresh;
        });
    }
}
