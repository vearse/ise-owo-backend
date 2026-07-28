<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Job;
use App\Models\PreBookingInquiry;
use App\Models\RecurringPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class AdminDailyReviewService
{
    /**
     * @return array<string, mixed>
     */
    public function monthOverview(Admin $admin, ?string $monthParam, ?string $dateParam): array
    {
        $canJobs = $admin->can('jobs.view');
        $canUsers = $admin->can('users.view');

        $monthStart = $this->resolveMonthStart($monthParam);
        $monthEnd = $monthStart->copy()->endOfMonth();
        $monthKey = $monthStart->format('Y-m');

        $jobsByDay = $canJobs ? $this->countJobsByDay($monthStart, $monthEnd) : [];
        $usersByDay = $canUsers ? $this->countUsersJoinedByDay($monthStart, $monthEnd) : [];
        $rebookingsByDay = $canJobs ? $this->countRebookingsByDay($monthStart, $monthEnd) : [];
        $preBookingsByDay = $canJobs ? $this->countPreBookingsByDay($monthStart, $monthEnd) : [];

        $days = [];
        $cursor = $monthStart->copy();
        $totalJobs = 0;
        $totalUsersJoined = 0;
        $totalRebookings = 0;
        $totalPreBookings = 0;

        while ($cursor->lte($monthEnd)) {
            $dateKey = $cursor->format('Y-m-d');
            $jobs = $jobsByDay[$dateKey] ?? 0;
            $usersJoined = $usersByDay[$dateKey] ?? 0;
            $rebookings = $rebookingsByDay[$dateKey] ?? 0;
            $preBookings = $preBookingsByDay[$dateKey] ?? 0;
            $totalJobs += $jobs;
            $totalUsersJoined += $usersJoined;
            $totalRebookings += $rebookings;
            $totalPreBookings += $preBookings;

            $days[] = [
                'date' => $dateKey,
                'jobs' => $jobs,
                'users_joined' => $usersJoined,
                'pre_bookings' => $preBookings,
            ];
            $cursor->addDay();
        }

        $selectedDate = $this->resolveSelectedDate($dateParam, $monthStart, $monthEnd);
        $selected = collect($days)->firstWhere('date', $selectedDate) ?? [
            'date' => $selectedDate,
            'jobs' => $jobsByDay[$selectedDate] ?? 0,
            'users_joined' => $usersByDay[$selectedDate] ?? 0,
            'pre_bookings' => $preBookingsByDay[$selectedDate] ?? 0,
        ];
        $selected['rebookings'] = $rebookingsByDay[$selectedDate] ?? 0;

        $firstWeekday = (int) $monthStart->dayOfWeek;

        return [
            'month' => $monthKey,
            'month_label' => $monthStart->format('F Y'),
            'prev_month' => $monthStart->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthStart->copy()->addMonth()->format('Y-m'),
            'first_weekday' => $firstWeekday,
            'days_in_month' => (int) $monthEnd->day,
            'days' => $days,
            'month_totals' => [
                'jobs' => $totalJobs,
                'users_joined' => $totalUsersJoined,
                'rebookings' => $totalRebookings,
                'pre_bookings' => $totalPreBookings,
            ],
            'trend_series' => $this->buildTrendSeries($days, $canJobs, $canUsers),
            'selected_date' => $selectedDate,
            'selected_day' => $selected,
            'can_jobs' => $canJobs,
            'can_users' => $canUsers,
        ];
    }

    private function resolveMonthStart(?string $monthParam): Carbon
    {
        if ($monthParam !== null && $monthParam !== '' && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            return Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        }

        return Carbon::now()->startOfMonth();
    }

    private function resolveSelectedDate(?string $dateParam, Carbon $monthStart, Carbon $monthEnd): string
    {
        if ($dateParam !== null && $dateParam !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam)) {
            $parsed = Carbon::parse($dateParam)->startOfDay();
            if ($parsed->between($monthStart, $monthEnd)) {
                return $parsed->format('Y-m-d');
            }
        }

        $today = Carbon::today();
        if ($today->between($monthStart, $monthEnd)) {
            return $today->format('Y-m-d');
        }

        return $monthEnd->format('Y-m-d');
    }

    /**
     * @return array<string, int>
     */
    private function countJobsByDay(Carbon $monthStart, Carbon $monthEnd): array
    {
        $rows = Job::query()
            ->operational()
            ->whereBetween('created_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        foreach ($rows as $day => $total) {
            $out[(string) $day] = (int) $total;
        }

        return $out;
    }

    /**
     * @return array<string, int>
     */
    private function countUsersJoinedByDay(Carbon $monthStart, Carbon $monthEnd): array
    {
        $rows = User::query()
            ->whereBetween('created_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        foreach ($rows as $day => $total) {
            $out[(string) $day] = (int) $total;
        }

        return $out;
    }

    /**
     * Recurring bookings published (rebookings) grouped by plan created date.
     *
     * @return array<string, int>
     */
    private function countRebookingsByDay(Carbon $monthStart, Carbon $monthEnd): array
    {
        $rows = RecurringPlan::query()
            ->whereBetween('created_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        foreach ($rows as $day => $total) {
            $out[(string) $day] = (int) $total;
        }

        return $out;
    }

    /**
     * Pre-booking inquiries started grouped by created date.
     *
     * @return array<string, int>
     */
    private function countPreBookingsByDay(Carbon $monthStart, Carbon $monthEnd): array
    {
        $rows = PreBookingInquiry::query()
            ->whereBetween('created_at', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        foreach ($rows as $day => $total) {
            $out[(string) $day] = (int) $total;
        }

        return $out;
    }

    /**
     * @param  list<array{date: string, jobs: int, users_joined: int, pre_bookings: int}>  $days
     * @return list<array{key: string, label: string, strokeClassName: string, fillClassName: string, points: list<array{label: string, value: int}>}>
     */
    private function buildTrendSeries(array $days, bool $canJobs, bool $canUsers): array
    {
        $series = [];

        if ($canJobs) {
            $series[] = [
                'key' => 'jobs',
                'label' => 'Jobs created',
                'strokeClassName' => 'stroke-brand',
                'fillClassName' => 'fill-brand',
                'points' => array_map(
                    fn (array $day): array => [
                        'label' => substr($day['date'], 8, 2),
                        'value' => $day['jobs'],
                    ],
                    $days,
                ),
            ];
            $series[] = [
                'key' => 'pre_bookings',
                'label' => 'Pre-bookings',
                'strokeClassName' => 'stroke-violet-600',
                'fillClassName' => 'fill-violet-600',
                'points' => array_map(
                    fn (array $day): array => [
                        'label' => substr($day['date'], 8, 2),
                        'value' => $day['pre_bookings'],
                    ],
                    $days,
                ),
            ];
        }

        if ($canUsers) {
            $series[] = [
                'key' => 'users_joined',
                'label' => 'Users joined',
                'strokeClassName' => 'stroke-sky-600',
                'fillClassName' => 'fill-sky-600',
                'points' => array_map(
                    fn (array $day): array => [
                        'label' => substr($day['date'], 8, 2),
                        'value' => $day['users_joined'],
                    ],
                    $days,
                ),
            ];
        }

        return $series;
    }
}
