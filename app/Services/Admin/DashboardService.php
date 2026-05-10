<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ArtisanProfileStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\User;
use Carbon\Carbon;

final class DashboardService
{
    /**
     * @return array{total_users: int|null, active_artisans: int|null, jobs_today: int|null, revenue_month: int|null, pending_verification: int|null}
     */
    public function aggregateCardStats(Admin $admin): array
    {
        $stats = ['total_users' => null, 'active_artisans' => null, 'jobs_today' => null, 'revenue_month' => null, 'pending_verification' => null];

        if ($admin->can('users.view')) {
            $stats['total_users'] = User::query()
                ->whereIn('user_type', [UserType::User])
                ->count();
        }

        if ($admin->can('artisans.view')) {
            $stats['active_artisans'] = ArtisanProfile::query()
                ->where('profile_status', ArtisanProfileStatus::Approved->value)
                ->count();
        }

        if ($admin->can('jobs.view')) {
            $today = Carbon::today();
            $stats['jobs_today'] = Job::query()->whereDate('created_at', $today)->count();
        }

        if ($admin->can('payments.view')) {
            $monthStart = Carbon::now()->startOfMonth();
            $monthEnd = Carbon::now()->endOfMonth();
            $sumNaira = (float) Job::query()
                ->whereBetween('completed_at', [$monthStart, $monthEnd])
                ->whereNotNull('completed_at')
                ->sum('agreed_price');
            $stats['revenue_month'] = (int) round($sumNaira * 100);
        }

        if ($admin->can('artisans.verify')) {
            $stats['pending_verification'] = ArtisanProfile::query()
                ->where('profile_status', ArtisanProfileStatus::PendingReview->value)
                ->count();
        }

        return $stats;
    }
}
