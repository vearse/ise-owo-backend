<?php

namespace App\Policies;

use App\Enums\HandshakeStatus;
use App\Enums\JobDispatchStatus;
use App\Enums\JobPublicationStatus;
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
        if ($job->publication_status === JobPublicationStatus::Draft || $job->isDraft()) {
            return (int) $job->customer_id === (int) $user->id;
        }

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

    public function raiseDispute(User $user, Job $job): bool
    {
        if (! $job->isPublished()) {
            return false;
        }

        $uid = (int) $user->id;
        $participant = in_array($uid, [(int) $job->customer_id, (int) $job->artisan_id], true);
        if (! $participant) {
            return false;
        }

        $status = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        return in_array($status, [
            JobStatus::Accepted,
            JobStatus::OnTheWay,
            JobStatus::ArtisanArrived,
            JobStatus::InProgress,
            JobStatus::Completed,
        ], true);
    }

    public function viewDisputes(User $user, Job $job): bool
    {
        return $this->view($user, $job);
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

    public function cancelAsArtisan(User $user, Job $job): bool
    {
        if (! $job->artisan_id || (int) $job->artisan_id !== (int) $user->id) {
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

    public function updateReview(User $user, Job $job): bool
    {
        if ((int) $job->customer_id !== (int) $user->id) {
            return false;
        }

        if ($job->status !== JobStatus::Completed) {
            return false;
        }

        $review = $job->review;
        if (! $review) {
            return false;
        }

        return $review->created_at->greaterThan(now()->subDays(3));
    }

    public function respondOffer(User $user, Job $job): bool
    {
        if (! $job->isPublished()) {
            return false;
        }

        return JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $user->id)
            ->where('status', JobDispatchStatus::Sent)
            ->exists();
    }

    public function counterOffer(User $user, Job $job): bool
    {
        if (! $this->respondOffer($user, $job)) {
            return false;
        }

        $dispatch = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('artisan_id', $user->id)
            ->where('status', JobDispatchStatus::Sent)
            ->first();

        return $dispatch !== null;
    }

    public function workAsArtisan(User $user, Job $job): bool
    {
        return $job->isPublished()
            && $job->artisan_id
            && (int) $job->artisan_id === (int) $user->id;
    }

    public function markArtisanArrival(User $user, Job $job): bool
    {
        return $this->workAsArtisan($user, $job)
            && $job->status === JobStatus::OnTheWay;
    }

    public function acknowledgeWorkStarted(User $user, Job $job): bool
    {
        if ((int) $job->customer_id !== (int) $user->id) {
            return false;
        }
        if (! in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true)) {
            return false;
        }

        if ($job->handshake_pending_price !== null
            || $job->handshake_status === HandshakeStatus::AwaitingArtisan) {
            return false;
        }

        return true;
    }

    public function selectArtisanFromPool(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && $job->status === JobStatus::Dispatching
            && $job->customer_selects_artisan;
    }

    public function proposeHandshake(User $user, Job $job): bool
    {
        if ((int) $job->customer_id !== (int) $user->id) {
            return false;
        }

        if ($job->status === JobStatus::Dispatching) {
            return true;
        }

        return in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true);
    }

    public function acceptDispatchOffer(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && $job->status === JobStatus::Dispatching;
    }

    public function dismissDispatchHandshake(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && $job->status === JobStatus::Dispatching;
    }

    public function requestRedispatch(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && $job->isPublished()
            && $job->artisan_id !== null
            && in_array($job->status, [JobStatus::Accepted, JobStatus::OnTheWay, JobStatus::ArtisanArrived], true);
    }

    public function respondHandshake(User $user, Job $job): bool
    {
        if ($job->status === JobStatus::Dispatching) {
            return JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $user->id)
                ->where('status', JobDispatchStatus::Sent)
                ->where('handshake_status', HandshakeStatus::AwaitingArtisan)
                ->exists();
        }

        return $job->artisan_id !== null
            && (int) $job->artisan_id === (int) $user->id
            && in_array($job->status, [JobStatus::OnTheWay, JobStatus::ArtisanArrived], true);
    }

    public function confirmComplete(User $user, Job $job): bool
    {
        return (int) $job->customer_id === (int) $user->id
            && $job->status === JobStatus::InProgress;
    }

    public function raiseSos(User $user, Job $job): bool
    {
        if (! $job->isPublished()) {
            return false;
        }

        $uid = (int) $user->id;
        $participant = false;
        if ((int) $job->customer_id === $uid) {
            $participant = true;
        } elseif ($job->artisan_id && (int) $job->artisan_id === $uid) {
            $participant = true;
        }

        if (! $participant) {
            return false;
        }

        $status = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        return in_array($status, [
            JobStatus::Accepted,
            JobStatus::OnTheWay,
            JobStatus::ArtisanArrived,
            JobStatus::InProgress,
        ], true);
    }
}
