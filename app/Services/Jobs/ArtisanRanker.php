<?php

namespace App\Services\Jobs;

use App\Models\ArtisanProfile;
use App\Models\Job;
use Illuminate\Support\Collection;

class ArtisanRanker
{
    private const TIER_WEIGHT = [
        'elite' => 40,
        'pro' => 30,
        'trusted' => 20,
        'experience' => 15,
        'starter' => 10,
    ];

    /**
     * @param  Collection<int, ArtisanProfile>  $profiles
     * @return Collection<int, ArtisanProfile>
     */
    public function rank(Collection $profiles, Job $job): Collection
    {
        $lgaId = $job->lga_id;

        return $profiles->sortByDesc(function (ArtisanProfile $p) use ($lgaId): float {
            $score = self::TIER_WEIGHT[$p->tier] ?? 0;
            $score += (float) $p->average_rating * 10;
            if ($lgaId && (int) $p->base_lga_id === (int) $lgaId) {
                $score += 15;
            }

            return $score;
        })->values();
    }
}
