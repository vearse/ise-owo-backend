<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\JobReview;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Support\Guest\GuestArtisanPortfolioBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicArtisanController extends Controller
{
    public function __construct(
        private ArtisanJobCompletionStatsService $jobCompletionStats,
        private GuestArtisanPortfolioBuilder $portfolioBuilder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'lga_id' => ['nullable', 'integer', 'exists:lgas,id'],
            'available' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:rating,jobs,distance,completion,last_seen'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $hiddenFromDiscovery = UserSetting::userIdsHiddenFromDiscovery();

        $q = $this->jobCompletionStats->applyCountsQuery(
            ArtisanProfile::query()
                ->with(['user', 'preferredCatalogService', 'baseLga'])
                ->where('profile_status', 'approved')
                ->when($hiddenFromDiscovery !== [], fn ($query) => $query->whereNotIn('user_id', $hiddenFromDiscovery))
        );

        $viewer = $request->user();
        if ($viewer instanceof User) {
            $q->where('user_id', '!=', $viewer->id);
        }

        if ($request->has('available')) {
            $q->where('is_available', $request->boolean('available'));
        }

        if ($request->filled('service_category_id')) {
            $cid = (int) $request->query('service_category_id');
            $q->where(function ($w) use ($cid): void {
                $w->whereHas('preferredCatalogService', fn ($s) => $s->where('service_category_id', $cid))
                    ->orWhereHas('services', fn ($s) => $s->where('service_category_id', $cid)
                        ->where('status', 'active')
                        ->where('is_hidden_from_customers', false));
            });
        }

        if ($request->filled('service_id')) {
            $serviceId = (int) $request->query('service_id');
            $q->whereHas('services', fn ($s) => $s->where('service_id', $serviceId)
                ->where('status', 'active')
                ->where('is_hidden_from_customers', false));
        }

        if ($request->filled('state_id')) {
            $stateId = (int) $request->query('state_id');
            $q->where('base_state_id', $stateId);
        }

        if ($request->filled('lga_id')) {
            $lgaId = (int) $request->query('lga_id');
            $q->where(function ($w) use ($lgaId): void {
                $w->where('base_lga_id', $lgaId)
                    ->orWhereJsonContains('coverage_lga_ids', $lgaId);
            });
        }

        $sort = $request->query('sort', 'last_seen');
        if ($sort === 'jobs') {
            $q->orderByDesc('total_jobs');
        } elseif ($sort === 'completion') {
            $driver = $q->getConnection()->getDriverName();
            if ($driver === 'sqlite') {
                $q->orderByRaw(
                    'CASE WHEN assigned_jobs_count = 0 THEN 100 ELSE (completed_jobs_count * 100 / assigned_jobs_count) END DESC'
                );
            } else {
                $q->orderByRaw(
                    'CASE WHEN assigned_jobs_count = 0 THEN 100 ELSE (completed_jobs_count * 100.0 / assigned_jobs_count) END DESC'
                );
            }
            $q->orderByDesc('total_jobs');
        } elseif ($sort === 'last_seen') {
            $q->leftJoin('users', 'users.id', '=', 'artisan_profiles.user_id')
                ->orderByRaw('users.last_seen_at IS NULL ASC')
                ->orderByDesc('users.last_seen_at')
                ->orderByDesc('artisan_profiles.average_rating')
                ->orderByDesc('artisan_profiles.total_jobs')
                ->select('artisan_profiles.*');
        } else {
            $q->orderByDesc('average_rating')->orderByDesc('total_jobs');
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $paginator = $q->paginate($perPage);

        $paginator->getCollection()->load([
            'services' => fn ($q) => $q->where('status', 'active')
                ->where('is_hidden_from_customers', false)
                ->with(['packages' => fn ($p) => $p->where('is_active', true)]),
        ]);

        $paginator->getCollection()->transform(function (ArtisanProfile $profile): array {
            $profile->loadMissing(['baseLga', 'user']);

            $user = $profile->user;

            return array_merge($profile->toArray(), $profile->publicAvatarFields(), [
                'user' => $profile->publicUserBrief(),
                'base_lga' => $profile->baseLga ? [
                    'id' => $profile->baseLga->id,
                    'name' => $profile->baseLga->name,
                ] : null,
                'base_lga_name' => $profile->baseLga?->name,
                'starting_price_ngn' => $this->startingPriceNgn($profile),
                'job_completion_rate_percent' => $this->jobCompletionStats->ratePercent(
                    (int) ($profile->completed_jobs_count ?? 0),
                    (int) ($profile->assigned_jobs_count ?? 0),
                ),
                'completed_jobs_count' => (int) ($profile->completed_jobs_count ?? 0),
                'assigned_jobs_count' => (int) ($profile->assigned_jobs_count ?? 0),
            ]);
        });

        return response()->success($paginator);
    }

    public function show(Request $request, string $identifier): JsonResponse
    {
        $profile = $this->resolvePublicProfile($identifier)
            ->load([
                'user',
                'preferredCatalogService',
                'services' => fn ($q) => $q->where('status', 'active')
                    ->where('is_hidden_from_customers', false)
                    ->with([
                        'serviceCategory',
                        'service',
                        'packages',
                        'portfolioPhotos' => fn ($q2) => $q2->where('is_visible', true)
                            ->orderBy('sort_order')
                            ->orderBy('id'),
                    ]),
                'certifications' => fn ($q) => $q->where('is_visible', true)
                    ->where('verification_status', 'verified')
                    ->with(['files', 'artisanService.service', 'serviceCategory']),
                'portfolioPhotos' => fn ($q) => $q->where('is_visible', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
                'availability',
                'baseLga',
                'baseState',
            ]);

        $viewer = $request->user();
        if ($viewer instanceof User && (int) $profile->user_id === (int) $viewer->id) {
            abort(404);
        }

        $this->jobCompletionStats->appendToProfile($profile);

        $artisanPrefs = UserSetting::mergedArtisanPreferencesForUser((int) $profile->user_id);
        if (($artisanPrefs['show_starting_price_on_profile'] ?? true) === false) {
            foreach ($profile->services as $svc) {
                $svc->setAttribute('price_amount', null);
                $svc->setAttribute('price_type', null);
                foreach ($svc->packages ?? [] as $pkg) {
                    $pkg->setAttribute('price', null);
                }
            }
        }

        $profile->loadMissing(['baseLga', 'baseState']);
        $avatarFields = $profile->publicAvatarFields();
        $portfolio = array_merge($profile->toArray(), $avatarFields, [
            'base_lga' => $profile->baseLga ? [
                'id' => $profile->baseLga->id,
                'name' => $profile->baseLga->name,
            ] : null,
            'base_state' => $profile->baseState ? [
                'id' => $profile->baseState->id,
                'name' => $profile->baseState->name,
            ] : null,
            'active_showcase_clips' => $this->portfolioBuilder->activeShowcaseClipsFor($profile),
            'portfolio_videos' => $this->portfolioBuilder->portfolioVideosFor($profile),
            'is_reliable' => ($profile->guarantor_verification_status ?? '') === 'verified',
            'guarantor_verified' => ($profile->guarantor_verification_status ?? '') === 'verified',
        ]);

        // Nested user from toArray() — replace with preferred public face + live_avatar for chips.
        $userBrief = $profile->publicUserBrief([
            'created_at' => $profile->user?->created_at?->toIso8601String(),
            'phone' => $profile->user?->phone,
            'is_phone_verified' => (bool) ($profile->user?->is_phone_verified ?? $profile->user?->is_verified ?? false),
            'is_verified' => (bool) ($profile->user?->is_verified ?? false),
        ]);
        if ($userBrief !== null) {
            $portfolio['user'] = array_merge(
                is_array($portfolio['user'] ?? null) ? $portfolio['user'] : [],
                $userBrief,
            );
        }

        return response()->success(['portfolio' => $portfolio]);
    }

    public function reviews(Request $request, string $identifier): JsonResponse
    {
        $profile = $this->resolvePublicProfile($identifier);

        $viewer = $request->user();
        if ($viewer instanceof User && (int) $profile->user_id === (int) $viewer->id) {
            abort(404);
        }

        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $q = JobReview::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('is_published', true)
            ->with(['customer:id,name,avatar', 'serviceCategory:id,name']);

        if ($request->filled('service_category_id')) {
            $q->inServiceCategory((int) $request->query('service_category_id'));
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        return response()->success($q->orderByDesc('id')->paginate($perPage));
    }

    private function resolvePublicProfile(string $identifier): ArtisanProfile
    {
        $query = $this->jobCompletionStats->applyCountsQuery(ArtisanProfile::query())
            ->where('profile_status', 'approved');

        if (preg_match('/^\d+$/', $identifier)) {
            $numericId = (int) $identifier;
            $profile = (clone $query)->where('id', $numericId)->first();
            if ($profile instanceof ArtisanProfile) {
                return $profile;
            }

            // Back-compat: older links may pass the artisan user id instead of profile id.
            $byUser = (clone $query)->where('user_id', $numericId)->first();
            if ($byUser instanceof ArtisanProfile) {
                return $byUser;
            }

            abort(404);
        }

        $slug = strtolower(trim($identifier));

        return $query
            ->whereHas('user', fn ($q) => $q->whereRaw('LOWER(username) = ?', [$slug]))
            ->firstOrFail();
    }

    private function startingPriceNgn(ArtisanProfile $profile): ?float
    {
        $min = null;

        foreach ($profile->services as $service) {
            if ($service->price_type !== 'negotiable' && $service->price_amount !== null) {
                $amount = (float) $service->price_amount;
                $min = $min === null ? $amount : min($min, $amount);
            }

            foreach ($service->packages as $package) {
                if ($package->price === null) {
                    continue;
                }
                $amount = (float) $package->price;
                $min = $min === null ? $amount : min($min, $amount);
            }
        }

        return $min;
    }
}
