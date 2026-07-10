<?php

namespace App\Services\Artisan;

use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use App\Support\Money;

class ArtisanEarningsBreakdownService
{
    public function aggregates(ArtisanProfile $profile): array
    {
        $pendingKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', 'pending')
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        $availableEarningsKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', 'available')
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        $paidOutKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', 'paid_out')
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        return [
            'pending_kobo' => $pendingKobo,
            'available_kobo' => $availableEarningsKobo,
            'paid_out_kobo' => $paidOutKobo,
            'maturation_days' => (int) config('payments.earning_maturation_days', 7),
        ];
    }

    public function formatEarning(ArtisanEarning $e): array
    {
        $job = $e->relationLoaded('job') ? $e->job : $e->job()->first();
        $cat = $job?->serviceCategory;

        $daysUntil = null;
        if ($e->status === 'pending' && $e->available_at) {
            $daysUntil = max(0, (int) now()->diffInDays($e->available_at, false));
            if ($e->available_at->isPast()) {
                $daysUntil = 0;
            }
        }

        return [
            'id' => $e->id,
            'status' => $e->status,
            'net_amount' => number_format((float) $e->net_amount, 2, '.', ''),
            'net_kobo' => Money::ngnToKobo((float) $e->net_amount),
            'gross_amount' => number_format((float) $e->gross_amount, 2, '.', ''),
            'gross_kobo' => Money::ngnToKobo((float) $e->gross_amount),
            'platform_fee_kobo' => Money::ngnToKobo((float) $e->platform_fee),
            'available_at' => $e->available_at?->toIso8601String(),
            'days_until_available' => $daysUntil,
            'paid_out_at' => $e->paid_out_at?->toIso8601String(),
            'created_at' => $e->created_at?->toIso8601String(),
            'job' => $job ? [
                'uuid' => $job->uuid,
                'title' => $job->title,
                'area' => $job->area,
                'street_address' => $job->street_address,
            ] : null,
            'job_uuid' => $job?->uuid,
            'service_category' => $cat ? [
                'id' => $cat->id,
                'name' => $cat->name,
                'icon' => $cat->icon,
            ] : null,
        ];
    }

    public function findForProfile(ArtisanProfile $profile, int $id): ?array
    {
        $earning = ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereKey($id)
            ->with(['job.serviceCategory'])
            ->first();

        return $earning ? $this->formatEarning($earning) : null;
    }
}
