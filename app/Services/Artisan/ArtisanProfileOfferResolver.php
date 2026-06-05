<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Job;
use App\Models\ServicePackage;

/**
 * Resolves the price an artisan lists on their profile for a given job's service/package.
 */
final class ArtisanProfileOfferResolver
{
    public function resolveForJob(ArtisanProfile $profile, Job $job): ?string
    {
        if ($job->service_id === null) {
            return null;
        }

        if (! $profile->relationLoaded('services')) {
            $profile->load(['services' => fn ($q) => $q->where('status', 'active')->with('packages')]);
        }

        /** @var ArtisanService|null $artisanService */
        $artisanService = $profile->services
            ->first(fn (ArtisanService $s): bool => (int) $s->service_id === (int) $job->service_id);

        if ($artisanService === null) {
            return null;
        }

        if ($job->service_package_id !== null) {
            $catalogPackage = ServicePackage::query()->find($job->service_package_id);
            if ($catalogPackage === null) {
                return null;
            }

            $needle = strtolower(trim((string) $catalogPackage->name));
            $match = $artisanService->packages
                ->where('is_active', true)
                ->first(fn ($pkg): bool => strtolower(trim((string) $pkg->name)) === $needle);

            if ($match === null) {
                return null;
            }

            return (string) $match->price;
        }

        if ($artisanService->price_type !== 'negotiable' && $artisanService->price_amount !== null) {
            return (string) $artisanService->price_amount;
        }

        $firstPackage = $artisanService->packages
            ->where('is_active', true)
            ->sortBy('sort_order')
            ->first();

        return $firstPackage !== null ? (string) $firstPackage->price : null;
    }
}
