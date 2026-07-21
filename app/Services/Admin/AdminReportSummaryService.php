<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\User;
use Carbon\Carbon;

final class AdminReportSummaryService
{
    /**
     * @return array{jobs_created: int, customers_signed_up: int, artisans_touched: int}
     */
    public function countsForRange(Carbon $from, Carbon $to): array
    {
        return [
            'jobs_created' => Job::query()
                ->whereBetween('created_at', [$from, $to])
                ->count(),
            'customers_signed_up' => User::query()
                ->where('user_type', UserType::User)
                ->whereBetween('created_at', [$from, $to])
                ->count(),
            'artisans_touched' => ArtisanProfile::query()
                ->where(function ($q) use ($from, $to): void {
                    $q->whereBetween('created_at', [$from, $to])
                        ->orWhereBetween('updated_at', [$from, $to]);
                })
                ->count(),
        ];
    }
}
