<?php

namespace App\Policies;

use App\Enums\JobDispatchStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\User;

class JobPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Job $job): bool
    {
        if ((int) $job->customer_id === (int) $user->id) {
            return true;
        }

        if ($job->artisan_id && (int) $job->artisan_id === (int) $user->id) {
            return true;
        }

        return JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $user->id)
            ->exists();
    }

    public function update(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id && $job->isDraft();
    }

    public function publish(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id && $job->isDraft();
    }

    public function cancel(User $user, Job $job): bool
    {
        if ((int) $job->customer_id !== (int) $user->id) {
            return false;
        }

        return ! in_array($job->status, [JobStatus::Completed, JobStatus::Cancelled, JobStatus::Disputed], true);
    }

    public function reschedule(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && ! in_array($job->status, [JobStatus::Completed, JobStatus::Cancelled], true);
    }

    public function manageMedia(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id && $job->isDraft();
    }

    public function review(User $user, Job $job): bool
    {
        if ((int) $job->customer_id !== (int) $user->id) {
            return false;
        }

        if ($job->status !== JobStatus::Completed) {
            return false;
        }

        return ! $job->review()->exists();
    }

    public function respondOffer(User $user, Job $job): bool
    {
        return JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $user->id)
            ->where('status', JobDispatchStatus::Sent)
            ->exists();
    }

    public function workAsArtisan(User $user, Job $job): bool
    {
        return $job->artisan_id && (int) $job->artisan_id === (int) $user->id;
    }

    public function markArtisanArrival(User $user, Job $job): bool
    {
        return $this->workAsArtisan($user, $job)
            && $job->status === JobStatus::OnTheWay;
    }

    public function acknowledgeWorkStarted(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true);
    }

    public function confirmComplete(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && $job->status === JobStatus::InProgress;
    }
}
