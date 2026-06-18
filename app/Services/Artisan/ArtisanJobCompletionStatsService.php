<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Enums\JobStatus;
use App\Models\ArtisanProfile;

/**
 * Completed-job metrics — same source as admin Artisans "Total completions".
 */
final class ArtisanJobCompletionStatsService
{
    /**
     * @return array{completed_jobs_count: int, assigned_jobs_count: int, job_completion_rate_percent: int}
     */
    public function forProfile(ArtisanProfile $profile): array
    {
        if (
            isset($profile->completed_jobs_count, $profile->assigned_jobs_count)
            && is_numeric($profile->completed_jobs_count)
            && is_numeric($profile->assigned_jobs_count)
        ) {
            $completed = (int) $profile->completed_jobs_count;
            $assigned = (int) $profile->assigned_jobs_count;
        } else {
            $completed = (int) $profile->jobsAsAssignedArtisan()
                ->where('status', JobStatus::Completed->value)
                ->count();
            $assigned = (int) $profile->jobsAsAssignedArtisan()->count();
        }

        return [
            'completed_jobs_count' => $completed,
            'assigned_jobs_count' => $assigned,
            'job_completion_rate_percent' => $this->ratePercent($completed, $assigned),
        ];
    }

    public function ratePercent(int $completed, int $assigned): int
    {
        if ($assigned <= 0) {
            return 100;
        }

        return min(100, max(0, (int) round(($completed / $assigned) * 100)));
    }

    public function applyCountsQuery(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->withCount([
            'jobsAsAssignedArtisan as assigned_jobs_count',
            'jobsAsAssignedArtisan as completed_jobs_count' => static function ($q): void {
                $q->where('status', JobStatus::Completed->value);
            },
        ]);
    }

    public function appendToProfile(ArtisanProfile $profile): ArtisanProfile
    {
        $stats = $this->forProfile($profile);
        $profile->setAttribute('completed_jobs_count', $stats['completed_jobs_count']);
        $profile->setAttribute('assigned_jobs_count', $stats['assigned_jobs_count']);
        $profile->setAttribute('job_completion_rate_percent', $stats['job_completion_rate_percent']);

        return $profile;
    }
}
