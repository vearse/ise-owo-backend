<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\JobStatus;
use App\Models\ArtisanProfile;
use App\Models\Job;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Explainable synchronous scoring for dispatch candidates.
 */
final class ArtisanDispatchScorer
{
    /** @return Collection<int, array<string, mixed>> */
    public function score(Job $job, Collection $profiles): Collection
    {
        $loads = $this->inFlightCountsByUserId($profiles->pluck('user_id')->filter()->all());

        return $profiles->map(function (ArtisanProfile $profile) use ($job, $loads): array {
            $breakdown = [
                'category_match' => 1,
                'distance' => $this->distancePoints($job, $profile),
                'availability' => $this->availabilityPoints($profile, $job),
                'rating' => $this->ratingPoints($profile),
                'recent_load_penalty' => $this->loadPenaltyPoints($profile, $loads),
            ];
            $score = max(
                0,
                (int) round(
                    $breakdown['distance']
                    + $breakdown['availability']
                    + $breakdown['rating']
                    + $breakdown['recent_load_penalty']
                )
            );

            return [
                'profile_id' => $profile->id,
                'user_id' => $profile->user_id,
                'score' => $score,
                'score_breakdown' => $breakdown,
            ];
        })->sortByDesc('score')->values();
    }

    private function distancePoints(Job $job, ArtisanProfile $profile): float
    {
        $max = 40.0;
        if ($job->lga_id === null) {
            return 10.0;
        }
        if ((int) $profile->base_lga_id === (int) $job->lga_id) {
            return $max;
        }
        $coverage = $profile->coverageLgas();

        return in_array((int) $job->lga_id, array_map('intval', $coverage), true) ? 30.0 : 15.0;
    }

    private function availabilityPoints(ArtisanProfile $profile, Job $job): float
    {
        if (! $profile->is_available) {
            return 0.0;
        }
        if ($job->scheduled_at instanceof CarbonInterface) {
            if ($this->isMarkedUnavailableThatWeekday($profile, $job->scheduled_at->dayOfWeek)) {
                return 0.0;
            }

            return 18.0;
        }

        return 20.0;
    }

    /** Artisan saved that weekday as unavailable in weekly schedule. */
    private function isMarkedUnavailableThatWeekday(ArtisanProfile $profile, int $dayOfWeek): bool
    {
        $rows = $profile->relationLoaded('availability')
            ? $profile->availability
            : $profile->availability()->get();
        $row = $rows->firstWhere('day_of_week', $dayOfWeek);

        return $row !== null && ! $row->is_available;
    }

    private function ratingPoints(ArtisanProfile $profile): float
    {
        $avg = $profile->average_rating !== null ? (float) $profile->average_rating : 3.5;
        $reviews = (int) ($profile->total_reviews ?? 0);
        $damp = min(1.0, $reviews / 10.0);
        $normalized = (($avg / 5.0) * 20.0) * max(0.35, $damp);

        return round($normalized, 2);
    }

    /** @param array<int, int> $loads user_id => count */
    private function loadPenaltyPoints(ArtisanProfile $profile, array $loads): float
    {
        $uid = $profile->user_id;
        if (! $uid) {
            return 0.0;
        }
        $n = $loads[(int) $uid] ?? 0;
        if ($n <= 0) {
            return 0.0;
        }
        $penalty = min(10.0, $n * 3.0);

        return -round($penalty, 2);
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, int>
     */
    private function inFlightCountsByUserId(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }
        $active = [
            JobStatus::Accepted->value,
            JobStatus::OnTheWay->value,
            JobStatus::ArtisanArrived->value,
            JobStatus::InProgress->value,
        ];

        /** @var Collection<int, \stdClass> $rows */
        $rows = Job::query()
            ->selectRaw('artisan_id as uid, count(*) as c')
            ->whereIn('artisan_id', $userIds)
            ->whereIn('status', $active)
            ->groupBy('artisan_id')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->uid] = (int) $row->c;
        }

        return $out;
    }
}
