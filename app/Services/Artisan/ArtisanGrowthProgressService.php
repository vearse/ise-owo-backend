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

        $profile->loadMissing('services:id,artisan_profile_id,years_experience');

        $jobs = (int) $profile->total_jobs;
        $ratingRaw = $profile->average_rating;
        $rating = $ratingRaw === null ? null : (float) $ratingRaw;
        $certificationsCount = (int) $profile->certifications()->count();
        $verifiedCertificationsCount = (int) $profile->certifications()
            ->where('verification_status', 'verified')
            ->count();
        $yearsExperience = $this->resolveYearsExperience($profile);
        $verifiedServiceYears = $this->resolveVerifiedServiceYearsExperience($profile);

        $tiers = $this->configRepository->tiers();
        $current = $this->resolveCurrentTier($tiers, $jobs, $rating, $certificationsCount, $verifiedCertificationsCount, $yearsExperience, $profile);
        $next = $this->resolveNextTier($tiers, $current);
        $atMax = $next === null;

        $roadmap = $this->buildRoadmap($tiers, $current);
        $unmet = $next === null
            ? []
            : $this->unmetForTier($tiers, $next, $jobs, $rating, $certificationsCount, $verifiedCertificationsCount, $yearsExperience, $profile);
        $progressPercent = $next === null
            ? 100
            : $this->progressTowardTierPercent($tiers, $next, $jobs, $rating, $certificationsCount, $verifiedCertificationsCount, $yearsExperience, $profile);

        return [
            'schema_version' => $this->configRepository->schemaVersion(),
            'tiers' => $tiers,
            'metrics' => [
                'jobs_completed' => $jobs,
                'rating' => $rating,
                'certifications_count' => $certificationsCount,
                'verified_certifications_count' => $verifiedCertificationsCount,
                'years_experience' => $yearsExperience,
                'verified_service_years_experience' => $verifiedServiceYears,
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

    private function resolveYearsExperience(ArtisanProfile $profile): int
    {
        $fromProfile = (int) ($profile->years_experience ?? 0);
        $fromServices = (int) $profile->services->max('years_experience');

        return max($fromProfile, $fromServices);
    }

    /**
     * Years on a service row that has an admin-verified certification linked to that offering.
     */
    public function resolveVerifiedServiceYearsExperience(ArtisanProfile $profile): int
    {
        $profile->loadMissing([
            'services:id,artisan_profile_id,years_experience',
            'certifications' => fn ($q) => $q
                ->where('verification_status', 'verified')
                ->select('id', 'artisan_profile_id', 'artisan_service_id'),
        ]);

        $verifiedServiceIds = $profile->certifications
            ->pluck('artisan_service_id')
            ->filter(fn ($id) => $id !== null && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($verifiedServiceIds === []) {
            return 0;
        }

        $max = $profile->services
            ->filter(fn ($service) => in_array((int) $service->id, $verifiedServiceIds, true))
            ->max('years_experience');

        return $max !== null ? (int) $max : 0;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     */
    private function resolveCurrentTier(
        array $tiers,
        int $jobs,
        ?float $rating,
        int $certs,
        int $verifiedCerts,
        int $yearsExperience,
        ArtisanProfile $profile,
    ): ArtisanGrowthTier {
        $current = ArtisanGrowthTier::Starter;
        foreach ($this->sortedTiersDescending($tiers) as $row) {
            $tier = ArtisanGrowthTier::from($row['id']);
            if ($this->meetsAllRequirements($row, $jobs, $rating, $certs, $verifiedCerts, $yearsExperience, $profile)) {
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
        int $verifiedCerts,
        int $yearsExperience,
        ArtisanProfile $profile,
    ): array {
        $row = $this->findTierRow($tiers, $targetTier);
        $unmet = [];
        foreach ($row['requirements'] as $req) {
            $type = (string) $req['type'];
            $required = $req['value'];
            $satisfied = $this->requirementSatisfied($type, $required, $jobs, $rating, $certs, $verifiedCerts, $yearsExperience, $profile);
            if (! $satisfied) {
                $current = match ($type) {
                    'min_jobs' => $jobs,
                    'min_rating' => $rating,
                    'min_certifications', 'min_verified_certifications' => $verifiedCerts,
                    'min_years_experience' => $yearsExperience,
                    'experience_tier' => null,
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
     * @param  list<array<string, mixed>>  $tiers
     */
    private function progressTowardTierPercent(
        array $tiers,
        ArtisanGrowthTier $targetTier,
        int $jobs,
        ?float $rating,
        int $certs,
        int $verifiedCerts,
        int $yearsExperience,
        ArtisanProfile $profile,
    ): int {
        $row = $this->findTierRow($tiers, $targetTier);
        $fractions = [];
        foreach ($row['requirements'] as $req) {
            $type = (string) $req['type'];
            $required = is_numeric($req['value'] ?? null) ? (float) $req['value'] : 0.0;
            if ($required <= 0 && $type !== 'experience_tier') {
                continue;
            }
            $fractions[] = $this->fractionForRequirement($type, $required, $jobs, $rating, $certs, $verifiedCerts, $yearsExperience, $profile);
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
        int $verifiedCerts,
        int $yearsExperience,
        ArtisanProfile $profile,
    ): float {
        if ($type === 'experience_tier') {
            return $this->meetsExperienceTier($jobs, $verifiedCerts, $profile) ? 1.0 : max(
                min(1.0, $jobs / max(1e-9, (float) $this->experienceJobsPath())),
                min(1.0, $this->resolveVerifiedServiceYearsExperience($profile) / max(1e-9, (float) $this->experienceYearsPath())),
                min(1.0, $verifiedCerts / max(1e-9, (float) $this->experienceVerifiedCertsPath())),
            );
        }

        return match ($type) {
            'min_jobs' => min(1.0, $jobs / max(1e-9, $required)),
            'min_rating' => ($rating === null) ? 0.0 : min(1.0, $rating / max(1e-9, $required)),
            'min_certifications' => min(1.0, $certs / max(1e-9, $required)),
            'min_verified_certifications' => min(1.0, $verifiedCerts / max(1e-9, $required)),
            'min_years_experience' => min(1.0, $yearsExperience / max(1e-9, $required)),
            default => 0.0,
        };
    }

    /**
     * @param  array<string, mixed>  $tierRow
     */
    private function meetsAllRequirements(
        array $tierRow,
        int $jobs,
        ?float $rating,
        int $certs,
        int $verifiedCerts,
        int $yearsExperience,
        ArtisanProfile $profile,
    ): bool {
        foreach ($tierRow['requirements'] as $req) {
            $type = (string) $req['type'];
            $required = $req['value'];
            if (! is_numeric($required)) {
                return false;
            }
            if (! $this->requirementSatisfied($type, (float) $required, $jobs, $rating, $certs, $verifiedCerts, $yearsExperience, $profile)) {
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
        int $verifiedCerts,
        int $yearsExperience,
        ArtisanProfile $profile,
    ): bool {
        if ($type === 'experience_tier') {
            return $this->meetsExperienceTier($jobs, $verifiedCerts, $profile);
        }

        return match ($type) {
            'min_jobs' => $jobs >= (int) $required,
            'min_rating' => $required <= 0 ? true : ($rating !== null && $rating >= $required),
            'min_certifications' => $certs >= (int) $required,
            'min_verified_certifications' => $verifiedCerts >= (int) $required,
            'min_years_experience' => $yearsExperience >= (int) $required,
            default => false,
        };
    }

    private function meetsExperienceTier(int $jobs, int $verifiedCerts, ArtisanProfile $profile): bool
    {
        if ($jobs >= $this->experienceJobsPath()) {
            return true;
        }

        return $this->resolveVerifiedServiceYearsExperience($profile) >= $this->experienceYearsPath()
            && $verifiedCerts >= $this->experienceVerifiedCertsPath();
    }

    private function experienceJobsPath(): int
    {
        $v = config('artisan_growth.experience.jobs_path');

        return is_int($v) ? $v : 5;
    }

    private function experienceYearsPath(): int
    {
        $v = config('artisan_growth.experience.years_path');

        return is_int($v) ? $v : 4;
    }

    private function experienceVerifiedCertsPath(): int
    {
        $v = config('artisan_growth.experience.verified_certifications_path');

        return is_int($v) ? $v : 1;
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
