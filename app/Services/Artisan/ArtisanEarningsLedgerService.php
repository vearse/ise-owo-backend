<?php

namespace App\Services\Artisan;

use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArtisanEarningsLedgerService
{
    public function __construct(
        private ArtisanEarningsBreakdownService $breakdown,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(ArtisanProfile $profile, int $limit = 10): array
    {
        $limit = min(20, max(1, $limit));

        $rows = ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->with([
                'job:id,uuid,title,area,street_address,service_category_id',
                'job.serviceCategory:id,name,icon',
                'job.jobPayment:id,job_id,payment_method',
            ])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return $rows->map(fn (ArtisanEarning $e) => $this->breakdown->formatEarning($e))->all();
    }

    public function history(ArtisanProfile $profile, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(50, max(5, $perPage));

        return ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->with([
                'job:id,uuid,title,area,street_address,service_category_id',
                'job.serviceCategory:id,name,icon',
                'job.jobPayment:id,job_id,payment_method',
            ])
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->through(fn (ArtisanEarning $e) => $this->breakdown->formatEarning($e));
    }
}
