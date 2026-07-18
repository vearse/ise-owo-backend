<?php

namespace App\Services\Jobs;

use App\Enums\ArtisanProfileStatus;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Support\CustomerArtisanTierFilter;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ArtisanPoolBuilder
{
    public function __construct(
        private ArtisanCashLimitService $cashLimit,
    ) {}

    public function eligibleProfiles(Job $job): Collection
    {
        // || ! $job->lga_id
        if (! $job->service_category_id) {
            return collect();
        }

        $hiddenFromDiscovery = UserSetting::userIdsHiddenFromDiscovery();

        return ArtisanProfile::query()
            ->where('profile_status', ArtisanProfileStatus::Approved->value)
            ->where('is_available', true)
            ->when($hiddenFromDiscovery !== [], fn ($q) => $q->whereNotIn('user_id', $hiddenFromDiscovery))
            // Same user account may be an artisan: never offer their own booking.
            ->when(
                $job->customer_id,
                fn ($q, int $customerId) => $q->where('user_id', '!=', $customerId)
            )
            ->where(function ($q) use ($job): void {
                $categoryId = (int) $job->service_category_id;
                $q->whereHas('preferredCatalogService', fn ($s) => $s->where('service_category_id', $categoryId))
                    ->orWhereHas('services', function ($sq) use ($categoryId): void {
                        $sq->where('service_category_id', $categoryId)
                            ->where('status', 'active')
                            ->where('is_hidden_from_customers', false);
                    });
            })
            ->when($job->state_id !== null, fn ($q) => $q->where('base_state_id', $job->state_id))
            ->when($job->scheduled_at !== null, function ($q) use ($job): void {
                $at = $job->scheduled_at;
                if (! $at instanceof CarbonInterface) {
                    return;
                }
                $dow = $at->dayOfWeek;
                $q->whereDoesntHave('availability', function ($aq) use ($dow): void {
                    $aq->where('day_of_week', $dow)->where('is_available', false);
                });
            })
            ->with('availability')
            // Remove coverage check for now
            // ->where(function ($q) use ($job): void {
            //     $lgaId = $job->lga_id;
            //     $q->where('base_lga_id', $lgaId)
            //         ->orWhereJsonContains('coverage_lga_ids', $lgaId);
            // })
            ->get()
            ->filter(function (ArtisanProfile $profile) use ($job): bool {
                if ($this->cashLimit->isAcceptanceBlocked($profile)) {
                    return false;
                }

                if (! $job->customer_id) {
                    return true;
                }

                $customer = $job->relationLoaded('customer')
                    ? $job->customer
                    : User::query()->find($job->customer_id);

                if (! $customer instanceof User) {
                    return true;
                }

                $minTier = CustomerArtisanTierFilter::effectiveMinTierForUser($customer);

                return CustomerArtisanTierFilter::meetsMinimum($profile->tier, $minTier);
            })
            ->values();
    }
}
