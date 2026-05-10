<?php

namespace App\Services\Jobs;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobAssignmentMode;
use App\Enums\JobDispatchStatus;
use App\Enums\JobEventName;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\AppSetting;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\JobCancellation;
use App\Models\JobDispatch;
use App\Models\JobEvent;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\Artisan\ArtisanEarningRecorderService;
use App\Services\Marketplace\MarketplaceCoverageService;
use App\Services\Notifications\JobLifecycleNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobBookingService
{
    public function __construct(
        private JobEventLogger $events,
        private SuggestedPriceCalculator $pricing,
        private ArtisanPoolBuilder $poolBuilder,
        private ArtisanRanker $ranker,
        private BroadcastDispatcher $broadcaster,
        private JobLifecycleNotifier $jobNotifications,
        private ArtisanEarningRecorderService $artisanEarnings,
        private JobStatusTransitionService $statusTransitions,
        private MarketplaceCoverageService $marketplaceCoverage,
    ) {}

    /**
     * After a customer completes {@see AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD} jobs they must have
     * NIN verified, a non-empty name, and at least one saved address before starting or publishing another booking.
     */
    private function assertCustomerBookingKycSatisfied(User $customer): void
    {
        if ($customer->user_type !== UserType::User) {
            return;
        }

        $threshold = AppSetting::getInt(AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD, 1);

        $completed = Job::query()
            ->where('customer_id', $customer->id)
            ->where('status', JobStatus::Completed)
            ->count();

        if ($completed < $threshold) {
            return;
        }

        $customer->loadMissing('kyc');

        $kyc = $customer->kyc;
        $ninOk = $kyc && $kyc->nin_verified;

        $first = trim((string) $customer->first_name);
        $last = trim((string) $customer->last_name);
        $nameOk = $first !== '' && $last !== '';

        $hasLocation = UserLocation::query()
            ->where('user_id', $customer->id)
            ->exists();

        if ($ninOk && $nameOk && $hasLocation) {
            return;
        }

        throw ValidationException::withMessages([
            'booking' => 'Identity verification and a saved address are required before you can create or publish another booking. Complete verification in your profile, then try again.',
        ]);
    }

    public function createDraft(User $customer, array $data): Job
    {
        $this->assertCustomerBookingKycSatisfied($customer);

        $job = Job::query()->create(array_merge($this->normalizeDraftPayload($data), [
            'customer_id' => $customer->id,
            'publication_status' => JobPublicationStatus::Draft,
            'status' => JobStatus::Pending,
            'title' => $data['title'] ?? 'Draft booking',
        ]));

        $this->syncServiceCategory($job);
        $this->syncFromLocation($job);
        $this->syncScheduledTimestamp($job);
        $job->save();

        $this->events->log($job, JobEventName::JobCreated, $customer);

        return $job->fresh();
    }

    public function updateDraft(Job $job, User $customer, array $data): Job
    {
        $this->assertCustomer($job, $customer);
        $this->assertCustomerBookingKycSatisfied($customer);
        if (! $job->isDraft()) {
            throw ValidationException::withMessages(['job' => 'Only draft bookings can be updated this way.']);
        }

        $job->fill($this->normalizeDraftPayload($data));
        if (isset($data['title'])) {
            $job->title = $data['title'];
        }

        $this->syncServiceCategory($job);
        $this->syncFromLocation($job);
        $this->syncScheduledTimestamp($job);
        $job->save();

        $this->events->log($job, JobEventName::DraftSaved, $customer);

        return $job->fresh();
    }

    public function publish(Job $job, User $customer, array $context = []): Job
    {
        $this->assertCustomer($job, $customer);
        $this->assertCustomerBookingKycSatisfied($customer);

        if (! $job->isDraft()) {
            throw ValidationException::withMessages(['job' => 'Job is already published.']);
        }

        if (empty($job->service_id)) {
            throw ValidationException::withMessages(['service_id' => 'Service is required to publish.']);
        }

        $service = Service::query()->with('category')
            ->where('id', $job->service_id)
            ->where('is_active', true)
            ->firstOrFail();

        if ((int) $service->service_category_id !== (int) $job->service_category_id) {
            $job->service_category_id = $service->service_category_id;
        }

        $package = null;
        if ($job->service_package_id) {
            $package = ServicePackage::query()->where('service_id', $service->id)->findOrFail($job->service_package_id);
        }

        $priced = $this->pricing->forJob($service, $package, $job->duration_hours !== null ? (string) $job->duration_hours : null);
        if ($priced['duration_hours'] !== null && $job->duration_hours === null) {
            $job->duration_hours = $priced['duration_hours'];
        }

        $job->suggested_price = $priced['suggested'];
        if ($job->offered_price === null && $priced['suggested'] !== null) {
            $job->offered_price = $priced['suggested'];
        }

        if ($job->offered_price === null) {
            throw ValidationException::withMessages(['offered_price' => 'Offered price is required to publish.']);
        }

        if (! $job->scheduled_at && ! ($job->scheduled_date && $job->scheduled_time)) {
            throw ValidationException::withMessages(['schedule' => 'Scheduled date and time are required.']);
        }

        $this->syncScheduledTimestamp($job);

        if (! $job->country_id || ! $job->state_id || ! $job->lga_id || ! $job->street_address) {
            throw ValidationException::withMessages(['location' => 'Complete location is required.']);
        }

        $this->marketplaceCoverage->assertStateServiced((int) $job->state_id);

        $mode = $job->assignment_mode ?? JobAssignmentMode::Broadcast;

        return DB::transaction(function () use ($job, $customer, $service, $mode): Job {
            //
            $job->publication_status = JobPublicationStatus::Published;
            $job->title = $service->name;
            $job->save();

            $this->events->log($job, JobEventName::Published, $customer, JobStatus::Pending, JobStatus::Pending, [
                'assignment_mode' => $mode->value,
            ]);

            $profiles = $this->ranker->rank($this->poolBuilder->eligibleProfiles($job), $job);
            $cap = (int) config('jobs.broadcast_pool_size', 10);

            if ($mode === JobAssignmentMode::Direct) {
                $targetId = $job->target_artisan_id;

                if (! $targetId) {
                    throw ValidationException::withMessages(['target_artisan_id' => 'Direct booking requires an artisan.']);
                }

                if ((int) $targetId === (int) $job->customer_id) {
                    throw ValidationException::withMessages([
                        'target_artisan_id' => 'You cannot assign a job to your own account.',
                    ]);
                }

                $target = User::query()->findOrFail($targetId);

                if ($target->user_type !== UserType::Artisan) {
                    throw ValidationException::withMessages(['target_artisan_id' => 'Selected user is not an artisan.']);
                }

                $profile = $profiles->firstWhere('user_id', $targetId);

                if (! $profile) {
                    throw ValidationException::withMessages(['target_artisan_id' => 'Artisan is not available for this service.']);
                }

                $slice = collect([$profile]);
            } else {
                $slice = $profiles->take($cap);
            }

            if ($slice->isEmpty()) {
                throw ValidationException::withMessages(['dispatch' => 'No artisans available for this category and location.']);
            }

            $this->broadcaster->dispatchToPool($job, $slice, $customer);

            return $job->fresh();
        });
    }

    public function cancel(
        Job $job,
        User $actor,
        CancellationReasonCode $reasonCode,
        ?string $note,
        CancellationParty $party,
    ): Job {
        if ($job->status === JobStatus::Cancelled) {
            return $job;
        }

        if (in_array($job->status, [JobStatus::Completed, JobStatus::Disputed], true)) {
            throw ValidationException::withMessages(['job' => 'This job cannot be cancelled.']);
        }

        return DB::transaction(function () use ($job, $actor, $reasonCode, $note, $party): Job {
            $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
            $this->statusTransitions->assertTransition($job, $from, JobStatus::Cancelled);
            JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('status', JobDispatchStatus::Sent)
                ->update(['status' => JobDispatchStatus::Cancelled]);

            $job->update([
                'status' => JobStatus::Cancelled,
            ]);

            JobCancellation::query()->updateOrCreate(
                ['job_id' => $job->id],
                [
                    'cancellation_reason_code' => $reasonCode,
                    'cancellation_note' => $note,
                    'cancellation_party' => $party,
                    'cancelled_at' => now(),
                    'cancelled_by' => $actor->id,
                ],
            );

            $this->events->log($job, JobEventName::Cancelled, $actor, $from, JobStatus::Cancelled, [
                'reason_code' => $reasonCode->value,
            ]);

            return $job->fresh(['cancellation']);
        });
    }

    public function acceptDispatch(Job $job, User $artisan): Job
    {
        return DB::transaction(function () use ($job, $artisan): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== JobStatus::Dispatching) {
                throw ValidationException::withMessages(['job' => 'This job is not open for acceptance.']);
            }

            $dispatch = JobDispatch::query()
                ->where('job_id', $locked->id)
                ->where('artisan_id', $artisan->id)
                ->where('status', JobDispatchStatus::Sent)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                throw ValidationException::withMessages(['job' => 'No open offer for you on this job.']);
            }

            $this->statusTransitions->assertTransition($locked, $locked->status, JobStatus::Accepted);

            JobDispatch::query()
                ->where('job_id', $locked->id)
                ->where('id', '!=', $dispatch->id)
                ->where('status', JobDispatchStatus::Sent)
                ->update([
                    'status' => JobDispatchStatus::Cancelled,
                    'responded_at' => now(),
                ]);

            $dispatch->update([
                'status' => JobDispatchStatus::Accepted,
                'responded_at' => now(),
            ]);

            $from = $locked->status;
            $locked->artisan_id = $artisan->id;
            $locked->agreed_price = $locked->offered_price;
            $locked->status = JobStatus::Accepted;
            $locked->save();

            $this->events->log($locked, JobEventName::DispatchAccepted, $artisan, $from, JobStatus::Accepted, [
                'dispatch_id' => $dispatch->id,
                'artisan_id' => $artisan->id,
            ]);

            $out = $locked->fresh();
            DB::afterCommit(function () use ($out): void {
                $this->jobNotifications->notifyCustomerArtisanAccepted($out);
            });

            return $out;
        });
    }

    public function declineDispatch(Job $job, User $artisan, ?string $reason = null): void
    {
        DB::transaction(function () use ($job, $artisan, $reason): void {
            $dispatch = JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $artisan->id)
                ->where('status', JobDispatchStatus::Sent)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                throw ValidationException::withMessages(['job' => 'No open offer for you on this job.']);
            }

            $dispatch->update([
                'status' => JobDispatchStatus::Rejected,
                'responded_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->events->log($job, JobEventName::DispatchRejected, $artisan, null, null, [
                'dispatch_id' => $dispatch->id,
            ]);
        });
    }

    public function markOnTheWay(Job $job, User $artisan): Job
    {
        if ((int) $job->artisan_id !== (int) $artisan->id) {
            abort(403);
        }
        if ($job->status !== JobStatus::Accepted) {
            throw ValidationException::withMessages(['job' => 'Job must be accepted first.']);
        }
        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $this->statusTransitions->assertTransition($job, $from, JobStatus::OnTheWay);
        $job->update(['status' => JobStatus::OnTheWay]);
        $this->events->log($job, JobEventName::StatusChanged, $artisan, $from, JobStatus::OnTheWay);

        $fresh = $job->fresh();
        $this->jobNotifications->notifyCustomerOnTheWay($fresh);

        return $fresh;
    }

    public function recordArtisanArrival(Job $job, User $artisan): Job
    {
        if ((int) $job->artisan_id !== (int) $artisan->id) {
            abort(403);
        }
        if ($job->status !== JobStatus::OnTheWay) {
            throw ValidationException::withMessages(['job' => 'You can only mark arrival while en route.']);
        }

        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $this->statusTransitions->assertTransition($job, $from, JobStatus::ArtisanArrived);

        $already = JobEvent::query()
            ->where('job_id', $job->id)
            ->where('event', JobEventName::ArtisanArrived->value)
            ->exists();

        if ($already) {
            return $job->fresh();
        }

        $job->update(['status' => JobStatus::ArtisanArrived]);
        $this->events->log($job, JobEventName::ArtisanArrived, $artisan, $from, JobStatus::ArtisanArrived);

        $fresh = $job->fresh();
        $this->jobNotifications->notifyCustomerArtisanArrived($fresh);

        return $fresh;
    }

    public function acknowledgeWorkStarted(Job $job, User $customer): Job
    {
        $this->assertCustomer($job, $customer);
        if (! in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            throw ValidationException::withMessages(['job' => 'Work can only be started after the artisan is en route or has arrived.']);
        }

        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $this->statusTransitions->assertTransition($job, $from, JobStatus::InProgress);
        $job->update(['status' => JobStatus::InProgress]);
        $this->events->log($job, JobEventName::StatusChanged, $customer, $from, JobStatus::InProgress);

        return $job->fresh();
    }

    public function markCompletedByCustomer(Job $job, User $customer): Job
    {
        $this->assertCustomer($job, $customer);
        if ($job->status !== JobStatus::InProgress) {
            throw ValidationException::withMessages(['job' => 'Job must be in progress to confirm completion.']);
        }

        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        $fresh = DB::transaction(function () use ($job, $customer, $from): Job {
            $this->statusTransitions->assertTransition($job, $from, JobStatus::Completed);
            $job->update([
                'status' => JobStatus::Completed,
                'completed_at' => now(),
            ]);
            $this->events->log($job, JobEventName::Completed, $customer, $from, JobStatus::Completed);

            $out = $job->fresh();
            $this->artisanEarnings->recordForCompletedJob($out);
            $this->incrementArtisanTotalJobsForCompletedJob($out);

            return $out;
        });

        $this->jobNotifications->notifyArtisanJobCompletedByCustomer($fresh);

        return $fresh;
    }

    public function markCompleted(Job $job, User $artisan): Job
    {
        if ((int) $job->artisan_id !== (int) $artisan->id) {
            abort(403);
        }
        if ($job->status !== JobStatus::InProgress) {
            throw ValidationException::withMessages(['job' => 'Job cannot be completed from this state.']);
        }
        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        $fresh = DB::transaction(function () use ($job, $artisan, $from): Job {
            $this->statusTransitions->assertTransition($job, $from, JobStatus::Completed);
            $job->update([
                'status' => JobStatus::Completed,
                'completed_at' => now(),
            ]);
            $this->events->log($job, JobEventName::Completed, $artisan, $from, JobStatus::Completed);

            $out = $job->fresh();
            $this->artisanEarnings->recordForCompletedJob($out);
            $this->incrementArtisanTotalJobsForCompletedJob($out);

            return $out;
        });

        $this->jobNotifications->notifyCustomerJobCompletedByArtisan($fresh);

        return $fresh;
    }

    /**
     * Bump the assigned artisan's completed-job tally once per completion (inside the same DB transaction).
     */
    private function incrementArtisanTotalJobsForCompletedJob(Job $job): void
    {
        if ($job->artisan_id === null) {
            return;
        }

        $profile = ArtisanProfile::query()
            ->where('user_id', $job->artisan_id)
            ->lockForUpdate()
            ->first();

        if ($profile) {
            $profile->increment('total_jobs');
        }
    }

    public function reschedule(Job $job, User $customer, string $scheduledDate, string $scheduledTime): Job
    {
        $this->assertCustomer($job, $customer);
        $fromStatus = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $job->scheduled_date = $scheduledDate;
        $job->scheduled_time = $scheduledTime;
        $job->rescheduled_at = now();
        $job->reschedule_requested_at = now();
        $job->needs_reschedule_ack = true;
        $this->syncScheduledTimestamp($job);
        $job->save();
        $this->events->log($job, JobEventName::Rescheduled, $customer);

        if (in_array($fromStatus, [JobStatus::Accepted, JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            $this->statusTransitions->assertTransition($job, $fromStatus, JobStatus::InProgress);
            $job->update(['status' => JobStatus::InProgress]);
            $this->events->log($job, JobEventName::StatusChanged, $customer, $fromStatus, JobStatus::InProgress);
        }

        return $job->fresh();
    }

    private function assertCustomer(Job $job, User $customer): void
    {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeDraftPayload(array $data): array
    {
        $keys = [
            'service_category_id', 'service_id', 'service_package_id', 'description',
            'country_id', 'state_id', 'lga_id', 'area', 'street_address', 'user_location_id',
            'scheduled_date', 'scheduled_time', 'price_type', 'offered_price', 'duration_hours',
            'assignment_mode', 'target_artisan_id',
        ];

        return array_intersect_key($data, array_flip($keys));
    }

    private function syncServiceCategory(Job $job): void
    {
        if (! $job->service_id) {
            return;
        }

        $service = Service::query()->find($job->service_id);
        if ($service) {
            $job->service_category_id = $service->service_category_id;
        }
    }

    private function syncFromLocation(Job $job): void
    {
        if (! $job->user_location_id) {
            return;
        }

        $loc = UserLocation::query()->find($job->user_location_id);
        if (! $loc || (int) $loc->user_id !== (int) $job->customer_id) {
            return;
        }

        $job->country_id = $loc->country_id;
        $job->state_id = $loc->state_id;
        $job->lga_id = $loc->lga_id;
        $job->area = $loc->area;
        $job->street_address = $loc->street_address;
    }

    private function syncScheduledTimestamp(Job $job): void
    {
        if ($job->scheduled_date && $job->scheduled_time) {
            $d = $job->scheduled_date instanceof Carbon ? $job->scheduled_date->format('Y-m-d')
                : (string) $job->scheduled_date;
            $job->scheduled_at = Carbon::parse($d.' '.$job->scheduled_time);
        }
    }
}
