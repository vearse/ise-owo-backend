<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ArtisanProfileStatus;
use App\Enums\JobDispatchEventSource;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\JobDispatchEvent;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Jobs\ArtisanPoolBuilder;
use App\Services\Jobs\BroadcastDispatcher;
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
            ->with(['customer:id,name', 'service:id,name', 'serviceCategory:id,name'])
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
            'created_at' => optional($job->created_at)->toIso8601String(),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function candidatesForJob(Job $job): Collection
    {
        $profiles = $this->pool->eligibleProfiles($job)
            ->loadMissing(['user:id,name,avatar', 'availability'])
            ->take(80);

        $scoredByProfile = $this->scorer->score($job, $profiles->values())->keyBy('profile_id');

        return $profiles
            ->map(function (ArtisanProfile $profile) use ($scoredByProfile): array {
                $user = $profile->user;
                $extra = $scoredByProfile->get($profile->id);

                return [
                    'profile_id' => $profile->id,
                    'user_id' => $profile->user_id,
                    'name' => $user?->name ?? '—',
                    'avatar_url' => $user ? ApiUserFormatter::publicAvatarUrl($user->avatar) : null,
                    'score' => (int) ($extra['score'] ?? 0),
                    'score_breakdown' => $extra['score_breakdown'] ?? [
                        'category_match' => 1,
                        'distance' => 0,
                        'availability' => 0,
                        'rating' => 0,
                        'recent_load_penalty' => 0,
                    ],
                ];
            })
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

    public function assignArtisan(Job $job, User $artisanUser, Admin|User $actor): Job
    {
        if ($job->customer_id !== null && $job->customer_id === $artisanUser->id) {
            abort(422, 'Customer cannot be assigned as artisan.');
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
            abort(422, 'Job cannot be assigned in this state.');
        }

        abort_unless(
            in_array($job->status, [JobStatus::Pending, JobStatus::Dispatching], true),
            422,
            'Job can only be manually assigned while queued.'
        );

        $statusBefore = $job->status instanceof JobStatus ? $job->status->value : (string) $job->status;

        DB::transaction(function () use ($job, $artisanUser, $actor, $statusBefore): void {
            $current = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
            $this->transitions->assertTransition($job, $current, JobStatus::Accepted, true);
            $job->status = JobStatus::Accepted;

            $job->artisan()->associate($artisanUser);

            $job->save();

            JobDispatchEvent::query()->create([
                'job_id' => $job->id,
                'admin_id' => $actor instanceof Admin ? $actor->id : null,
                'artisan_user_id' => $artisanUser->id,
                'source' => JobDispatchEventSource::Manual,
                'payload' => [
                    'status_before' => $statusBefore,
                    'actor_user_id' => $actor instanceof User ? $actor->id : null,
                ],
            ]);

            $this->audit->log(
                action: 'job.manual_assigned',
                auditable: $job,
                actor: $actor,
                metadata: ['artisan_user_id' => $artisanUser->id],
            );
        });

        return $job->fresh(['customer:id,name', 'service:id,name', 'serviceCategory:id,name']);
    }
}
