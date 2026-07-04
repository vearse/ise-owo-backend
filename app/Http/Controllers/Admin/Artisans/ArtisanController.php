<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Services\Artisan\ArtisanTierSyncService;
use App\Support\Admin\KycAdminFormatter;
use App\Support\ApiUserFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class ArtisanController extends Controller
{
    public function __construct(
        private ArtisanTierSyncService $tierSync,
        private ArtisanJobCompletionStatsService $jobCompletionStats,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(100, $perPage));

        $q = ArtisanProfile::query()
            ->with(['user:id,name,phone,avatar', 'baseState:id,name', 'baseLga:id,name'])
            ->withCount([
                'services',
                'jobsAsAssignedArtisan',
                'jobsAsAssignedArtisan as completed_jobs_count' => static function ($query): void {
                    $query->where('status', JobStatus::Completed->value);
                },
            ]);

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            if ($term !== '') {
                $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
                $q->whereHas('user', function ($uq) use ($escaped): void {
                    $uq->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                        ->orWhere('phone', 'like', $escaped);
                });
            }
        }

        if ($request->filled('profile_status')) {
            $raw = $request->string('profile_status')->toString();
            if ($raw !== '') {
                $q->where('profile_status', $raw);
            }
        }

        $profiles = $q->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $completionStats = $this->jobCompletionStats;

        /** @phpstan-ignore-next-line */
        $profiles->through(static function (ArtisanProfile $p) use ($completionStats): array {
            $bits = [$p->baseLga?->name, $p->baseState?->name];
            $completed = (int) ($p->completed_jobs_count ?? 0);
            $assigned = (int) ($p->jobs_as_assigned_artisan_count ?? 0);

            return [
                'id' => $p->id,
                'profile_status' => is_string($p->profile_status) ? $p->profile_status : (string) $p->profile_status,
                'tier' => $p->tier,
                'average_rating' => $p->average_rating !== null ? (string) $p->average_rating : null,
                'total_jobs' => $p->total_jobs,
                'completed_jobs_count' => $completed,
                'job_completion_rate_percent' => $completionStats->ratePercent($completed, $assigned),
                'is_available' => (bool) $p->is_available,
                'services_count' => $p->services_count,
                'assigned_jobs_count' => $assigned,
                'user' => $p->user
                    ? ['id' => $p->user->id, 'name' => $p->user->name, 'phone' => $p->user->phone]
                    : null,
                'avatar_url' => $p->user ? ApiUserFormatter::publicAvatarUrl($p->user->avatar) : null,
                'primary_label' => $p->user?->name ?? 'Artisan '.$p->id,
                'secondary_line' => trim(($p->user?->phone ?? '—').' · '.trim(implode(', ', array_filter($bits))))
                    ?: trim($p->user?->phone ?? ''),
                'status_label' => is_string($p->profile_status) ? str_replace('_', ' ', $p->profile_status) : '—',
                'created_at' => optional($p->created_at)->toIso8601String(),
                'updated_at' => optional($p->updated_at)->toIso8601String(),
            ];
        });

        return Inertia::render('Admin/Artisans/Index', [
            'profilesPaginator' => $profiles,
            'filters' => [
                'search' => $request->input('search'),
                'profile_status' => $request->input('profile_status'),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function show(ArtisanProfile $artisan): Response
    {
        $artisan->loadMissing([
            'user.kyc',
            'preferredCatalogService:id,name',
            'baseState',
            'baseLga',
            'portfolioPhotos' => fn ($q) => $q->with([
                'serviceCategory:id,name',
                'artisanService' => fn ($sq) => $sq->with(['service:id,name,icon']),
            ])->orderBy('sort_order')->orderBy('id'),
            'certifications' => fn ($q) => $q->with('serviceCategory:id,name')->orderByDesc('id'),
            'services' => fn ($q) => $q->with(['service:id,name,icon', 'serviceCategory:id,name', 'packages'])
                ->orderByDesc('is_primary')
                ->orderBy('id'),
        ]);
        $artisan->loadCount([
            'jobsAsAssignedArtisan as assigned_jobs_count',
            'jobsAsAssignedArtisan as completed_jobs_count' => static function ($query): void {
                $query->where('status', JobStatus::Completed->value);
            },
        ]);
        $this->jobCompletionStats->appendToProfile($artisan);

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        $isSuperAdmin = $admin !== null && $admin->hasRole('super_admin');

        $user = $artisan->user;
        if ($user !== null) {
            $user->setAttribute('avatar_url', ApiUserFormatter::publicAvatarUrl($user->avatar));
            $kyc = $user->kyc;
            $user->setAttribute(
                'kyc',
                $kyc !== null ? KycAdminFormatter::payload($kyc, $isSuperAdmin) : null,
            );
        }

        return Inertia::render('Admin/Artisans/Show', [
            'profile' => $artisan,
            'tierPromotion' => $this->tierSync->evaluateStarterExperiencePromotion($artisan),
        ]);
    }

    public function updateServiceVisibility(Request $request, ArtisanProfile $artisan, ArtisanService $artisan_service): RedirectResponse
    {
        abort_if((int) $artisan_service->artisan_profile_id !== (int) $artisan->id, 404);

        $data = $request->validate([
            'is_hidden_from_customers' => ['required', 'boolean'],
        ]);

        $artisan_service->forceFill([
            'is_hidden_from_customers' => $data['is_hidden_from_customers'],
        ])->save();

        return redirect()->back();
    }

    public function recalculateTier(ArtisanProfile $artisan): RedirectResponse
    {
        $result = $this->tierSync->adminPromoteStarterToExperience($artisan);

        if ($result['changed']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }
}
