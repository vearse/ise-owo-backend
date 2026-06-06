<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Users;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveUserKycRequest;
use App\Models\Admin;
use App\Models\State;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

final class UserController extends Controller
{
    public function __construct(
        private UserManagementService $users,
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

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        if ($admin !== null && $admin->can('activity_logs.view')) {
            $payload['adminActivities'] = Activity::query()
                ->forSubject($resolved)
                ->latest()
                ->limit(50)
                ->with(['causer'])
                ->get()
                ->map(function (Activity $a): array {
                    /** @var array<string, mixed> $props */
                    $props = $a->properties?->toArray() ?? [];

                    $causerLabel = null;
                    if ($a->causer instanceof Admin) {
                        $causerLabel = '[Admin] '.($a->causer->name ?? 'unknown');
                    } elseif ($a->causer instanceof Model && isset($a->causer->name)) {
                        $causerLabel = (string) $a->causer->name;
                    }

                    return [
                        'id' => $a->id,
                        'description' => $a->description,
                        'created_at' => $a->created_at?->toIso8601String(),
                        'causer_label' => $causerLabel,
                        'properties' => $props,
                    ];
                })
                ->values()
                ->all();
        }

        return Inertia::render('Admin/Users/Show', $payload);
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
