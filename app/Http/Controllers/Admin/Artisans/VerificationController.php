<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NinOverrideVerificationRequest;
use App\Http\Requests\Admin\RejectVerificationRequest;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Models\User;
use App\Services\Admin\VerificationService;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Services\Artisan\ArtisanReadinessService;
use App\Services\Artisan\ArtisanServiceService;
use App\Services\Audit\AuditLogQueryService;
use App\Support\Admin\KycAdminFormatter;
use App\Support\ApiUserFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class VerificationController extends Controller
{
    public function __construct(
        private VerificationService $verification,
        private ArtisanJobCompletionStatsService $jobCompletionStats,
        private ArtisanReadinessService $readiness,
        private AuditLogQueryService $auditQuery,
        private ArtisanServiceService $artisanServices,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 25);
        $perPage = max(10, min(80, $perPage));

        $bucketRaw = (string) $request->input('bucket', 'submitted');
        $bucket = in_array($bucketRaw, ['incomplete', 'submitted', 'verified', 'rejected'], true)
            ? $bucketRaw
            : 'submitted';

        $search = trim((string) $request->input('search', ''));
        $search = mb_substr($search, 0, 120);

        $paginatorRaw = $this->verification->verificationQueueBucket(
            $bucket,
            $perPage,
            $search !== '' ? $search : null,
        );

        $detailIdRaw = $request->input('detail');
        $detailId = is_numeric($detailIdRaw) ? (int) $detailIdRaw : null;

        $detailModel = $detailId !== null
            ? ArtisanProfile::query()->whereKey($detailId)->first()
            : null;

        /** @var ArtisanProfile|null $firstInPage */
        $firstInPage = collect($paginatorRaw->items())->first();

        if ($detailModel === null && $firstInPage instanceof ArtisanProfile) {
            $detailModel = $firstInPage;
        }

        $profilesPaginator = $paginatorRaw->through(fn (ArtisanProfile $p): array => $this->queueRowPayload($p));

        $detail = $detailModel instanceof ArtisanProfile
            ? $this->verificationDetailPayload($detailModel)
            : null;

        $filtersDetailId = $detail !== null ? $detail['id'] : ($firstInPage instanceof ArtisanProfile ? $firstInPage->id : null);

        $auditLogs = $detailModel instanceof ArtisanProfile
            ? $this->auditQuery->forAuditable($detailModel)->with(['actor', 'auditable'])->latest('created_at')->limit(50)->get()
            : collect();

        $catalogServices = Service::query()
            ->where('is_active', true)
            ->with(['category:id,name', 'packages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('name')
            ->get(['id', 'name', 'service_category_id', 'price', 'icon'])
            ->map(static function (Service $service): array {
                $packages = $service->packages;
                $defaultPrice = $packages->isNotEmpty()
                    ? (float) $packages->first()->price
                    : ($service->price !== null ? (float) $service->price : null);

                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'icon' => $service->icon,
                    'category_name' => $service->category?->name,
                    'default_price' => $defaultPrice,
                    'packages' => $packages->map(static fn (ServicePackage $p): array => [
                        'name' => $p->name,
                        'price' => (float) $p->price,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Admin/Artisans/Verification', [
            'profilesPaginator' => $profilesPaginator,
            'filters' => [
                'detail' => $filtersDetailId,
                'per_page' => $perPage,
                'bucket' => $bucket,
                'search' => $search,
            ],
            'detail' => $detail,
            'auditLogs' => $this->auditQuery->formatForAdminUi($auditLogs),
            'catalogServices' => $catalogServices,
        ]);
    }

    /** @return array<string, mixed> */
    private function queueRowPayload(ArtisanProfile $profile): array
    {
        $profile->loadMissing('user:id,name,phone,avatar');

        return [
            'id' => $profile->id,
            'updated_at' => optional($profile->updated_at)->toIso8601String(),
            'profile_status' => is_string($profile->profile_status) ? $profile->profile_status : (string) $profile->profile_status,
            'profile_completion_percent' => $this->readiness->calculateCompletion($profile),
            'user' => [
                'id' => $profile->user_id,
                'name' => $profile->user?->name,
                'avatar_url' => $profile->user ? ApiUserFormatter::publicAvatarUrl($profile->user->avatar) : null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function verificationDetailPayload(ArtisanProfile $profile): array
    {
        $profile->loadMissing([
            'user.kyc',
            'preferredCatalogService:id,name',
            'baseState',
            'baseLga',
            'portfolioPhotos' => fn ($q) => $q->with([
                'serviceCategory:id,name',
                'artisanService' => fn ($sq) => $sq->with(['service:id,name,icon']),
            ])->orderBy('sort_order')->orderBy('id'),
            'certifications' => fn ($q) => $q->with([
                'serviceCategory:id,name',
                'artisanService' => fn ($sq) => $sq->with(['service:id,name']),
                'files',
            ])->orderByDesc('id'),
            'services' => fn ($q) => $q->with([
                'service:id,name,icon',
                'serviceCategory:id,name',
            ])->orderByDesc('is_primary')
                ->orderBy('id'),
        ]);

        $profile->loadCount([
            'jobsAsAssignedArtisan as assigned_jobs_count',
            'jobsAsAssignedArtisan as completed_jobs_count' => static function ($query): void {
                $query->where('status', JobStatus::Completed->value);
            },
        ]);
        $this->jobCompletionStats->appendToProfile($profile);

        $user = $profile->user;

        return [
            'id' => $profile->id,
            'profile_status' => $profile->profile_status,
            'rejection_reason' => $profile->rejection_reason,
            'bio' => $profile->bio,
            'brand_name' => $profile->brand_name,
            'work_address' => $profile->work_address,
            'tier' => $profile->tier,
            'years_experience' => $profile->years_experience,
            'total_jobs' => $profile->total_jobs,
            'completed_jobs_count' => (int) ($profile->completed_jobs_count ?? 0),
            'assigned_jobs_count' => (int) ($profile->assigned_jobs_count ?? 0),
            'job_completion_rate_percent' => (int) ($profile->job_completion_rate_percent ?? 0),
            'profile_completion_percent' => $this->readiness->calculateCompletion($profile),
            'readiness' => $this->readiness->getReadinessReport($profile)->toArray(),
            'whatsapp_number' => $profile->whatsapp_number,
            'whatsapp_verified' => (bool) $profile->whatsapp_verified,
            'verification_submitted_at' => optional($profile->verification_submitted_at)->toIso8601String(),
            'verification_review_started_at' => optional($profile->verification_review_started_at)->toIso8601String(),
            'preferred_catalog_service' => $profile->preferredCatalogService
                ? ['id' => $profile->preferredCatalogService->id, 'name' => $profile->preferredCatalogService->name]
                : null,
            'base_state' => ['name' => $profile->baseState?->name],
            'base_lga' => ['name' => $profile->baseLga?->name],
            'coverage_lga_ids' => $profile->coverage_lga_ids,
            'user' => $user
                ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'avatar_url' => ApiUserFormatter::publicAvatarUrl($user->avatar),
                    'kyc' => $this->kycPayload($user),
                ]
                : null,
            'portfolio_photos' => $profile->portfolioPhotos->map(static function ($photo): array {
                return [
                    'id' => $photo->id,
                    'caption' => $photo->caption,
                    'photo_url' => $photo->photo_public_url ?? ApiUserFormatter::publicJobMediaUrl($photo->getRawOriginal('photo_url')),
                    'sort_order' => $photo->sort_order,
                    'is_visible' => (bool) $photo->is_visible,
                    'service_category_name' => $photo->serviceCategory?->name,
                    'linked_service_name' => $photo->artisanService?->service?->name,
                ];
            })->values()->all(),
            'certifications' => $profile->certifications->map(static function ($cert): array {
                return [
                    'id' => $cert->id,
                    'title' => $cert->title,
                    'issuing_body' => $cert->issuing_body,
                    'issued_date' => optional($cert->issued_date)->format('Y-m-d'),
                    'file_url' => $cert->file_public_url ?? ApiUserFormatter::publicJobMediaUrl($cert->getRawOriginal('file_url')),
                    'file_type' => $cert->file_type,
                    'is_visible' => (bool) $cert->is_visible,
                    'verification_status' => $cert->verification_status,
                    'service_category' => ['name' => $cert->serviceCategory?->name],
                    'files' => $cert->files->map(static fn ($f): array => [
                        'id' => $f->id,
                        'file_url' => $f->file_public_url,
                        'file_type' => $f->file_type,
                    ])->values()->all(),
                ];
            })->values()->all(),
            'services' => $profile->services->map(static function ($service): array {
                return [
                    'id' => $service->id,
                    'price_amount' => $service->price_amount,
                    'price_type' => $service->price_type,
                    'status' => $service->status,
                    'is_primary' => (bool) $service->is_primary,
                    'service' => [
                        'name' => $service->service?->name,
                        'icon' => $service->service?->icon,
                    ],
                    'service_category' => ['name' => $service->serviceCategory?->name],
                ];
            })->values()->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function kycPayload(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $user->loadMissing('kyc');

        $k = $user->kyc;
        if ($k === null) {
            return null;
        }

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        $isSuperAdmin = $admin !== null && $admin->hasRole('super_admin');

        return KycAdminFormatter::payload($k, $isSuperAdmin);
    }

    public function approve(ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->verification->approveArtisan($artisan, $admin, []);

        return redirect()->back()->with('success', 'Artisan verified.');
    }

    public function reject(RejectVerificationRequest $request, ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $this->verification->rejectArtisan($artisan, $admin, ['reason' => $request->string('reason')->toString()]);

        return redirect()->back()->with('success', 'Draft rejected.');
    }

    public function ninOverride(NinOverrideVerificationRequest $request, ArtisanProfile $artisan): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $validated = [];
        if ($request->has('nin_verified')) {
            $validated['nin_verified'] = $request->boolean('nin_verified');
        }
        if ($request->filled('nin_status')) {
            $validated['nin_status'] = $request->string('nin_status')->toString();
        }
        $validated['reason'] = $request->string('reason')->toString();
        if ($request->filled('admin_details')) {
            $validated['admin_details'] = $request->string('admin_details')->toString();
        }

        $this->verification->ninOverride($artisan, $admin, $validated);

        return redirect()->back()->with('success', 'NIN record updated.');
    }

    /**
     * Incomplete drafts may have at most one service. Admin assigns a catalog service with default package pricing.
     */
    public function assignService(Request $request, ArtisanProfile $artisan): RedirectResponse
    {
        $status = is_string($artisan->profile_status)
            ? $artisan->profile_status
            : (string) $artisan->profile_status;

        if (! in_array($status, ['incomplete', 'draft'], true)) {
            throw ValidationException::withMessages([
                'service_id' => ['Services can only be assigned on incomplete draft profiles.'],
            ]);
        }

        if ($artisan->services()->count() >= 1) {
            throw ValidationException::withMessages([
                'service_id' => ['This draft already has a service. Only one service is allowed before verification.'],
            ]);
        }

        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);

        $serviceId = (int) $data['service_id'];
        $catalog = Service::query()->whereKey($serviceId)->where('is_active', true)->first();
        if ($catalog === null) {
            throw ValidationException::withMessages([
                'service_id' => ['Choose an active catalog service.'],
            ]);
        }

        $catalogPackages = ServicePackage::query()
            ->where('service_id', $serviceId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $packages = $catalogPackages->isNotEmpty()
            ? $catalogPackages->map(static fn (ServicePackage $p): array => [
                'name' => (string) $p->name,
                'price' => (float) $p->price,
            ])->values()->all()
            : [[
                'name' => 'Standard',
                'price' => $catalog->price !== null ? (float) $catalog->price : 0.0,
            ]];

        $this->artisanServices->add($artisan, [
            'service_id' => $serviceId,
            'packages' => $packages,
        ]);

        return redirect()->back()->with('success', 'Service added with default pricing.');
    }
}
