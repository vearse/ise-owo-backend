<?php

namespace App\Http\Controllers\Api\V1\Guest;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\JobReview;
use App\Models\UserSetting;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Support\Guest\GuestArtisanFormatter;
use App\Support\Guest\GuestArtisanPortfolioBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class GuestArtisanController extends Controller
{
    private const LIST_CACHE_TTL_SECONDS = 300;

    public function __construct(
        private ArtisanJobCompletionStatsService $jobCompletionStats,
        private GuestArtisanPortfolioBuilder $portfolioBuilder,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'q' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $categoryId = $request->filled('service_category_id') ? (int) $request->query('service_category_id') : null;
        $search = trim((string) $request->query('q', ''));

        $cacheKey = sprintf(
            'api:v1:guest_artisans:%s:%s:%s:%s',
            $page,
            $perPage,
            $categoryId ?? 'all',
            md5(mb_strtolower($search))
        );

        $payload = Cache::remember($cacheKey, self::LIST_CACHE_TTL_SECONDS, function () use ($categoryId, $search, $page, $perPage): array {
            $hiddenFromDiscovery = UserSetting::userIdsHiddenFromDiscovery();

            $q = $this->jobCompletionStats->applyCountsQuery(
                ArtisanProfile::query()
                    ->with([
                        'user',
                        'preferredCatalogService',
                        'baseLga',
                        'portfolioPhotos' => fn ($query) => $query->where('is_visible', true)
                            ->orderBy('sort_order')
                            ->orderBy('id')
                            ->limit(1),
                    ])
                    ->where('profile_status', 'approved')
                    ->when($hiddenFromDiscovery !== [], fn ($query) => $query->whereNotIn('user_id', $hiddenFromDiscovery))
            );

            if ($categoryId !== null) {
                $q->where(function ($w) use ($categoryId): void {
                    $w->whereHas('preferredCatalogService', fn ($s) => $s->where('service_category_id', $categoryId))
                        ->orWhereHas('services', fn ($s) => $s->where('service_category_id', $categoryId)
                            ->where('status', 'active')
                            ->where('is_hidden_from_customers', false));
                });
            }

            if ($search !== '') {
                $like = '%'.$search.'%';
                $q->where(function ($w) use ($like): void {
                    $w->whereHas('user', fn ($u) => $u->where('name', 'like', $like))
                        ->orWhereHas('preferredCatalogService', fn ($s) => $s->where('name', 'like', $like))
                        ->orWhereHas('services', fn ($s) => $s->where('status', 'active')
                            ->where('is_hidden_from_customers', false)
                            ->where(function ($inner) use ($like): void {
                                $inner->whereHas('serviceCategory', fn ($c) => $c->where('name', 'like', $like))
                                    ->orWhereHas('service', fn ($svc) => $svc->where('name', 'like', $like));
                            }));
                });
            }

            $q->leftJoin('users', 'users.id', '=', 'artisan_profiles.user_id')
                ->orderByRaw('users.last_seen_at IS NULL ASC')
                ->orderByDesc('users.last_seen_at')
                ->orderByDesc('artisan_profiles.average_rating')
                ->orderByDesc('artisan_profiles.total_jobs')
                ->select('artisan_profiles.*');

            $paginator = $q->paginate($perPage, ['*'], 'page', $page);

            $paginator->getCollection()->transform(
                fn (ArtisanProfile $profile): array => GuestArtisanFormatter::listItem($profile)
            );

            return $paginator->toArray();
        });

        return response()->success($payload);
    }

    public function show(string $identifier): JsonResponse
    {
        $profile = $this->resolvePublicProfile($identifier);

        return response()->success([
            'portfolio' => $this->portfolioBuilder->build($profile),
        ]);
    }

    public function reviews(Request $request, string $identifier): JsonResponse
    {
        $profile = $this->resolvePublicProfile($identifier);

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
        $hiddenFromDiscovery = UserSetting::userIdsHiddenFromDiscovery();

        $query = $this->jobCompletionStats->applyCountsQuery(ArtisanProfile::query())
            ->where('profile_status', 'approved')
            ->when($hiddenFromDiscovery !== [], fn ($q) => $q->whereNotIn('user_id', $hiddenFromDiscovery));

        if (preg_match('/^\d+$/', $identifier)) {
            $numericId = (int) $identifier;
            $profile = (clone $query)->where('id', $numericId)->first();
            if ($profile instanceof ArtisanProfile) {
                return $profile;
            }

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
}
