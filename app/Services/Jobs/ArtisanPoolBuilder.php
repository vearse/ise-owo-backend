<?php

namespace App\Services\Jobs;

use App\Enums\ArtisanProfileStatus;
use App\Enums\UserType;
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

    /**
     * Direct bookings: validate the chosen artisan can serve this job category without pool/ranking filters
     * (state coverage, cash-limit blocks, etc.). Customers may still publish; acceptance is gated separately.
     */
    public function resolveDirectTargetProfile(Job $job, User $targetUser): ?ArtisanProfile
    {
        if (! $job->service_category_id) {
            return null;
        }

        if ((int) $targetUser->id === (int) $job->customer_id) {
            return null;
        }

        if ($targetUser->user_type !== UserType::Artisan) {
            return null;
        }

        $hiddenFromDiscovery = UserSetting::userIdsHiddenFromDiscovery();
        if (in_array((int) $targetUser->id, $hiddenFromDiscovery, true)) {
            return null;
        }

        $profile = ArtisanProfile::query()
            ->where('user_id', $targetUser->id)
            ->where('profile_status', ArtisanProfileStatus::Approved->value)
            ->where('is_available', true)
            ->first();

        if (! $profile instanceof ArtisanProfile) {
            return null;
        }

        $categoryId = (int) $job->service_category_id;
        $offersCategory = $profile->services()
            ->where('service_category_id', $categoryId)
            ->where('status', 'active')
            ->where('is_hidden_from_customers', false)
            ->exists()
            || $profile->preferredCatalogService()
                ->where('service_category_id', $categoryId)
                ->exists();

        if (! $offersCategory) {
            return null;
        }

        if ($job->customer_id) {
            $customer = $job->relationLoaded('customer')
                ? $job->customer
                : User::query()->find($job->customer_id);

            if ($customer instanceof User) {
                $minTier = CustomerArtisanTierFilter::effectiveMinTierForUser($customer);
                if (! CustomerArtisanTierFilter::meetsMinimum($profile->tier, $minTier)) {
                    return null;
                }
            }
        }

        return $profile;
    }

    public function eligibleProfiles(Job $job, ?int $stateFilter = null): Collection
    {
        // || ! $job->lga_id
        if (! $job->service_category_id) {
            return collect();
        }

        $hiddenFromDiscovery = UserSetting::userIdsHiddenFromDiscovery();
        $stateId = $this->resolveStateFilter($job, $stateFilter);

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
            ->when($stateId !== null, fn ($q) => $q->where('base_state_id', $stateId))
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

    /**
     * @param  int|null  $stateFilter  null = job state, 0 = all states, >0 = specific state
     */
    private function resolveStateFilter(Job $job, ?int $stateFilter): ?int
    {
        if ($stateFilter === 0) {
            return null;
        }

        if ($stateFilter !== null && $stateFilter > 0) {
            return $stateFilter;
        }

        return $job->state_id !== null ? (int) $job->state_id : null;
    }
}
