<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ArtisanProfileStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\PayoutRequestStatus;
use App\Enums\PreBookingInquiryStatus;
use App\Enums\UserType;
use App\Enums\SupportSuggestionStatus;
use App\Enums\SupportTicketStatus;
use App\Models\SupportSuggestion;
use App\Models\SupportTicket;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\AuditLog;
use App\Models\Job;
use App\Models\JobSosAlert;
use App\Models\PayoutRequest;
use App\Models\PreBookingInquiry;
use App\Models\User;
use App\Models\UserLocation;
use App\Support\ApiUserFormatter;
use App\Services\Audit\AuditLogQueryService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dashboard overview for the Inertia admin panel: gated metrics, recent feeds,
 * operational action queue previews, and quick-nav metadata.
 */
final class AdminDashboardAggregator
{
    private const RECENT_LIMIT = 8;

    private const QUEUE_PREVIEW_LIMIT = 8;

    public function __construct(
        private AdminAddressVerificationService $addressVerification,
        private AdminFinanceSummaryService $financeSummary,
        private AuditLogQueryService $auditLogs,
    ) {}

    /** Job statuses counted as active (in-flight customer work). */
    private static function activeStatuses(): array
    {
        return [
            JobStatus::Accepted->value,
            JobStatus::OnTheWay->value,
            JobStatus::ArtisanArrived->value,
            JobStatus::InProgress->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(Admin $admin): array
    {
        return [
            'metrics' => $this->metrics($admin),
            'recent' => $this->recent($admin),
            'recent_activity' => $this->recentActivity($admin),
            'action_queue' => $this->actionQueue($admin),
            'quick_actions' => $this->quickActions($admin),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<string, int|null|string|null>
     */
    private function metrics(Admin $admin): array
    {
        /** @var array<string, int|null|string|null> $metrics */
        $metrics = [];

        if ($admin->can('users.view')) {
            $metrics['total_users'] = User::query()
                ->where('user_type', UserType::User)
                ->count();

            $recentCutoff = Carbon::now()->subMonths(2);
            $metrics['active_users_last_two_months'] = User::query()
                ->whereNotNull('last_seen_at')
                ->where('last_seen_at', '>=', $recentCutoff)
                ->count();

            $today = Carbon::today();
            $metrics['users_joined_today'] = User::query()
                ->whereDate('created_at', $today)
                ->count();
        }

        if ($admin->can('artisans.view')) {
            $metrics['total_artisans'] = ArtisanProfile::query()
                ->whereNotNull('user_id')
                ->count();
            $metrics['active_artisans_approved'] = ArtisanProfile::query()
                ->where('profile_status', ArtisanProfileStatus::Approved->value)
                ->count();
        }

        if ($admin->can('jobs.view')) {
            $published = JobPublicationStatus::Published;
            $active = Job::query()->where('publication_status', $published)
                ->whereIn('status', self::activeStatuses())
                ->count();
            $pending = Job::query()->operational()->whereIn('status', [
                JobStatus::Pending->value,
                JobStatus::Dispatching->value,
            ])->count();
            $completed = Job::query()
                ->operational()
                ->whereNull('recurring_plan_id')
                ->where('status', JobStatus::Completed->value)
                ->count();

            $metrics['active_jobs'] = $active;
            $metrics['pending_jobs'] = $pending;
            $metrics['completed_jobs'] = $completed;

            $today = Carbon::today();
            $metrics['jobs_today'] = Job::query()->operational()->whereDate('created_at', $today)->count();
            $metrics['pre_bookings_today'] = PreBookingInquiry::query()->whereDate('created_at', $today)->count();
            $metrics['open_pre_bookings'] = PreBookingInquiry::query()
                ->whereIn('status', PreBookingInquiryStatus::openValues())
                ->count();

            $metrics['open_sos_alerts'] = JobSosAlert::query()->whereNull('ended_at')->count();
        }

        if ($admin->can('payments.view')) {
            $monthStart = Carbon::now()->startOfMonth();
            $monthEnd = Carbon::now()->endOfMonth();
            $finance = $this->financeSummary->summary($monthStart, $monthEnd);

            $metrics['admin_wallet_kobo'] = $finance['admin_wallet_kobo'];
            $metrics['booking_fees_kobo'] = $finance['booking_fees_kobo'];
            $metrics['platform_fees_kobo'] = $finance['platform_fees_kobo'];
            $metrics['refunds_issued_kobo'] = $finance['refunds_issued_kobo'];
            $metrics['completed_job_value_kobo'] = $finance['completed_job_value_kobo'];
            $metrics['pending_payouts'] = PayoutRequest::query()
                ->whereIn('status', [PayoutRequestStatus::Queued, PayoutRequestStatus::Processing])
                ->count();
        }

        if ($admin->can('artisans.verify')) {
            $metrics['pending_verification'] = ArtisanProfile::query()
                ->where('profile_status', ArtisanProfileStatus::PendingReview->value)
                ->count();
        }

        if ($admin->can('identity.address_verify') || $admin->can('artisans.verify')) {
            $metrics['unverified_addresses'] = $this->addressVerification->totalUnverifiedAddressesCount();
        }

        if ($admin->can('support.tickets.view')) {
            $metrics['open_support_tickets'] = SupportTicket::query()
                ->whereIn('status', [
                    SupportTicketStatus::Open->value,
                    SupportTicketStatus::InProgress->value,
                ])
                ->count();
        }

        if ($admin->can('support.suggestions.view')) {
            $metrics['open_support_suggestions'] = SupportSuggestion::query()
                ->where('status', SupportSuggestionStatus::Submitted->value)
                ->count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    private function recent(Admin $admin): array
    {
        $out = ['users' => null, 'artisans' => null, 'jobs' => null];

        if ($admin->can('users.view')) {
            $users = User::query()
                ->where('user_type', UserType::User)
                ->with(['locations' => function ($q): void {
                    $q->where('is_default', true)->with(['state', 'lga']);
                }])
                ->orderByDesc('id')
                ->limit(self::RECENT_LIMIT)
                ->get();

            $out['users'] = $users->map(function (User $u): array {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'phone' => $u->phone,
                    'avatar_url' => ApiUserFormatter::publicAvatarUrl($u->avatar),
                    'created_at' => optional($u->created_at)->toIso8601String(),
                    'location_label' => $this->userLocationLabel($u),
                ];
            })->values()->all();
        }

        if ($admin->can('artisans.view')) {
            $profiles = ArtisanProfile::query()
                ->with(['user' => fn ($q) => $q->select('id', 'name', 'phone', 'avatar')])
                ->orderByDesc('updated_at')
                ->limit(self::RECENT_LIMIT)
                ->get();

            $out['artisans'] = $profiles->map(function (ArtisanProfile $p): array {
                $user = $p->user;

                return [
                    'id' => $p->id,
                    'user_id' => $p->user_id,
                    'name' => $user?->name ?? '—',
                    'avatar_url' => $user ? ApiUserFormatter::publicAvatarUrl($user->avatar) : null,
                    'profile_status' => is_string($p->profile_status) ? $p->profile_status : (string) $p->profile_status,
                    'created_at' => optional($p->created_at)->toIso8601String(),
                ];
            })->values()->all();
        }

        if ($admin->can('jobs.view')) {
            $jobs = Job::query()
                ->operational()
                ->with([
                    'customer:id,name',
                    'service:id,name',
                    'state:id,name',
                    'lga:id,name',
                ])
                ->orderByDesc('id')
                ->limit(self::RECENT_LIMIT)
                ->get();

            $out['jobs'] = $jobs->map(function (Job $job): array {
                return [
                    'id' => $job->id,
                    'uuid' => $job->uuid,
                    'title' => $job->title,
                    'status' => $job->status instanceof JobStatus ? $job->status->value : (string) $job->status,
                    'customer_name' => $job->customer?->name ?? '—',
                    'service_name' => $job->service?->name ?? '—',
                    'created_at' => optional($job->created_at)->toIso8601String(),
                ];
            })->values()->all();
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function recentActivity(Admin $admin): ?array
    {
        if (! $admin->can('activity_logs.view')) {
            return null;
        }

        $logs = AuditLog::query()
            ->with(['actor', 'auditable'])
            ->latest('created_at')
            ->limit(self::RECENT_LIMIT)
            ->get();

        return $this->auditLogs->formatForAdminUi($logs);
    }

    /**
     * @return array<string, mixed|null>
     */
    private function actionQueue(Admin $admin): array
    {
        $queue = ['pending_jobs' => null, 'unassigned_jobs' => null, 'pending_verifications' => null, 'open_sos_alerts' => null];

        if ($admin->can('jobs.view')) {
            $openSosBase = JobSosAlert::query()->whereNull('ended_at');
            $openSosAlerts = (clone $openSosBase)
                ->with(['job:id,uuid,title,customer_id', 'job.customer:id,name'])
                ->orderByDesc('started_at')
                ->limit(self::QUEUE_PREVIEW_LIMIT)
                ->get();

            $queue['open_sos_alerts'] = [
                'count' => (clone $openSosBase)->count(),
                'items' => $openSosAlerts->map(function (JobSosAlert $a): array {
                    return [
                        'uuid' => $a->uuid,
                        'started_at' => $a->started_at?->toIso8601String(),
                        'job_id' => $a->job_id,
                        'job_uuid' => $a->job?->uuid ?? '',
                        'job_title' => $a->job?->title,
                        'customer_name' => $a->job?->customer?->name ?? '—',
                    ];
                })->values()->all(),
            ];

            $pendingQuery = Job::query()
                ->operational()
                ->whereIn('status', [JobStatus::Pending, JobStatus::Dispatching])
                ->with(['customer:id,name', 'service:id,name']);

            $queue['pending_jobs'] = [
                'count' => (clone $pendingQuery)->count(),
                'items' => $this->mapJobsPreview(clone $pendingQuery),
            ];

            $unassignedQuery = Job::query()
                ->where('publication_status', JobPublicationStatus::Published)
                ->whereNull('artisan_id')
                ->whereNotIn('status', [JobStatus::Completed, JobStatus::Cancelled, JobStatus::Disputed])
                ->with(['customer:id,name', 'service:id,name']);

            $queue['unassigned_jobs'] = [
                'count' => (clone $unassignedQuery)->count(),
                'items' => $this->mapJobsPreview(clone $unassignedQuery),
            ];
        }

        if ($admin->can('artisans.verify')) {
            $vQuery = ArtisanProfile::query()
                ->where('profile_status', ArtisanProfileStatus::PendingReview->value)
                ->with(['user:id,name']);

            $queue['pending_verifications'] = [
                'count' => (clone $vQuery)->count(),
                'items' => (clone $vQuery)
                    ->orderByDesc('updated_at')
                    ->limit(self::QUEUE_PREVIEW_LIMIT)
                    ->get()
                    ->map(function (ArtisanProfile $p): array {
                        return [
                            'id' => $p->id,
                            'user_id' => $p->user_id,
                            'name' => $p->user?->name ?? '—',
                            'updated_at' => optional($p->updated_at)->toIso8601String(),
                        ];
                    })
                    ->values()
                    ->all(),
            ];
        }

        return $queue;
    }

    /**
     * @param  Builder<Job>  $q
     * @return list<array<string, mixed>>
     */
    private function mapJobsPreview(Builder $q): array
    {
        return $q->orderByDesc('id')
            ->limit(self::QUEUE_PREVIEW_LIMIT)
            ->get()
            ->map(function (Job $job): array {
                return [
                    'id' => $job->id,
                    'uuid' => $job->uuid,
                    'title' => $job->title,
                    'status' => $job->status instanceof JobStatus ? $job->status->value : (string) $job->status,
                    'customer_name' => $job->customer?->name ?? '—',
                    'service_name' => $job->service?->name ?? '—',
                    'created_at' => optional($job->created_at)->toIso8601String(),
                ];
            })
            ->values()
            ->all();
    }

    private function userLocationLabel(User $u): ?string
    {
        /** @var UserLocation|null $loc */
        $loc = $u->relationLoaded('locations')
            ? $u->locations->first()
            : $u->locations()->where('is_default', true)->with(['state', 'lga'])->first();

        if ($loc === null) {
            $loc = $u->locations()->with(['state', 'lga'])->first();
        }

        if ($loc === null) {
            return null;
        }

        if (! empty($loc->label)) {
            return $loc->label;
        }

        $state = $loc->state?->name;
        $lga = $loc->lga?->name;
        $parts = array_filter([$lga, $state]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * @return list<array{label: string, href: string, permission: string}>
     */
    private function quickActions(Admin $admin): array
    {
        $definitions = [
            ['label' => 'SOS alerts', 'href' => '/admin/sos', 'permission' => 'jobs.view'],
            ['label' => 'Users', 'href' => '/admin/users', 'permission' => 'users.view'],
            ['label' => 'Artisans', 'href' => '/admin/artisans', 'permission' => 'artisans.view'],
            ['label' => 'Dispatch', 'href' => '/admin/dispatch', 'permission' => 'jobs.dispatch'],
            ['label' => 'Reports', 'href' => '/admin/reports', 'permission' => 'reports.view'],
            ['label' => 'Verification queue', 'href' => '/admin/verification', 'permission' => 'artisans.verify'],
        ];

        $out = [];
        foreach ($definitions as $row) {
            if ($admin->can($row['permission'])) {
                $out[] = $row;
            }
        }

        if ($admin->can('identity.address_verify') || $admin->can('artisans.verify')) {
            $out[] = ['label' => 'Address verification', 'href' => '/admin/verification/addresses', 'permission' => 'artisans.verify'];
        }

        return $out;
    }
}
