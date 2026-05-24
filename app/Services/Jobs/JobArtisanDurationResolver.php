<?php

namespace App\Services\Jobs;

use App\Enums\JobEventName;
use App\Enums\JobStatus;
use App\Models\Job;
use Carbon\CarbonInterface;

class JobArtisanDurationResolver
{
    /**
     * Seconds between first transition to in_progress and job completion.
     */
    public function artisanDurationSeconds(Job $job): ?int
    {
        if ($job->completed_at === null) {
            return null;
        }

        $startedAt = $this->resolveInProgressStartedAt($job);
        if (! $startedAt instanceof CarbonInterface) {
            return null;
        }

        $seconds = (int) $startedAt->diffInSeconds($job->completed_at, false);

        return $seconds > 0 ? $seconds : null;
    }

    private function resolveInProgressStartedAt(Job $job): ?CarbonInterface
    {
        if ($job->relationLoaded('events')) {
            $fromEvents = $job->events
                ->filter(fn ($e) => $e->to_status === JobStatus::InProgress->value)
                ->sortBy('created_at')
                ->first();

            if ($fromEvents?->created_at) {
                return $fromEvents->created_at;
            }

            $handshake = $job->events
                ->filter(fn ($e) => $e->event === JobEventName::HandshakeResponded->value
                    && $e->to_status === JobStatus::InProgress->value)
                ->sortBy('created_at')
                ->first();

            if ($handshake?->created_at) {
                return $handshake->created_at;
            }
        }

        return null;
    }
}
