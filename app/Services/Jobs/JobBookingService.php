<?php

namespace App\Services\Jobs;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\ChatSystemMessageKey;
use App\Enums\HandshakeStatus;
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
use App\Models\UserSetting;
use App\Services\Artisan\ArtisanEarningRecorderService;
use App\Services\Artisan\ArtisanTierSyncService;
use App\Services\Chat\ConversationService;
use App\Services\Marketplace\MarketplaceCoverageService;
use App\Services\Notifications\JobLifecycleNotifier;
use App\Services\Payments\EscrowService;
use App\Services\PreBooking\PreBookingInquiryService;
use App\Support\CustomerWorkspace;
use Carbon\Carbon;
use Illuminate\Support\Collection;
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
        private ArtisanTierSyncService $tierSync,
        private JobStatusTransitionService $statusTransitions,
        private MarketplaceCoverageService $marketplaceCoverage,
        private ConversationService $conversations,
        private EscrowService $escrow,
        private PreBookingInquiryService $preBookingInquiries,
    ) {}

    /**
     * After a customer completes {@see AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD} jobs they must have
     * NIN verified, a non-empty name, and at least one saved address before starting or publishing another booking.
     */
    private function assertCustomerBookingKycSatisfied(User $customer): void
    {
        if (! CustomerWorkspace::mayActAsBookingCustomer($customer)) {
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

        $published = DB::transaction(function () use ($job, $customer, $service, $mode, $package): Job {
            $job->publication_status = JobPublicationStatus::Published;
            $job->title = $service->name;

            UserSetting::initializeUserDefaults((int) $customer->id);
            $prefs = UserSetting::getUserSetting($customer->id, 'preferences', UserSetting::getDefaultPreferencesSettings());
            $choosePref = (bool) ($prefs['choose_artisan'] ?? false);
            $materials = $package !== null && (bool) $package->requires_materials;
            $job->customer_selects_artisan = $mode !== JobAssignmentMode::Direct && ($choosePref || $materials);

            $job->save();

            $this->escrow->holdBookingFeeAtPublish(
                job: $job,
                customer: $customer,
                idempotencyKey: 'publish:booking_fee:'.$job->uuid,
            );

            $this->events->log($job, JobEventName::Published, $customer, JobStatus::Pending, JobStatus::Pending, [
                'assignment_mode' => $mode->value,
            ]);

            app(\App\Services\Showcase\ShowcaseAttributionService::class)->onJobPublished($job->fresh());

            $profiles = $this->ranker->rank($this->poolBuilder->eligibleProfiles($job), $job);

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

                $profile = $this->poolBuilder->resolveDirectTargetProfile($job, $target);

                if (! $profile) {
                    throw ValidationException::withMessages(['target_artisan_id' => 'This artisan does not offer this service or is unavailable.']);
                }

                $slice = collect([$profile]);
            } else {
                $slice = $this->selectDispatchPool($profiles, $job);
            }

            if ($slice->isEmpty()) {
                throw ValidationException::withMessages(['dispatch' => 'No artisans available for this category and location.']);
            }

            $this->broadcaster->dispatchToPool($job, $slice, $customer);

            return $job->fresh();
        });

        if ($published->target_artisan_id || ($published->assignment_mode === JobAssignmentMode::Direct)) {
            $this->preBookingInquiries->convertMatchingForJob($published);
        }

        return $published;
    }

    public function cancel(
        Job $job,
        ?User $actor,
        CancellationReasonCode $reasonCode,
        ?string $note,
        CancellationParty $party,
        bool $asAdmin = false,
    ): Job {
        if ($job->status === JobStatus::Cancelled) {
            return $job;
        }

        if (in_array($job->status, [JobStatus::Completed, JobStatus::Disputed], true)) {
            throw ValidationException::withMessages(['job' => 'This job cannot be cancelled.']);
        }

        $out = DB::transaction(function () use ($job, $actor, $reasonCode, $note, $party, $asAdmin): Job {
            $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
            $this->statusTransitions->assertTransition($job, $from, JobStatus::Cancelled, $asAdmin);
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
                    'cancelled_by' => $actor?->id,
                ],
            );

            $this->events->log($job, JobEventName::Cancelled, $actor, $from, JobStatus::Cancelled, [
                'reason_code' => $reasonCode->value,
                'cancellation_party' => $party->value,
            ]);

            return $job->fresh(['cancellation']);
        });

        $this->jobNotifications->notifyCounterpartyJobCancelled($out, $party);

        return $out;
    }

    /**
     * Customer releases the assigned artisan before work starts and re-opens the broadcast pool
     * (excluding the previous artisan from the new batch).
     */
    public function customerRequestRedispatch(Job $job, User $customer): Job
    {
        $this->assertCustomer($job, $customer);

        return DB::transaction(function () use ($job, $customer): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [JobStatus::Accepted, JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
                throw ValidationException::withMessages([
                    'job' => 'You can only find another artisan before work has started on this booking.',
                ]);
            }

            if (! $locked->artisan_id) {
                throw ValidationException::withMessages(['job' => 'No artisan is assigned to replace.']);
            }

            $previousArtisanId = (int) $locked->artisan_id;
            $previousArtisan = User::query()->find($previousArtisanId);
            $from = $locked->status instanceof JobStatus ? $locked->status : JobStatus::Pending;

            JobDispatch::query()->where('job_id', $locked->id)->delete();

            $this->statusTransitions->assertTransition($locked, $from, JobStatus::Dispatching);

            $locked->artisan_id = null;
            $locked->agreed_price = $locked->offered_price;
            $locked->handshake_pending_price = null;
            $locked->handshake_status = null;
            $locked->handshake_updated_at = now();
            $locked->assignment_mode = JobAssignmentMode::Broadcast;
            $locked->target_artisan_id = null;
            $locked->status = JobStatus::Dispatching;
            $locked->save();

            $this->events->log($locked, JobEventName::StatusChanged, $customer, $from, JobStatus::Dispatching, [
                'action' => 'customer_requested_redispatch',
                'previous_artisan_id' => $previousArtisanId,
            ]);

            $this->conversations->pauseForRedispatch($locked);

            $profiles = $this->ranker->rank($this->poolBuilder->eligibleProfiles($locked), $locked);
            $slice = $this->selectDispatchPool($profiles, $locked, $previousArtisanId);

            if ($slice->isEmpty()) {
                throw ValidationException::withMessages([
                    'dispatch' => 'No other artisans are available for this job right now.',
                ]);
            }

            $fresh = $locked->fresh();
            $this->broadcaster->dispatchToPool($fresh, $slice, $customer);

            if ($previousArtisan) {
                $this->jobNotifications->notifyArtisanReleasedForRedispatch($fresh, $previousArtisan);
            }

            return $fresh->fresh([
                'serviceCategory',
                'service.tools',
                'servicePackage',
                'userLocation',
                'media',
                'events',
                'review',
                'customer',
                'cancellation',
                'dispatches.artisan',
            ]);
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

            $this->assertDispatchCanAccept($locked, $dispatch);

            return $this->finalizeDispatchAcceptance($locked, $dispatch, $artisan);
        });
    }

    /**
     * Ops assigns an artisan by accepting their open offer (skips customer-select gate).
     */
    public function adminForceAcceptDispatch(Job $job, User $artisan): Job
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
                throw ValidationException::withMessages(['job' => 'No open offer for this artisan on this job.']);
            }

            if ($this->dispatchHasPendingHandshake($dispatch)) {
                throw ValidationException::withMessages([
                    'job' => 'Resolve the pending price proposal before accepting this job.',
                ]);
            }

            $this->assertDispatchPriceAgreed($dispatch, $locked);

            return $this->finalizeDispatchAcceptance($locked, $dispatch, $artisan);
        });
    }

    public function customerSelectArtisan(Job $job, User $customer, int $artisanUserId): Job
    {
        $this->assertCustomer($job, $customer);

        return DB::transaction(function () use ($job, $customer, $artisanUserId): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== JobStatus::Dispatching) {
                throw ValidationException::withMessages(['job' => 'This job is not open for artisan selection.']);
            }

            if (! $locked->customer_selects_artisan) {
                throw ValidationException::withMessages([
                    'job' => 'This job does not use customer artisan selection.',
                ]);
            }

            if ((int) $locked->customer_id !== (int) $customer->id) {
                abort(403);
            }

            $dispatch = JobDispatch::query()
                ->where('job_id', $locked->id)
                ->where('artisan_id', $artisanUserId)
                ->where('status', JobDispatchStatus::Sent)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                throw ValidationException::withMessages(['job' => 'That artisan does not have an open offer on this job.']);
            }

            $this->assertDispatchPriceAgreed($dispatch, $locked);
            $this->assertNoPendingDispatchHandshake($dispatch);

            return $this->finalizeCustomerArtisanSelection($locked, $dispatch, $customer);
        });
    }

    /**
     * Customer picked an artisan from the pool; assignment is visible but the artisan must still accept.
     */
    private function finalizeCustomerArtisanSelection(Job $locked, JobDispatch $dispatch, User $eventActor): Job
    {
        if ($locked->artisan_id !== null && (int) $locked->artisan_id !== (int) $dispatch->artisan_id) {
            JobDispatch::query()
                ->where('job_id', $locked->id)
                ->where('status', JobDispatchStatus::Cancelled)
                ->where('id', '!=', $dispatch->id)
                ->update([
                    'status' => JobDispatchStatus::Sent,
                    'responded_at' => null,
                ]);
        }

        JobDispatch::query()
            ->where('job_id', $locked->id)
            ->where('id', '!=', $dispatch->id)
            ->where('status', JobDispatchStatus::Sent)
            ->update([
                'status' => JobDispatchStatus::Cancelled,
                'responded_at' => now(),
            ]);

        $locked->artisan_id = $dispatch->artisan_id;
        $locked->agreed_price = $this->dispatchAgreedPrice($dispatch, $locked);
        if ($dispatch->offer_duration_hours !== null) {
            $locked->duration_hours = $dispatch->offer_duration_hours;
        }
        $locked->save();

        $this->events->log($locked, JobEventName::Assigned, $eventActor, $locked->status, $locked->status, [
            'dispatch_id' => $dispatch->id,
            'artisan_id' => $dispatch->artisan_id,
            'awaiting_artisan_acceptance' => true,
        ]);

        $out = $locked->fresh();
        $artisanId = (int) $dispatch->artisan_id;
        DB::afterCommit(function () use ($out, $artisanId): void {
            $this->jobNotifications->notifyArtisansDispatchOffered($out, [$artisanId]);
        });

        return $out;
    }

    private function finalizeDispatchAcceptance(Job $locked, JobDispatch $dispatch, User $eventActor): Job
    {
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
        $locked->artisan_id = $dispatch->artisan_id;
        $locked->agreed_price = $this->dispatchAgreedPrice($dispatch, $locked);
        if ($dispatch->offer_duration_hours !== null) {
            $locked->duration_hours = $dispatch->offer_duration_hours;
        }
        $locked->status = JobStatus::Accepted;
        $locked->save();

        $this->events->log($locked, JobEventName::DispatchAccepted, $eventActor, $from, JobStatus::Accepted, [
            'dispatch_id' => $dispatch->id,
            'artisan_id' => $dispatch->artisan_id,
        ]);

        $out = $locked->fresh();
        DB::afterCommit(function () use ($out): void {
            $this->jobNotifications->notifyCustomerArtisanAccepted($out);
        });

        $this->conversations->openForJob($out);
        $this->preBookingInquiries->convertMatchingForJob($out);

        return $out;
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

    public function submitCounterOffer(
        Job $job,
        User $artisan,
        string $offeredPrice,
        string $durationHours,
        ?string $negotiationNote,
    ): Job {
        if ($job->status !== JobStatus::Dispatching) {
            throw ValidationException::withMessages([
                'job' => 'Counter offers are only available while the job offer is open.',
            ]);
        }

        return DB::transaction(function () use ($job, $artisan, $offeredPrice, $durationHours, $negotiationNote): Job {
            $dispatch = JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $artisan->id)
                ->where('status', JobDispatchStatus::Sent)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                throw ValidationException::withMessages(['job' => 'No open offer for you on this job.']);
            }

            $prevPrice = $dispatch->offered_price;
            $prevDuration = $dispatch->offer_duration_hours;

            $dispatch->offered_price = $offeredPrice;
            $dispatch->offer_note = $negotiationNote;
            $dispatch->offer_duration_hours = $durationHours;
            $dispatch->offered_at = now();
            $dispatch->handshake_pending_price = null;
            $dispatch->handshake_status = null;
            $dispatch->handshake_updated_at = now();
            $dispatch->price_agreed_at = null;
            $dispatch->save();

            $fromStatus = $job->status instanceof JobStatus ? $job->status : JobStatus::Dispatching;

            $this->events->log($job, JobEventName::CounterOfferSubmitted, $artisan, $fromStatus, $fromStatus, [
                'dispatch_id' => $dispatch->id,
                'artisan_id' => $artisan->id,
                'previous_offered_price' => $prevPrice !== null ? (string) $prevPrice : null,
                'offered_price' => (string) $offeredPrice,
                'previous_duration_hours' => $prevDuration !== null ? (string) $prevDuration : null,
                'duration_hours' => (string) $durationHours,
                'negotiation_note' => $negotiationNote,
            ]);

            $jobId = $job->id;
            $dispatchId = $dispatch->id;
            $artisanId = $artisan->id;
            DB::afterCommit(function () use ($jobId, $dispatchId, $artisanId): void {
                $fresh = Job::query()->with('customer')->find($jobId);
                $freshDispatch = JobDispatch::query()->find($dispatchId);
                $freshArtisan = User::query()->find($artisanId);
                if ($fresh && $freshDispatch && $freshArtisan) {
                    $this->jobNotifications->notifyCustomerCounterOfferReceived($fresh, $freshDispatch, $freshArtisan);
                }
            });

            return $job->fresh();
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
        $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::ArtisanOnTheWay);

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
        $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::ArtisanArrived);

        return $fresh;
    }

    public function acknowledgeWorkStarted(Job $job, User $customer): Job
    {
        $this->assertCustomer($job, $customer);
        if (! in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            throw ValidationException::withMessages(['job' => 'Work can only be started after the artisan is en route or has arrived.']);
        }

        if ($job->handshake_pending_price !== null
            || $job->handshake_status === HandshakeStatus::AwaitingArtisan) {
            throw ValidationException::withMessages([
                'job' => 'Confirm or adjust the price handshake before starting work.',
            ]);
        }

        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $this->statusTransitions->assertTransition($job, $from, JobStatus::InProgress);
        $job->update(['status' => JobStatus::InProgress]);
        $this->events->log($job, JobEventName::StatusChanged, $customer, $from, JobStatus::InProgress);

        $fresh = $job->fresh();
        $this->jobNotifications->notifyArtisanWorkInProgress($fresh, 'customer_ack');
        $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::JobStarted);

        return $fresh;
    }

    public function proposeHandshake(Job $job, User $customer, string $amount, ?int $artisanUserId = null): Job
    {
        $this->assertCustomer($job, $customer);

        if ($job->status === JobStatus::Dispatching) {
            if ($artisanUserId === null) {
                throw ValidationException::withMessages([
                    'artisan_user_id' => 'Specify which artisan you are negotiating with.',
                ]);
            }

            return $this->proposeDispatchHandshake($job, $customer, $amount, $artisanUserId);
        }

        if ($job->agreed_price === null) {
            throw ValidationException::withMessages(['job' => 'Agreed price is not set for this job.']);
        }
        if (! in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            throw ValidationException::withMessages(['job' => 'Handshake is only available before work starts.']);
        }

        if ($this->moneyEquals($job->agreed_price, $amount)) {
            $job->update([
                'handshake_pending_price' => null,
                'handshake_status' => null,
                'handshake_updated_at' => now(),
            ]);

            return $job->fresh();
        }

        $previousAgreed = (string) $job->agreed_price;
        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $job->update([
            'handshake_pending_price' => $amount,
            'handshake_status' => HandshakeStatus::AwaitingArtisan,
            'handshake_updated_at' => now(),
        ]);
        $this->events->log($job, JobEventName::HandshakeProposed, $customer, $from, $from, [
            'proposed_price' => $amount,
            'previous_agreed_price' => $previousAgreed,
        ]);

        $fresh = $job->fresh();
        $this->jobNotifications->notifyArtisanHandshakeProposed($fresh, $this->formatNgnAmountDisplay($amount));

        return $fresh;
    }

    public function acceptDispatchOffer(Job $job, User $customer, int $artisanUserId): Job
    {
        $this->assertCustomer($job, $customer);

        if ($job->status !== JobStatus::Dispatching) {
            throw ValidationException::withMessages(['job' => 'Offers can only be accepted while the job is dispatching.']);
        }

        $dispatch = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $artisanUserId)
            ->where('status', JobDispatchStatus::Sent)
            ->first();

        if (! $dispatch) {
            throw ValidationException::withMessages(['job' => 'That artisan does not have an open offer on this job.']);
        }

        if (! $this->dispatchHasCounterOffer($dispatch, $job)) {
            throw ValidationException::withMessages(['job' => 'There is no counter offer to accept for this artisan.']);
        }

        return $this->proposeDispatchHandshake($job, $customer, (string) $dispatch->offered_price, $artisanUserId);
    }

    public function dismissDispatchHandshake(Job $job, User $customer, int $artisanUserId): Job
    {
        $this->assertCustomer($job, $customer);

        if ($job->status !== JobStatus::Dispatching) {
            throw ValidationException::withMessages(['job' => 'Negotiation can only be dismissed while the job is dispatching.']);
        }

        return DB::transaction(function () use ($job, $customer, $artisanUserId): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            $dispatch = JobDispatch::query()
                ->where('job_id', $locked->id)
                ->where('artisan_id', $artisanUserId)
                ->where('status', JobDispatchStatus::Sent)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                throw ValidationException::withMessages(['job' => 'That artisan does not have an open offer on this job.']);
            }

            if ($dispatch->handshake_status !== HandshakeStatus::AwaitingArtisan) {
                throw ValidationException::withMessages(['job' => 'There is no pending negotiation to dismiss.']);
            }

            $dispatch->update([
                'handshake_pending_price' => null,
                'handshake_status' => null,
                'handshake_updated_at' => now(),
            ]);

            if (! $locked->customer_selects_artisan
                && (int) $locked->artisan_id === (int) $artisanUserId) {
                $locked->artisan_id = null;
                $locked->agreed_price = $locked->offered_price;
                $locked->save();
            }

            return $locked->fresh();
        });
    }

    private function proposeDispatchHandshake(Job $job, User $customer, string $amount, int $artisanUserId): Job
    {
        return DB::transaction(function () use ($job, $customer, $amount, $artisanUserId): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== JobStatus::Dispatching) {
                throw ValidationException::withMessages(['job' => 'Handshake is only available while the job is dispatching.']);
            }

            $dispatch = JobDispatch::query()
                ->where('job_id', $locked->id)
                ->where('artisan_id', $artisanUserId)
                ->where('status', JobDispatchStatus::Sent)
                ->lockForUpdate()
                ->first();

            if (! $dispatch) {
                throw ValidationException::withMessages(['job' => 'That artisan does not have an open offer on this job.']);
            }

            $baseline = $this->dispatchNegotiationBaseline($dispatch, $locked);

            if ($this->moneyEquals($baseline, $amount)) {
                $this->markDispatchPriceAgreed($locked, $dispatch, $amount);

                return $locked->fresh(['dispatches.artisan.artisanProfile']);
            }

            $from = $locked->status;
            $dispatch->update([
                'handshake_pending_price' => $amount,
                'handshake_status' => HandshakeStatus::AwaitingArtisan,
                'handshake_updated_at' => now(),
                'price_agreed_at' => null,
            ]);

            $this->events->log($locked, JobEventName::HandshakeProposed, $customer, $from, $from, [
                'proposed_price' => $amount,
                'previous_agreed_price' => $baseline,
                'dispatch_id' => $dispatch->id,
                'artisan_id' => $artisanUserId,
            ]);

            $fresh = $locked->fresh(['dispatches.artisan.artisanProfile']);
            $this->jobNotifications->notifyArtisanHandshakeProposed($fresh, $this->formatNgnAmountDisplay($amount));

            return $fresh;
        });
    }

    public function respondHandshake(Job $job, User $artisan, bool $accept): Job
    {
        if ($job->status === JobStatus::Dispatching) {
            return $this->respondDispatchHandshake($job, $artisan, $accept);
        }

        if (! $job->artisan_id || (int) $job->artisan_id !== (int) $artisan->id) {
            abort(403);
        }
        if (! in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            throw ValidationException::withMessages(['job' => 'Handshake is only available before work starts.']);
        }
        if ($job->handshake_status !== HandshakeStatus::AwaitingArtisan || $job->handshake_pending_price === null) {
            throw ValidationException::withMessages(['job' => 'There is no pending handshake for you to respond to.']);
        }

        $pending = (string) $job->handshake_pending_price;
        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        if (! $accept) {
            $job->update([
                'handshake_pending_price' => null,
                'handshake_status' => null,
                'handshake_updated_at' => now(),
            ]);
            $this->events->log($job, JobEventName::HandshakeResponded, $artisan, $from, $from, [
                'accept' => false,
            ]);

            $fresh = $job->fresh();
            $this->jobNotifications->notifyCustomerHandshakeRejected($fresh);

            return $fresh;
        }

        return DB::transaction(function () use ($job, $artisan, $pending, $from): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            $this->statusTransitions->assertTransition($locked, $from, JobStatus::InProgress);

            $locked->agreed_price = $pending;
            $locked->handshake_pending_price = null;
            $locked->handshake_status = null;
            $locked->handshake_updated_at = now();
            $locked->status = JobStatus::InProgress;
            $locked->save();

            $this->events->log($locked, JobEventName::HandshakeResponded, $artisan, $from, JobStatus::InProgress, [
                'accept' => true,
                'agreed_price' => $pending,
            ]);
            $this->events->log($locked, JobEventName::StatusChanged, $artisan, $from, JobStatus::InProgress);

            $out = $locked->fresh();
            $this->jobNotifications->notifyCustomerHandshakeAccepted($out, $this->formatNgnAmountDisplay($pending));
            $this->conversations->recordStatusMessage($out, ChatSystemMessageKey::JobStarted);

            return $out;
        });
    }

    private function respondDispatchHandshake(Job $job, User $artisan, bool $accept): Job
    {
        $dispatch = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $artisan->id)
            ->where('status', JobDispatchStatus::Sent)
            ->first();

        if (! $dispatch) {
            throw ValidationException::withMessages(['job' => 'No open offer for you on this job.']);
        }

        if ($dispatch->handshake_status !== HandshakeStatus::AwaitingArtisan || $dispatch->handshake_pending_price === null) {
            throw ValidationException::withMessages(['job' => 'There is no pending handshake for you to respond to.']);
        }

        $pending = (string) $dispatch->handshake_pending_price;
        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Dispatching;

        if (! $accept) {
            return DB::transaction(function () use ($job, $artisan, $dispatch, $from): Job {
                /** @var Job $locked */
                $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

                $dispatch->update([
                    'handshake_pending_price' => null,
                    'handshake_status' => null,
                    'handshake_updated_at' => now(),
                ]);

                if (! $locked->customer_selects_artisan
                    && (int) $locked->artisan_id === (int) $artisan->id) {
                    $locked->artisan_id = null;
                    $locked->agreed_price = $locked->offered_price;
                    $locked->save();
                }

                $this->events->log($locked, JobEventName::HandshakeResponded, $artisan, $from, $from, [
                    'accept' => false,
                    'dispatch_id' => $dispatch->id,
                ]);

                $fresh = $locked->fresh(['dispatches.artisan.artisanProfile']);
                $this->jobNotifications->notifyCustomerHandshakeRejected($fresh);

                return $fresh;
            });
        }

        return DB::transaction(function () use ($job, $artisan, $dispatch, $pending, $from): Job {
            /** @var Job $locked */
            $locked = Job::query()->whereKey($job->id)->lockForUpdate()->firstOrFail();

            $this->markDispatchPriceAgreed($locked, $dispatch, $pending);

            $this->events->log($locked, JobEventName::HandshakeResponded, $artisan, $from, $from, [
                'accept' => true,
                'agreed_price' => $pending,
                'dispatch_id' => $dispatch->id,
            ]);

            $fresh = $locked->fresh(['dispatches.artisan.artisanProfile']);
            $this->jobNotifications->notifyCustomerHandshakeAccepted($fresh, $this->formatNgnAmountDisplay($pending));

            return $fresh;
        });
    }

    private function markDispatchPriceAgreed(Job $job, JobDispatch $dispatch, string $amount): void
    {
        $dispatch->update([
            'price_agreed_at' => now(),
            'handshake_pending_price' => null,
            'handshake_status' => null,
            'handshake_updated_at' => now(),
        ]);

        if (! $job->customer_selects_artisan) {
            $job->artisan_id = $dispatch->artisan_id;
            $job->agreed_price = $amount;
            if ($dispatch->offer_duration_hours !== null) {
                $job->duration_hours = $dispatch->offer_duration_hours;
            }
            $job->save();

            JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('id', '!=', $dispatch->id)
                ->where('status', JobDispatchStatus::Sent)
                ->update([
                    'status' => JobDispatchStatus::Cancelled,
                    'responded_at' => now(),
                ]);
        }
    }

    private function dispatchNegotiationBaseline(JobDispatch $dispatch, Job $job): string
    {
        if ($this->dispatchHasCounterOffer($dispatch, $job)) {
            return (string) $dispatch->offered_price;
        }

        return (string) $job->offered_price;
    }

    private function dispatchAgreedPrice(JobDispatch $dispatch, Job $job): string
    {
        if ($job->agreed_price !== null
            && ! $job->customer_selects_artisan
            && (int) $job->artisan_id === (int) $dispatch->artisan_id) {
            return (string) $job->agreed_price;
        }

        if ($this->dispatchHasCounterOffer($dispatch, $job)) {
            return (string) $dispatch->offered_price;
        }

        return (string) $job->offered_price;
    }

    private function dispatchHasCounterOffer(JobDispatch $dispatch, Job $job): bool
    {
        if ($dispatch->offered_price === null) {
            return false;
        }

        return ! $this->moneyEquals((string) $dispatch->offered_price, (string) $job->offered_price);
    }

    private function dispatchPriceIsAgreed(JobDispatch $dispatch, Job $job): bool
    {
        if ($this->dispatchHasPendingHandshake($dispatch)) {
            return false;
        }

        if (! $this->dispatchHasCounterOffer($dispatch, $job)) {
            return true;
        }

        return $dispatch->price_agreed_at !== null;
    }

    private function dispatchHasPendingHandshake(JobDispatch $dispatch): bool
    {
        return $dispatch->handshake_status === HandshakeStatus::AwaitingArtisan
            && $dispatch->handshake_pending_price !== null;
    }

    private function assertDispatchPriceAgreed(JobDispatch $dispatch, Job $job): void
    {
        if (! $this->dispatchPriceIsAgreed($dispatch, $job)) {
            throw ValidationException::withMessages([
                'job' => 'Agree on the price with this artisan before continuing.',
            ]);
        }
    }

    private function assertNoPendingDispatchHandshake(JobDispatch $dispatch): void
    {
        if ($this->dispatchHasPendingHandshake($dispatch)) {
            throw ValidationException::withMessages([
                'job' => 'Wait for the artisan to respond to your price proposal before selecting them.',
            ]);
        }
    }

    private function assertDispatchCanAccept(Job $job, JobDispatch $dispatch): void
    {
        if ($job->customer_selects_artisan) {
            if ($job->artisan_id === null || (int) $job->artisan_id !== (int) $dispatch->artisan_id) {
                throw ValidationException::withMessages(['job' => 'The customer must select you before you can accept.']);
            }
        } elseif ($job->artisan_id !== null && (int) $job->artisan_id !== (int) $dispatch->artisan_id) {
            throw ValidationException::withMessages(['job' => 'This job is reserved for another artisan.']);
        }

        if ($this->dispatchHasPendingHandshake($dispatch)) {
            throw ValidationException::withMessages([
                'job' => 'Respond to the customer price proposal before accepting this job.',
            ]);
        }

        $this->assertDispatchPriceAgreed($dispatch, $job);
    }

    private function formatNgnAmountDisplay(string $amount): string
    {
        return number_format((float) $amount, 0, '.', ',');
    }

    private function moneyEquals(?string $left, string $right): bool
    {
        if ($left === null || $left === '') {
            return false;
        }
        $l = number_format((float) $left, 2, '.', '');
        $r = number_format((float) $right, 2, '.', '');

        return $l === $r;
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
            app(\App\Services\Showcase\ShowcaseAttributionService::class)->onJobCompleted($out);

            return $out;
        });

        $this->jobNotifications->notifyArtisanJobCompletedByCustomer($fresh);
        app(\App\Services\Recurring\RecurringJobFactory::class)->markOccurrenceCompletedForJob($fresh);
        $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::JobCompleted);
        $this->conversations->beginWindDownForCompletedJob($fresh);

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
            app(\App\Services\Showcase\ShowcaseAttributionService::class)->onJobCompleted($out);

            return $out;
        });

        $this->jobNotifications->notifyCustomerJobCompletedByArtisan($fresh);
        app(\App\Services\Recurring\RecurringJobFactory::class)->markOccurrenceCompletedForJob($fresh);
        $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::JobCompleted);
        $this->conversations->beginWindDownForCompletedJob($fresh);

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
            $this->tierSync->syncTierFromGrowthRules($profile->fresh());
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

        $movedToInProgress = false;
        if (in_array($fromStatus, [JobStatus::Accepted, JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            $this->statusTransitions->assertTransition($job, $fromStatus, JobStatus::InProgress);
            $job->update(['status' => JobStatus::InProgress]);
            $this->events->log($job, JobEventName::StatusChanged, $customer, $fromStatus, JobStatus::InProgress);
            $movedToInProgress = true;
        }

        $fresh = $job->fresh();
        if ($movedToInProgress) {
            $this->jobNotifications->notifyArtisanWorkInProgress($fresh, 'reschedule');
            $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::JobStarted);
        }

        return $fresh;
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
            'assignment_mode', 'target_artisan_id', 'attribution_showcase_video_id', 'customer_bundle_id', 'wants_recurring',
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
            $this->assertScheduleNotInPast($job);
        }
    }

    private function assertScheduleNotInPast(Job $job): void
    {
        if ($job->scheduled_at === null) {
            return;
        }

        if ($job->scheduled_at->isPast()) {
            throw ValidationException::withMessages([
                'schedule' => 'Scheduled date and time must be in the future.',
            ]);
        }
    }

    /**
     * Prefer artisans covering the job LGA (up to pool cap), then fill from the same state.
     *
     * @param  Collection<int, ArtisanProfile>  $rankedProfiles
     * @return Collection<int, ArtisanProfile>
     */
    private function selectDispatchPool(Collection $rankedProfiles, Job $job, ?int $excludeArtisanUserId = null): Collection
    {
        $cap = (int) config('jobs.broadcast_pool_size', 7);
        $lgaId = $job->lga_id !== null ? (int) $job->lga_id : null;
        $stateId = $job->state_id !== null ? (int) $job->state_id : null;

        $pool = $rankedProfiles;
        if ($excludeArtisanUserId !== null) {
            $pool = $pool->filter(fn (ArtisanProfile $p): bool => (int) $p->user_id !== $excludeArtisanUserId)->values();
        }

        $coversLga = function (ArtisanProfile $p) use ($lgaId): bool {
            if ($lgaId === null) {
                return false;
            }
            if ((int) ($p->base_lga_id ?? 0) === $lgaId) {
                return true;
            }
            $coverage = $p->coverage_lga_ids ?? [];

            return in_array($lgaId, array_map('intval', is_array($coverage) ? $coverage : []), true);
        };

        $inSameState = function (ArtisanProfile $p) use ($stateId): bool {
            return $stateId !== null && (int) ($p->base_state_id ?? 0) === $stateId;
        };

        $lgaArtisans = $pool->filter($coversLga)->values();
        $stateArtisans = $pool->filter(fn (ArtisanProfile $p): bool => $inSameState($p) && ! $coversLga($p))->values();

        $selected = collect();
        $seenUserIds = [];

        $take = function (ArtisanProfile $p) use (&$selected, &$seenUserIds, $cap): void {
            if ($selected->count() >= $cap) {
                return;
            }
            if (in_array((int) $p->user_id, $seenUserIds, true)) {
                return;
            }
            $selected->push($p);
            $seenUserIds[] = (int) $p->user_id;
        };

        foreach ($lgaArtisans as $profile) {
            $take($profile);
        }

        foreach ($stateArtisans as $profile) {
            if ($selected->count() >= $cap) {
                break;
            }
            $take($profile);
        }

        if ($selected->count() < $cap) {
            foreach ($pool as $profile) {
                if ($selected->count() >= $cap) {
                    break;
                }
                $take($profile);
            }
        }

        if ($selected->isEmpty()) {
            return $pool->take($cap);
        }

        return $selected;
    }
}
