<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\ArtisanStrike;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\Lga;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Services\Artisan\ArtisanTierSyncService;
use App\Services\Artisan\StrikeService;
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
        private StrikeService $strikes,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(100, $perPage));

        $q = ArtisanProfile::query()
            ->with([
                'user:id,name,phone,avatar,username',
                'baseState:id,name',
                'baseLga:id,name',
                'services' => static function ($query): void {
                    $query->where('status', 'active')
                        ->with('service:id,name')
                        ->orderByDesc('is_primary')
                        ->orderBy('id');
                },
            ])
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
                        ->orWhereRaw('LOWER(username) LIKE LOWER(?)', [$escaped])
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

        if ($request->filled('service_id')) {
            $serviceId = (int) $request->input('service_id');
            if ($serviceId > 0) {
                $q->whereHas('services', static function ($sq) use ($serviceId): void {
                    $sq->where('service_id', $serviceId)->where('status', 'active');
                });
            }
        }

        if ($request->filled('service_category_id')) {
            $categoryId = (int) $request->input('service_category_id');
            if ($categoryId > 0) {
                $q->whereHas('services', static function ($sq) use ($categoryId): void {
                    $sq->where('service_category_id', $categoryId)->where('status', 'active');
                });
            }
        }

        if ($request->filled('base_state_id')) {
            $stateId = (int) $request->input('base_state_id');
            if ($stateId > 0) {
                $q->where('base_state_id', $stateId);
            }
        }

        if ($request->filled('base_lga_id')) {
            $lgaId = (int) $request->input('base_lga_id');
            if ($lgaId > 0) {
                $q->where('base_lga_id', $lgaId);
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
                'suspended_until' => $p->suspended_until?->toIso8601String(),
                'services_count' => $p->services_count,
                'service_names' => $p->services
                    ->map(static fn (ArtisanService $service): string => (string) ($service->service?->name ?? 'Unknown'))
                    ->values()
                    ->all(),
                'assigned_jobs_count' => $assigned,
                'user' => $p->user
                    ? [
                        'id' => $p->user->id,
                        'name' => $p->user->name,
                        'phone' => $p->user->phone,
                        'username' => $p->user->username,
                    ]
                    : null,
                'avatar_url' => $p->user ? ApiUserFormatter::publicAvatarUrl($p->user->avatar) : null,
                'primary_label' => $p->user?->name ?? 'Artisan '.$p->id,
                'secondary_line' => trim(collect([
                    $p->user?->username ? '@'.$p->user->username : null,
                    $p->user?->phone,
                    trim(implode(', ', array_filter($bits))),
                ])->filter()->join(' · ')) ?: '—',
                'status_label' => self::profileStatusLabel(is_string($p->profile_status) ? $p->profile_status : (string) $p->profile_status),
                'created_at' => optional($p->created_at)->toIso8601String(),
                'updated_at' => optional($p->updated_at)->toIso8601String(),
            ];
        });

        return Inertia::render('Admin/Artisans/Index', [
            'profilesPaginator' => $profiles,
            'filters' => [
                'search' => $request->input('search'),
                'profile_status' => $request->input('profile_status'),
                'service_id' => $request->input('service_id'),
                'service_category_id' => $request->input('service_category_id'),
                'base_state_id' => $request->input('base_state_id'),
                'base_lga_id' => $request->input('base_lga_id'),
                'per_page' => $perPage,
            ],
            'filter_labels' => [
                'service_name' => $this->resolveServiceFilterLabel($request),
                'service_category_name' => $this->resolveCategoryFilterLabel($request),
                'state_name' => $this->resolveStateFilterLabel($request),
                'lga_name' => $this->resolveLgaFilterLabel($request),
            ],
        ]);
    }

    private function resolveServiceFilterLabel(Request $request): ?string
    {
        if (! $request->filled('service_id')) {
            return null;
        }

        $serviceId = (int) $request->input('service_id');
        if ($serviceId <= 0) {
            return null;
        }

        return Service::query()->whereKey($serviceId)->value('name');
    }

    private function resolveCategoryFilterLabel(Request $request): ?string
    {
        if (! $request->filled('service_category_id')) {
            return null;
        }

        $categoryId = (int) $request->input('service_category_id');
        if ($categoryId <= 0) {
            return null;
        }

        return ServiceCategory::query()->whereKey($categoryId)->value('name');
    }

    private function resolveStateFilterLabel(Request $request): ?string
    {
        if (! $request->filled('base_state_id')) {
            return null;
        }

        $stateId = (int) $request->input('base_state_id');
        if ($stateId <= 0) {
            return null;
        }

        return State::query()->whereKey($stateId)->value('name');
    }

    private function resolveLgaFilterLabel(Request $request): ?string
    {
        if (! $request->filled('base_lga_id')) {
            return null;
        }

        $lgaId = (int) $request->input('base_lga_id');
        if ($lgaId <= 0) {
            return null;
        }

        return Lga::query()->whereKey($lgaId)->value('name');
    }

    public function show(ArtisanProfile $artisan): Response
    {
        $artisan->loadMissing([
            'user.kyc',
            'preferredCatalogService:id,name',
            'baseState',
            'baseLga',
            'availability' => fn ($q) => $q->orderBy('day_of_week'),
            'portfolioPhotos' => fn ($q) => $q->with([
                'serviceCategory:id,name',
                'artisanService' => fn ($sq) => $sq->with(['service:id,name,icon']),
            ])->orderBy('sort_order')->orderBy('id'),
            'certifications' => fn ($q) => $q->with('serviceCategory:id,name')->orderByDesc('id'),
            'services' => fn ($q) => $q->with(['service:id,name,icon', 'serviceCategory:id,name', 'packages'])
                ->orderByDesc('is_primary')
                ->orderBy('id'),
            'artisanTools' => fn ($q) => $q->with('tool:id,name,category')->orderBy('status')->orderBy('name'),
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

        return Inertia::render('Admin/Artisans/Show', [
            'profile' => $this->showPayload($artisan, $isSuperAdmin),
            'tierPromotion' => $this->tierSync->evaluateStarterExperiencePromotion($artisan),
            'strikes' => $this->strikePayload($artisan),
            'suspension' => $this->suspensionPayload($artisan),
        ]);
    }

    /** @return array<string, mixed> */
    private function showPayload(ArtisanProfile $artisan, bool $isSuperAdmin): array
    {
        $user = $artisan->user;

        return [
            'id' => $artisan->id,
            'profile_status' => is_string($artisan->profile_status) ? $artisan->profile_status : (string) $artisan->profile_status,
            'bio' => $artisan->bio,
            'brand_name' => $artisan->brand_name,
            'years_experience' => $artisan->years_experience,
            'tier' => $artisan->tier,
            'whatsapp_number' => $artisan->whatsapp_number,
            'whatsapp_verified' => (bool) $artisan->whatsapp_verified,
            'is_available' => (bool) $artisan->is_available,
            'suspended_until' => $artisan->suspended_until?->toIso8601String(),
            'active_strike_count' => (int) $artisan->active_strike_count,
            'average_rating' => $artisan->average_rating !== null ? (string) $artisan->average_rating : null,
            'total_jobs' => $artisan->total_jobs,
            'completed_jobs_count' => (int) ($artisan->completed_jobs_count ?? 0),
            'assigned_jobs_count' => (int) ($artisan->assigned_jobs_count ?? 0),
            'job_completion_rate_percent' => (int) ($artisan->job_completion_rate_percent ?? 0),
            'total_reviews' => $artisan->total_reviews,
            'coverage_lga_ids' => $artisan->coverage_lga_ids,
            'user' => $user
                ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'username' => $user->username,
                    'avatar_url' => ApiUserFormatter::publicAvatarUrl($user->avatar),
                    'kyc' => $user->kyc !== null ? KycAdminFormatter::payload($user->kyc, $isSuperAdmin) : null,
                ]
                : null,
            'base_state' => ['name' => $artisan->baseState?->name],
            'base_lga' => ['name' => $artisan->baseLga?->name],
            'preferred_catalog_service' => $artisan->preferredCatalogService
                ? ['name' => $artisan->preferredCatalogService->name]
                : null,
            'portfolio_photos' => $artisan->portfolioPhotos->map(static function ($photo): array {
                return [
                    'id' => $photo->id,
                    'caption' => $photo->caption,
                    'photo_url' => $photo->photo_url,
                    'photo_public_url' => $photo->photo_public_url ?? ApiUserFormatter::publicJobMediaUrl($photo->getRawOriginal('photo_url')),
                    'is_visible' => (bool) $photo->is_visible,
                    'sort_order' => $photo->sort_order,
                    'service_category' => ['name' => $photo->serviceCategory?->name],
                ];
            })->values()->all(),
            'certifications' => $artisan->certifications->map(static function ($cert): array {
                return [
                    'id' => $cert->id,
                    'title' => $cert->title,
                    'issuing_body' => $cert->issuing_body,
                    'file_url' => $cert->file_url,
                    'file_public_url' => $cert->file_public_url ?? ApiUserFormatter::publicJobMediaUrl($cert->getRawOriginal('file_url')),
                    'file_type' => $cert->file_type,
                    'is_visible' => (bool) $cert->is_visible,
                    'service_category' => ['name' => $cert->serviceCategory?->name],
                ];
            })->values()->all(),
            'services' => $artisan->services->map(static function ($service): array {
                return [
                    'id' => $service->id,
                    'status' => $service->status,
                    'is_primary' => (bool) $service->is_primary,
                    'is_hidden_from_customers' => (bool) $service->is_hidden_from_customers,
                    'price_amount' => $service->price_amount !== null ? (string) $service->price_amount : null,
                    'price_type' => $service->price_type,
                    'updated_at' => optional($service->updated_at)->toIso8601String(),
                    'service' => [
                        'name' => $service->service?->name ?? $service->serviceCategory?->name,
                        'icon' => $service->service?->icon,
                    ],
                    'service_category' => ['name' => $service->serviceCategory?->name],
                    'packages' => $service->packages->map(static fn ($pkg): array => [
                        'id' => $pkg->id,
                        'name' => $pkg->name,
                        'label' => $pkg->label,
                        'price' => $pkg->price !== null ? (string) $pkg->price : null,
                        'is_active' => (bool) $pkg->is_active,
                    ])->values()->all(),
                ];
            })->values()->all(),
            'owned_tools' => $artisan->artisanTools
                ->filter(static fn ($row) => ($row->status?->value ?? (string) $row->status) === 'owned')
                ->map(static function ($row): array {
                    return [
                        'id' => $row->id,
                        'name' => $row->name ?: ($row->tool?->name ?? 'Tool'),
                        'category' => $row->tool?->category,
                        'status' => 'owned',
                    ];
                })->values()->all(),
            'planned_tools' => $artisan->artisanTools
                ->filter(static fn ($row) => ($row->status?->value ?? (string) $row->status) === 'planned')
                ->map(static function ($row): array {
                    return [
                        'id' => $row->id,
                        'name' => $row->name ?: ($row->tool?->name ?? 'Tool'),
                        'category' => $row->tool?->category,
                        'status' => 'planned',
                    ];
                })->values()->all(),
            'weekly_availability' => $artisan->availability
                ->map(static function ($row): array {
                    return [
                        'day_of_week' => (int) $row->day_of_week,
                        'day_label' => self::weekdayLabel((int) $row->day_of_week),
                        'start_time' => self::formatAvailabilityTime($row->start_time),
                        'end_time' => self::formatAvailabilityTime($row->end_time),
                        'is_available' => (bool) $row->is_available,
                    ];
                })
                ->values()
                ->all(),
        ];
    }

    private static function weekdayLabel(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            0 => 'Sunday',
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            default => 'Day '.$dayOfWeek,
        };
    }

    private static function formatAvailabilityTime(mixed $time): string
    {
        if ($time === null) {
            return '—';
        }

        $raw = (string) $time;

        return strlen($raw) >= 5 ? substr($raw, 0, 5) : $raw;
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

    private function strikePayload(ArtisanProfile $artisan): array
    {
        return ArtisanStrike::query()
            ->where('artisan_profile_id', $artisan->id)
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
    }

    /** @return array<string, mixed> */
    private function suspensionPayload(ArtisanProfile $artisan): array
    {
        return [
            'is_suspended' => $this->strikes->isStrikeSuspended($artisan),
            'suspended_until' => $artisan->suspended_until?->toIso8601String(),
            'hours_remaining' => $this->strikes->suspensionHoursRemaining($artisan),
            'active_strike_count' => (int) $artisan->active_strike_count,
        ];
    }

    private static function profileStatusLabel(string $status): string
    {
        if ($status === 'approved') {
            return 'Verified';
        }

        return str_replace('_', ' ', $status);
    }
}
