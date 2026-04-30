<?php

namespace App\Services\Artisan;

use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArtisanEarningsLedgerService
{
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
            ])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return $rows->map(fn (ArtisanEarning $e) => $this->formatRow($e))->all();
    }

    public function history(ArtisanProfile $profile, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(50, max(5, $perPage));

        return ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->with([
                'job:id,uuid,title,area,street_address,service_category_id',
                'job.serviceCategory:id,name,icon',
            ])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRow(ArtisanEarning $e): array
    {
        $job = $e->job;
        $cat = $job?->serviceCategory;

        return [
            'id' => $e->id,
            'status' => $e->status,
            'net_amount' => number_format((float) $e->net_amount, 2, '.', ''),
            'gross_amount' => number_format((float) $e->gross_amount, 2, '.', ''),
            'created_at' => $e->created_at?->toIso8601String(),
            'job' => $job ? [
                'uuid' => $job->uuid,
                'title' => $job->title,
                'area' => $job->area,
                'street_address' => $job->street_address,
            ] : null,
            'service_category' => $cat ? [
                'id' => $cat->id,
                'name' => $cat->name,
                'icon' => $cat->icon,
            ] : null,
        ];
    }
}
