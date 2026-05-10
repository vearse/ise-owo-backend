<?php

declare(strict_types=1);

namespace App\Services\Jobs;

use App\Enums\JobLifecyclePhase;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;

final class JobLifecycle
{
    /**
     * @return array<string, mixed>
     */
    public static function fulfillmentSignals(Job $job): array
    {
        $status = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
        $cluster = [
            JobStatus::OnTheWay,
            JobStatus::ArtisanArrived,
            JobStatus::InProgress,
            JobStatus::Accepted,
        ];

        $signals = ($job->needs_reschedule_ack ?? false)
            || $job->reschedule_requested_at !== null;
        $inCluster = in_array($status, $cluster, true);

        return [
            'reschedule_pending' => $inCluster && ($signals === true),
            'scheduled_at_changed' => $job->rescheduled_at !== null,
        ];
    }

    public static function lifecyclePhase(Job $job): JobLifecyclePhase
    {
        if ($job->publication_status === JobPublicationStatus::Draft || $job->isDraft()) {
            return JobLifecyclePhase::Draft;
        }

        $s = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        return match ($s) {
            JobStatus::Cancelled => JobLifecyclePhase::Cancelled,
            JobStatus::Completed => JobLifecyclePhase::Completed,
            JobStatus::Disputed => JobLifecyclePhase::Disputed,
            JobStatus::Accepted => JobLifecyclePhase::Accepted,
            JobStatus::OnTheWay,
            JobStatus::ArtisanArrived,
            JobStatus::InProgress => JobLifecyclePhase::InProgress,
            JobStatus::Pending,
            JobStatus::Dispatching => $job->artisan_id !== null
                ? JobLifecyclePhase::Assigned
                : JobLifecyclePhase::Queued,
        };
    }
}
