<?php

namespace App\Services\Jobs;

use App\Models\ArtisanProfile;
use App\Models\Job;
use Illuminate\Support\Collection;
use App\Enums\ArtisanProfileStatus;

class ArtisanPoolBuilder
{
    public function eligibleProfiles(Job $job): Collection
    {
        //|| ! $job->lga_id
        if (! $job->service_category_id ) {
            return collect();
        }

        return ArtisanProfile::query()
            ->where('profile_status', ArtisanProfileStatus::Approved->value)
            ->where('is_available', true)
            // Same user account may be an artisan: never offer their own booking.
            ->when(
                $job->customer_id,
                fn ($q, int $customerId) => $q->where('user_id', '!=', $customerId)
            )
            ->whereHas('services', function ($q) use ($job): void {
                $q->where('service_category_id', $job->service_category_id)
                    ->where('status', 'active');
            })
            // Remove coverage check for now
            // ->where(function ($q) use ($job): void {
            //     $lgaId = $job->lga_id;
            //     $q->where('base_lga_id', $lgaId)
            //         ->orWhereJsonContains('coverage_lga_ids', $lgaId);
            // })
            ->get();
    }
}
