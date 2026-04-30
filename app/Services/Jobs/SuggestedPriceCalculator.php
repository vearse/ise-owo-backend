<?php

namespace App\Services\Jobs;

use App\Models\Service;
use App\Models\ServicePackage;

class SuggestedPriceCalculator
{
    /**
     * @return array{suggested: string|null, duration_hours: string|null}
     */
    public function forJob(?Service $service, ?ServicePackage $package, ?string $durationHours): array
    {
        if ($package !== null) {
            return [
                'suggested' => (string) $package->price,
                'duration_hours' => (string) $package->estimated_hours,
            ];
        }

        if ($service === null) {
            return ['suggested' => null, 'duration_hours' => $durationHours];
        }

        $hours = $durationHours !== null ? (float) $durationHours : ($service->avg_hours !== null ? (float) $service->avg_hours : null);

        if ($service->price !== null && $hours !== null) {
            return [
                'suggested' => (string) round((float) $service->price * $hours, 2),
                'duration_hours' => (string) $hours,
            ];
        }

        if ($service->price !== null) {
            return [
                'suggested' => (string) $service->price,
                'duration_hours' => $hours !== null ? (string) $hours : null,
            ];
        }

        return ['suggested' => null, 'duration_hours' => $hours !== null ? (string) $hours : null];
    }
}
