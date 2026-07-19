<?php

namespace App\Services\Artisan;

use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use App\Models\Job;
use Carbon\Carbon;

class ArtisanEarningsSummaryService
{
    /**
     * @return array{
     *     month_gross: string,
     *     month_net: string,
     *     pending_payout: string,
     *     jobs_completed_this_month: int,
     *     display_balance: string,
     *     week_daily_net: list<string>
     * }
     */
    public function monthlySummary(ArtisanProfile $profile): array
    {
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();

        $userId = $profile->user_id;

        $jobsCompleted = Job::query()
            ->where('artisan_id', $userId)
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$start, $end])
            ->count();

        $monthEarnings = ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereBetween('created_at', [$start, $end]);

        $monthGross = (clone $monthEarnings)->sum('gross_amount');
        $monthNet = (clone $monthEarnings)->sum('net_amount');

        $pending = ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', ['pending', 'available'])
            ->whereHas('job.jobPayment', fn ($q) => $q->where('payment_method', 'wallet'))
            ->sum('net_amount');

        $monthNetFloat = (float) $monthNet;
        $monthGrossFloat = (float) $monthGross;
        $displayBalance = $monthNetFloat > 0 ? $monthNetFloat : $monthGrossFloat;

        return [
            'month_gross' => number_format((float) $monthGross, 2, '.', ''),
            'month_net' => number_format((float) $monthNet, 2, '.', ''),
            'pending_payout' => number_format((float) $pending, 2, '.', ''),
            'jobs_completed_this_month' => $jobsCompleted,
            'display_balance' => number_format($displayBalance, 2, '.', ''),
            'week_daily_net' => $this->weekDailyNetAmounts($profile),
        ];
    }

    /**
     * Seven amounts (Mon–Sun) for the current ISO week, net earnings credited that calendar day.
     *
     * @return list<string>
     */
    private function weekDailyNetAmounts(ArtisanProfile $profile): array
    {
        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $amounts = [];

        for ($i = 0; $i < 7; $i++) {
            $dayStart = (clone $weekStart)->addDays($i);
            $dayEnd = (clone $dayStart)->copy()->endOfDay();

            $sum = ArtisanEarning::query()
                ->where('artisan_profile_id', $profile->id)
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->sum('net_amount');

            $amounts[] = number_format((float) $sum, 2, '.', '');
        }

        return $amounts;
    }
}
