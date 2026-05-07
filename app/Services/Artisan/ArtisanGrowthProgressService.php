<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Enums\ArtisanGrowthTier;
use App\Models\ArtisanProfile;

/**
 * Pure progression logic: metrics + validated config → API payload shape.
 */
final class ArtisanGrowthProgressService
{
    public function __construct(
        private ArtisanGrowthConfigRepository $configRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(ArtisanProfile $profile): array
    {
        $this->configRepository->assertValid();

        $jobs = (int) $profile->total_jobs;
        $ratingRaw = $profile->average_rating;
        $rating = $ratingRaw === null ? null : (float) $ratingRaw;
        $certificationsCount = (int) $profile->certifications()->count();

        $tiers = $this->configRepository->tiers();
        $current = $this->resolveCurrentTier($tiers, $jobs, $rating, $certificationsCount);
        $next = $this->resolveNextTier($tiers, $current);
        $atMax = $next === null;

        $roadmap = $this->buildRoadmap($tiers, $current);
        $unmet = $next === null ? [] : $this->unmetForTier($tiers, $next, $jobs, $rating, $certificationsCount);
        $progressPercent = $next === null
            ? 100
            : $this->progressTowardTierPercent($tiers, $next, $jobs, $rating, $certificationsCount);

        return [
            'schema_version' => $this->configRepository->schemaVersion(),
            'tiers' => $tiers,
            'metrics' => [
                'jobs_completed' => $jobs,
                'rating' => $rating,
                'certifications_count' => $certificationsCount,
            ],
            'progress' => [
                'current_tier' => $current->value,
                'next_tier' => $next?->value,
                'is_at_max_tier' => $atMax,
                'toward_next_tier_percent' => $progressPercent,
                'roadmap' => $roadmap,
                'unmet_requirements' => $unmet,
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     */
    private function resolveCurrentTier(array $tiers, int $jobs, ?float $rating, int $certs): ArtisanGrowthTier
    {
        $current = ArtisanGrowthTier::Starter;
        foreach ($this->sortedTiersDescending($tiers) as $row) {
            $tier = ArtisanGrowthTier::from($row['id']);
            if ($this->meetsAllRequirements($row, $jobs, $rating, $certs)) {
                $current = $tier;
                break;
            }
        }

        return $current;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     */
    private function resolveNextTier(array $tiers, ArtisanGrowthTier $current): ?ArtisanGrowthTier
    {
        $order = $this->tierOrder($tiers, $current);
        foreach ($this->sortedTiersAscending($tiers) as $row) {
            $o = (int) $row['order'];
            if ($o > $order) {
                return ArtisanGrowthTier::from($row['id']);
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     * @return list<array<string, mixed>>
     */
    private function buildRoadmap(array $tiers, ArtisanGrowthTier $current): array
    {
        $currentOrder = $this->tierOrder($tiers, $current);
        $out = [];
        foreach ($this->sortedTiersAscending($tiers) as $row) {
            $order = (int) $row['order'];
            $state = match (true) {
                $order < $currentOrder => 'completed',
                $order === $currentOrder => 'current',
                default => 'locked',
            };
            $out[] = [
                'tier' => $row['id'],
                'order' => $order,
                'state' => $state,
                'label' => $row['label'],
                'icon' => $row['icon'],
                'summary' => $row['summary'],
                'roadmap_description' => $row['roadmap_description'] ?? null,
                'requirements' => $row['requirements'],
                'benefits' => $row['benefits'],
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     * @return list<array{type: string, required: float|int, current: float|int|null, satisfied: bool}>
     */
    private function unmetForTier(
        array $tiers,
        ArtisanGrowthTier $targetTier,
        int $jobs,
        ?float $rating,
        int $certs,
    ): array {
        $row = $this->findTierRow($tiers, $targetTier);
        $unmet = [];
        foreach ($row['requirements'] as $req) {
            $type = (string) $req['type'];
            $required = $req['value'];
            $satisfied = $this->requirementSatisfied($type, $required, $jobs, $rating, $certs);
            if (! $satisfied) {
                $current = match ($type) {
                    'min_jobs' => $jobs,
                    'min_rating' => $rating,
                    'min_certifications' => $certs,
                    default => null,
                };
                $unmet[] = [
                    'type' => $type,
                    'required' => is_float($required) || is_int($required) ? $required : (float) $required,
                    'current' => $current,
                    'satisfied' => false,
                ];
            }
        }

        return $unmet;
    }

    /**
     * Weighted progress toward the next tier: equal weight per requirement row in config
     * (only requirements with required > 0 contribute; divide by count of contributing rows).
     *
     * @param  list<array<string, mixed>>  $tiers
     */
    private function progressTowardTierPercent(
        array $tiers,
        ArtisanGrowthTier $targetTier,
        int $jobs,
        ?float $rating,
        int $certs,
    ): int {
        $row = $this->findTierRow($tiers, $targetTier);
        $fractions = [];
        foreach ($row['requirements'] as $req) {
            $type = (string) $req['type'];
            $required = is_numeric($req['value'] ?? null) ? (float) $req['value'] : 0.0;
            if ($required <= 0) {
                continue;
            }
            $fractions[] = $this->fractionForRequirement($type, $required, $jobs, $rating, $certs);
        }
        if ($fractions === []) {
            return 100;
        }
        $avg = array_sum($fractions) / count($fractions);

        return (int) round(min(1.0, max(0.0, $avg)) * 100);
    }

    private function fractionForRequirement(
        string $type,
        float $required,
        int $jobs,
        ?float $rating,
        int $certs,
    ): float {
        return match ($type) {
            'min_jobs' => min(1.0, $jobs / max(1e-9, $required)),
            'min_rating' => ($rating === null) ? 0.0 : min(1.0, $rating / max(1e-9, $required)),
            'min_certifications' => min(1.0, $certs / max(1e-9, $required)),
            default => 0.0,
        };
    }

    /**
     * @param  array<string, mixed>  $tierRow
     */
    private function meetsAllRequirements(array $tierRow, int $jobs, ?float $rating, int $certs): bool
    {
        foreach ($tierRow['requirements'] as $req) {
            $type = (string) $req['type'];
            $required = $req['value'];
            if (! is_numeric($required)) {
                return false;
            }
            if (! $this->requirementSatisfied($type, (float) $required, $jobs, $rating, $certs)) {
                return false;
            }
        }

        return true;
    }

    private function requirementSatisfied(
        string $type,
        float $required,
        int $jobs,
        ?float $rating,
        int $certs,
    ): bool {
        return match ($type) {
            'min_jobs' => $jobs >= (int) $required,
            'min_rating' => $required <= 0 ? true : ($rating !== null && $rating >= $required),
            'min_certifications' => $certs >= (int) $required,
            default => false,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     * @return list<array<string, mixed>>
     */
    private function sortedTiersDescending(array $tiers): array
    {
        $copy = $tiers;
        usort($copy, fn (array $a, array $b): int => ((int) $b['order']) <=> ((int) $a['order']));

        return $copy;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     * @return list<array<string, mixed>>
     */
    private function sortedTiersAscending(array $tiers): array
    {
        $copy = $tiers;
        usort($copy, fn (array $a, array $b): int => ((int) $a['order']) <=> ((int) $b['order']));

        return $copy;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     */
    private function tierOrder(array $tiers, ArtisanGrowthTier $tier): int
    {
        return (int) $this->findTierRow($tiers, $tier)['order'];
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     * @return array<string, mixed>
     */
    private function findTierRow(array $tiers, ArtisanGrowthTier $tier): array
    {
        $needle = $tier->value;
        foreach ($tiers as $row) {
            if (($row['id'] ?? null) === $needle) {
                return $row;
            }
        }

        throw new \RuntimeException('Tier row not found: '.$needle);
    }
}
