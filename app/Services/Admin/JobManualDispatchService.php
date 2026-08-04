<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ArtisanProfileStatus;
use App\Enums\JobDispatchEventSource;
use App\Enums\JobDispatchStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\JobDispatchEvent;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Jobs\ArtisanPoolBuilder;
use App\Services\Jobs\BroadcastDispatcher;
use App\Services\Jobs\JobBookingService;
use App\Services\Jobs\JobStatusTransitionService;
use App\Support\ApiUserFormatter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class JobManualDispatchService
{
    public function __construct(
        private ArtisanPoolBuilder $pool,
        private ArtisanDispatchScorer $scorer,
        private JobStatusTransitionService $transitions,
        private AuditService $audit,
        private BroadcastDispatcher $broadcaster,
        private JobBookingService $bookings,
    ) {}

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateUnassignedJobs(int $perPage = 25): LengthAwarePaginator
    {
        $paginator = Job::query()
            ->where('publication_status', JobPublicationStatus::Published)
            ->whereNull('artisan_id')
            ->whereNotIn('status', [JobStatus::Completed, JobStatus::Cancelled, JobStatus::Disputed])
            ->with(['customer:id,name', 'service:id,name', 'serviceCategory:id,name', 'state:id,name', 'lga:id,name'])
            ->orderByDesc('id')
            ->paginate(max(5, min(50, $perPage)))
            ->withQueryString();

        return $paginator->through(fn (Job $job): array => [
            'id' => $job->id,
            'uuid' => $job->uuid,
            'title' => $job->title ?? '#'.$job->id,
            'status' => $job->status instanceof JobStatus ? $job->status->value : (string) $job->status,
            'customer_name' => $job->customer?->name ?? '—',
            'service_name' => $job->service?->name ?? '—',
            'state_id' => $job->state_id,
            'state_name' => $job->state?->name,
            'lga_name' => $job->lga?->name,
            'created_at' => optional($job->created_at)->toIso8601String(),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function candidatesForJob(Job $job, ?int $stateFilter = null): Collection
    {
        $profiles = $this->pool->eligibleProfiles($job, $stateFilter)
            ->loadMissing(['user:id,name,avatar,phone', 'availability', 'baseState:id,name', 'baseLga:id,name'])
            ->take(80);

        $scoredByProfile = $this->scorer->score($job, $profiles->values())->keyBy('profile_id');
        $openOffers = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('status', JobDispatchStatus::Sent)
            ->pluck('artisan_id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        return $profiles
            ->map(function (ArtisanProfile $profile) use ($scoredByProfile, $openOffers): array {
                $user = $profile->user;
                $extra = $scoredByProfile->get($profile->id);
                $userId = $profile->user_id !== null ? (int) $profile->user_id : null;

                return [
                    'profile_id' => $profile->id,
                    'user_id' => $userId,
                    'name' => $user?->name ?? '—',
                    'phone' => $user?->phone,
                    'avatar_url' => $user ? ApiUserFormatter::publicAvatarUrl($user->avatar) : null,
                    'tier' => $profile->tier,
                    'average_rating' => $profile->average_rating !== null ? (string) $profile->average_rating : null,
                    'total_jobs' => (int) ($profile->total_jobs ?? 0),
                    'total_reviews' => (int) ($profile->total_reviews ?? 0),
                    'years_experience' => (int) ($profile->years_experience ?? 0),
                    'is_available' => (bool) $profile->is_available,
                    'base_state_name' => $profile->baseState?->name,
                    'base_lga_name' => $profile->baseLga?->name,
                    'score' => (int) ($extra['score'] ?? 0),
                    'score_breakdown' => $extra['score_breakdown'] ?? [
                        'category_match' => 1,
                        'distance' => 0,
                        'availability' => 0,
                        'rating' => 0,
                        'recent_load_penalty' => 0,
                    ],
                    'offer_sent' => $userId !== null && isset($openOffers[$userId]),
                ];
            })
            ->sortByDesc('score')
            ->values();
    }

    public function redispatch(Job $job, Admin|User $actor): Job
    {
        if ($job->publication_status !== JobPublicationStatus::Published) {
            abort(422, 'Job is not published.');
        }

        if ($job->artisan_id !== null) {
            abort(422, 'Job already has an assigned artisan.');
        }

        if (in_array($job->status, [JobStatus::Completed, JobStatus::Cancelled, JobStatus::Disputed], true)) {
            abort(422, 'Job cannot be redispatched in this state.');
        }

        abort_unless(
            in_array($job->status, [JobStatus::Pending, JobStatus::Dispatching], true),
            422,
            'Job can only be reopened for dispatch while queued.'
        );

        $customer = $job->customer()->first();
        abort_if(! $customer, 422, 'Job customer is missing.');

        $profiles = $this->pool->eligibleProfiles($job)->take(80);

        DB::transaction(function () use ($job, $customer, $actor, $profiles): void {
            $current = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
            $this->transitions->assertTransition($job, $current, JobStatus::Dispatching, true);
            $job->status = JobStatus::Dispatching;
            $job->save();

            if ($profiles->isNotEmpty()) {
                $this->broadcaster->dispatchToPool($job, $profiles, $customer);
            }

            $this->audit->log(
                action: 'job.admin_redispatched',
                auditable: $job,
                actor: $actor,
                metadata: ['from_status' => $current->value],
            );
        });

        return $job->fresh(['customer:id,name', 'service:id,name', 'serviceCategory:id,name', 'dispatches.artisan']);
    }

    /**
     * Admin sends a job offer to one artisan (same mobile offer flow — artisan must accept).
     */
    public function sendOfferToArtisan(Job $job, User $artisanUser, Admin|User $actor): Job
    {
        if ($job->customer_id !== null && $job->customer_id === $artisanUser->id) {
            abort(422, 'Customer cannot receive an offer as artisan.');
        }

        if ($artisanUser->user_type !== UserType::Artisan) {
            abort(422, 'Selected account is not an artisan.');
        }

        $profile = ArtisanProfile::query()->where('user_id', $artisanUser->id)->first();

        abort_if(! $profile, 422, 'Artisan profile missing.');
        abort_if($profile->profile_status !== ArtisanProfileStatus::Approved->value, 422, 'Artisan profile is not approved.');
        abort_if($job->artisan_id !== null, 422, 'Job already has an assigned artisan.');

        if ($job->publication_status !== JobPublicationStatus::Published) {
            abort(422, 'Job is not published.');
        }

        if (in_array($job->status, [JobStatus::Completed, JobStatus::Cancelled, JobStatus::Disputed], true)) {
            abort(422, 'Job cannot receive offers in this state.');
        }

        abort_unless(
            in_array($job->status, [JobStatus::Pending, JobStatus::Dispatching], true),
            422,
            'Job can only receive offers while queued.'
        );

        $customer = $job->customer()->first();
        abort_if(! $customer, 422, 'Job customer is missing.');

        DB::transaction(function () use ($job, $artisanUser, $actor, $customer, $profile): void {
            $this->broadcaster->dispatchToArtisan($job, $profile, $customer);

            JobDispatchEvent::query()->create([
                'job_id' => $job->id,
                'admin_id' => $actor instanceof Admin ? $actor->id : null,
                'artisan_user_id' => $artisanUser->id,
                'source' => JobDispatchEventSource::Manual,
                'payload' => [
                    'action' => 'offer_sent',
                    'actor_user_id' => $actor instanceof User ? $actor->id : null,
                ],
            ]);

            $this->audit->log(
                action: 'job.admin_offer_sent',
                auditable: $job,
                actor: $actor,
                metadata: ['artisan_user_id' => $artisanUser->id],
            );
        });

        return $job->fresh(['customer:id,name', 'service:id,name', 'serviceCategory:id,name', 'dispatches']);
    }

    /**
     * @deprecated Use sendOfferToArtisan — kept for route compatibility.
     */
    public function assignArtisan(Job $job, User $artisanUser, Admin|User $actor): Job
    {
        return $this->sendOfferToArtisan($job, $artisanUser, $actor);
    }

    /**
     * Admin accepts on the artisan's behalf: ensure an open offer exists, then assign the job.
     */
    public function acceptForArtisan(Job $job, User $artisanUser, Admin|User $actor): Job
    {
        $this->sendOfferToArtisan($job, $artisanUser, $actor);

        $accepted = $this->bookings->adminForceAcceptDispatch($job->fresh(), $artisanUser);

        $this->audit->log(
            action: 'job.admin_offer_accepted',
            auditable: $accepted,
            actor: $actor,
            metadata: ['artisan_user_id' => $artisanUser->id],
        );

        JobDispatchEvent::query()->create([
            'job_id' => $accepted->id,
            'admin_id' => $actor instanceof Admin ? $actor->id : null,
            'artisan_user_id' => $artisanUser->id,
            'source' => JobDispatchEventSource::Manual,
            'payload' => [
                'action' => 'offer_accepted',
                'actor_user_id' => $actor instanceof User ? $actor->id : null,
            ],
        ]);

        return $accepted->fresh(['customer:id,name', 'service:id,name', 'serviceCategory:id,name', 'dispatches']);
    }
}
