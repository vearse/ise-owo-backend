<?php

namespace App\Services\Jobs;

use App\Enums\JobDispatchStatus;
use App\Enums\JobEventName;
use App\Enums\JobStatus;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\User;
use App\Services\Notifications\JobLifecycleNotifier;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BroadcastDispatcher
{
    public function __construct(
        private JobEventLogger $events,
        private JobLifecycleNotifier $jobNotifications,
        private JobStatusTransitionService $statusTransitions,
    ) {}

    /**
     * @param  Collection<int, ArtisanProfile>  $profiles
     * @return list<int> artisan user ids notified
     */
    public function dispatchToPool(Job $job, Collection $profiles, User $actor): array
    {
        $ttl = (int) config('jobs.dispatch_ttl_minutes', 60);
        $expiresAt = Carbon::now()->addMinutes($ttl);
        $notified = [];

        foreach ($profiles as $profile) {
            $uid = (int) $profile->user_id;
            JobDispatch::query()->create([
                'job_id' => $job->id,
                'artisan_id' => $uid,
                'status' => JobDispatchStatus::Sent,
                'sent_at' => now(),
                'expires_at' => $expiresAt,
            ]);
            $notified[] = $uid;
        }

        $this->statusTransitions->assertTransition($job, $job->status, JobStatus::Dispatching);
        $job->update(['status' => JobStatus::Dispatching]);

        $this->events->log($job, JobEventName::BroadcastStarted, $actor, JobStatus::Pending, JobStatus::Dispatching, [
            'pool_size' => count($notified),
        ]);

        foreach ($notified as $artisanId) {
            $this->events->log($job, JobEventName::DispatchSent, $actor, null, null, [
                'artisan_id' => $artisanId,
            ]);
        }

        $jobId = $job->id;
        $ids = $notified;
        DB::afterCommit(function () use ($jobId, $ids): void {
            $fresh = Job::query()->find($jobId);
            if ($fresh) {
                $this->jobNotifications->notifyArtisansDispatchOffered($fresh, $ids);
            }
        });

        return $notified;
    }

    /**
     * Send (or refresh) a single artisan job offer — same lifecycle as broadcast pool offers.
     */
    public function dispatchToArtisan(Job $job, ArtisanProfile $profile, User $actor): void
    {
        $uid = (int) $profile->user_id;
        abort_if($uid <= 0, 422, 'Artisan account is missing.');

        $ttl = (int) config('jobs.dispatch_ttl_minutes', 60);
        $expiresAt = Carbon::now()->addMinutes($ttl);

        $existing = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $uid)
            ->where('status', JobDispatchStatus::Sent)
            ->first();

        if ($existing instanceof JobDispatch) {
            $existing->update([
                'sent_at' => now(),
                'expires_at' => $expiresAt,
            ]);
        } else {
            JobDispatch::query()->create([
                'job_id' => $job->id,
                'artisan_id' => $uid,
                'status' => JobDispatchStatus::Sent,
                'sent_at' => now(),
                'expires_at' => $expiresAt,
            ]);
        }

        $current = $job->status instanceof JobStatus ? $job->status : JobStatus::from((string) $job->status);
        if ($current !== JobStatus::Dispatching) {
            $this->statusTransitions->assertTransition($job, $current, JobStatus::Dispatching, true);
            $job->update(['status' => JobStatus::Dispatching]);
        }

        $this->events->log($job, JobEventName::DispatchSent, $actor, null, null, [
            'artisan_id' => $uid,
            'admin_targeted' => true,
        ]);

        $jobId = $job->id;
        DB::afterCommit(function () use ($jobId, $uid): void {
            $fresh = Job::query()->find($jobId);
            if ($fresh) {
                $this->jobNotifications->notifyArtisansDispatchOffered($fresh, [$uid]);
            }
        });
    }
}
