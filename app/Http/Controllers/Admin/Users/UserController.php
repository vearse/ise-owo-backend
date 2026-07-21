<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Users;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveUserKycRequest;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanStrike;
use App\Models\State;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Services\Artisan\StrikeService;
use App\Services\Audit\AuditLogQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function __construct(
        private UserManagementService $users,
        private AuditLogQueryService $auditQuery,
        private StrikeService $strikes,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(5, min(100, $perPage));

        $userTypeRaw = $request->input('user_type');
        $userType = UserType::tryFrom(is_string($userTypeRaw) ? $userTypeRaw : '');

        $paginator = $this->users->decorateUsersPaginator(
            $this->users->paginatedUsers(
                perPage: $perPage,
                search: $request->string('search')->toString() ?: null,
                status: $request->string('status')->toString() ?: null,
                userType: $userType,
                stateId: $request->filled('state_id') ? (int) $request->input('state_id') : null,
                dateFrom: $request->string('date_from')->toString() ?: null,
                dateTo: $request->string('date_to')->toString() ?: null,
            )
        );

        return Inertia::render('Admin/Users/Index', [
            'filters' => [
                'search' => $request->input('search'),
                'status' => $request->input('status'),
                'user_type' => $userTypeRaw,
                'state_id' => $request->input('state_id'),
                'date_from' => $request->input('date_from'),
                'date_to' => $request->input('date_to'),
                'per_page' => $perPage,
            ],
            'states' => State::query()->orderBy('name')->get(['id', 'name']),
            'usersPaginator' => $paginator,
        ]);
    }

    public function show(User $user): Response
    {
        $resolved = $this->users->userForDetail($user);
        $bookings = $this->users->recentBookingsPayloadFor($resolved, 5);

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        $isSuperAdmin = $admin !== null && $admin->hasRole('super_admin');

        $payload = [
            'user' => $this->users->formatUserForAdminDetail($resolved, $isSuperAdmin),
            'bookings' => $bookings,
        ];

        if ($admin !== null && $admin->can('activity_logs.view')) {
            $payload['canViewAudit'] = true;
        }

        if ($resolved->user_type === UserType::Artisan && $resolved->artisanProfile) {
            $profile = $resolved->artisanProfile;
            $payload['strikes'] = ArtisanStrike::query()
                ->where('artisan_profile_id', $profile->id)
                ->with(['job:id,uuid,title', 'issuedBy:id,name', 'clearedBy:id,name'])
                ->orderByDesc('created_at')
                ->limit(50)
                ->get()
                ->map(static fn (ArtisanStrike $s): array => [
                    'id' => $s->id,
                    'reason_code' => $s->reason_code,
                    'description' => $s->description,
                    'suspension_hours' => (float) $s->suspension_hours,
                    'suspended_until' => $s->suspended_until?->toIso8601String(),
                    'issued_by_type' => $s->issued_by_type,
                    'issued_by' => $s->issuedBy ? ['name' => $s->issuedBy->name] : null,
                    'status' => $s->status->value,
                    'cleared_at' => $s->cleared_at?->toIso8601String(),
                    'clear_reason' => $s->clear_reason,
                    'created_at' => $s->created_at?->toIso8601String(),
                    'job' => $s->job ? ['uuid' => $s->job->uuid, 'title' => $s->job->title] : null,
                ])
                ->all();
            $payload['suspension'] = [
                'is_suspended' => $this->strikes->isStrikeSuspended($profile),
                'suspended_until' => $profile->suspended_until?->toIso8601String(),
                'hours_remaining' => $this->strikes->suspensionHoursRemaining($profile),
                'active_strike_count' => (int) $profile->active_strike_count,
            ];
            $payload['artisanProfileId'] = $profile->id;
        }

        return Inertia::render('Admin/Users/Show', $payload);
    }

    public function audit(User $user): Response
    {
        $resolved = $this->users->userForDetail($user);

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        abort_unless($admin !== null && $admin->can('activity_logs.view'), 403);

        $logs = $this->auditQuery
            ->forUserTimeline($resolved)
            ->with(['actor', 'auditable'])
            ->latest('created_at')
            ->limit(100)
            ->get();

        return Inertia::render('Admin/Users/Audit', [
            'user' => [
                'id' => $resolved->id,
                'name' => $resolved->name,
                'phone' => $resolved->phone,
                'email' => $resolved->email,
                'user_type' => $resolved->user_type->value,
            ],
            'auditLogs' => $this->auditQuery->formatForAdminUi($logs),
        ]);
    }

    public function approveKyc(ApproveUserKycRequest $request, User $user): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $note = $request->validated('note');
        $note = is_string($note) && $note !== '' ? $note : null;
        $this->users->approveUserKyc($user, $admin, $note);

        return redirect()->back()->with('success', 'KYC approved.');
    }

    public function suspend(User $user): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->users->suspendUser($user, $admin);

        return redirect()->back()->with('success', 'Account suspended.');
    }

    public function reinstate(User $user): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->users->reinstateUser($user, $admin);

        return redirect()->back()->with('success', 'Account reactivated.');
    }
}
