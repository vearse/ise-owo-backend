<?php

namespace App\Services\Artisan;

use App\Enums\JobPaymentMethod;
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
            ->whereHas('job.jobPayment', fn ($q) => $q->where('payment_method', JobPaymentMethod::Wallet->value))
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        $availableEarningsKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', 'available')
            ->whereHas('job.jobPayment', fn ($q) => $q->where('payment_method', JobPaymentMethod::Wallet->value))
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        $paidOutKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', 'paid_out')
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        $lifetimeGrossKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->gross_amount));

        $lifetimeNetKobo = (int) ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->get()
            ->sum(fn (ArtisanEarning $e) => Money::ngnToKobo((float) $e->net_amount));

        $maturationHours = config('payments.earning_maturation_hours');
        $maturationHours = $maturationHours !== null && (int) $maturationHours > 0
            ? (int) $maturationHours
            : null;

        return [
            'pending_kobo' => $pendingKobo,
            'available_kobo' => $availableEarningsKobo,
            'paid_out_kobo' => $paidOutKobo,
            'lifetime_gross_kobo' => $lifetimeGrossKobo,
            'lifetime_net_kobo' => $lifetimeNetKobo,
            'maturation_days' => (int) config('payments.earning_maturation_days', 7),
            'maturation_hours' => $maturationHours,
        ];
    }

    public function formatEarning(ArtisanEarning $e): array
    {
        $job = $e->relationLoaded('job') ? $e->job : $e->job()->first();
        $cat = $job?->serviceCategory;
        $job?->loadMissing('jobPayment');
        $paymentMethod = $job?->jobPayment?->payment_method;
        $paymentMethodValue = $paymentMethod instanceof JobPaymentMethod
            ? $paymentMethod->value
            : ($paymentMethod !== null ? (string) $paymentMethod : JobPaymentMethod::Cash->value);

        $daysUntil = null;
        $hoursUntil = null;
        if ($e->status === 'pending' && $e->available_at) {
            if ($e->available_at->isPast()) {
                $daysUntil = 0;
                $hoursUntil = 0;
            } else {
                $hoursUntil = max(0, (int) now()->diffInHours($e->available_at, false));
                $daysUntil = max(0, (int) now()->diffInDays($e->available_at, false));
            }
        }

        return [
            'id' => $e->id,
            'status' => $e->status,
            'payment_method' => $paymentMethodValue,
            'net_amount' => number_format((float) $e->net_amount, 2, '.', ''),
            'net_kobo' => Money::ngnToKobo((float) $e->net_amount),
            'gross_amount' => number_format((float) $e->gross_amount, 2, '.', ''),
            'gross_kobo' => Money::ngnToKobo((float) $e->gross_amount),
            'platform_fee_kobo' => Money::ngnToKobo((float) $e->platform_fee),
            'available_at' => $e->available_at?->toIso8601String(),
            'days_until_available' => $daysUntil,
            'hours_until_available' => $hoursUntil,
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
            ->with(['job.serviceCategory', 'job.jobPayment'])
            ->first();

        return $earning ? $this->formatEarning($earning) : null;
    }
}
