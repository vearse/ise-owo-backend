<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\VideoMediaStatus;
use App\Models\ArtisanFavourite;
use App\Models\ArtisanProfile;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\UserSetting;
use App\Support\ApiUserFormatter;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

final class ShowcasePublicQueryService
{
    public function __construct(
        private ShowcaseQueryService $queries,
        private ShowcaseReactionService $reactions,
        private ArtisanFavouriteService $favourites,
    ) {}

    /**
     * @return array{data: list<array<string, mixed>>, next_cursor: string|null, has_more: bool}
     */
    public function feed(?User $viewer, int $perPage = 12, ?string $cursor = null): array
    {
        $perPage = min(30, max(1, $perPage));
        $hidden = UserSetting::userIdsHiddenFromDiscovery();

        $profileIds = ShowcaseVideo::query()
            ->select('artisan_profile_id')
            ->where('status', ShowcaseVideoStatus::Active)
            ->whereHas('videoMedia', fn ($q) => $q->where('status', VideoMediaStatus::Ready))
            ->when($viewer !== null, function (Builder $q) use ($viewer): void {
                $profileId = $viewer->artisanProfile?->id;
                if ($profileId !== null) {
                    $q->where('artisan_profile_id', '!=', $profileId);
                }
            })
            ->whereHas('artisanProfile', function (Builder $q) use ($hidden): void {
                $q->where('profile_status', 'approved')
                    ->when($hidden !== [], fn (Builder $inner) => $inner->whereNotIn('user_id', $hidden));
            })
            ->groupBy('artisan_profile_id')
            ->orderByDesc(DB::raw('MAX(published_at)'))
            ->limit($perPage + 1);

        if ($cursor !== null && $cursor !== '') {
            $cursorDate = ShowcaseVideo::query()
                ->where('uuid', $cursor)
                ->value('published_at');
            if ($cursorDate !== null) {
                $profileIds->havingRaw('MAX(published_at) < ?', [$cursorDate]);
            }
        }

        $ids = $profileIds->pluck('artisan_profile_id')->values()->all();
        $hasMore = count($ids) > $perPage;
        if ($hasMore) {
            $ids = array_slice($ids, 0, $perPage);
        }

        $profiles = ArtisanProfile::query()
            ->with([
                'user',
                'baseLga',
                'preferredCatalogService.category',
                'showcaseVideos' => fn ($q) => $this->activeReadyClipsQuery($q),
            ])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $data = [];
        foreach ($ids as $profileId) {
            $profile = $profiles->get($profileId);
            if ($profile === null) {
                continue;
            }
            $data[] = $this->formatFeedItem($profile, $viewer);
        }

        $nextCursor = null;
        if ($hasMore && $data !== []) {
            $lastClips = end($data)['clips'] ?? [];
            $nextCursor = $lastClips[0]['uuid'] ?? null;
        }

        return [
            'data' => $data,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * Favourited artisans with active ready showcase clips (most recently favourited first).
     *
     * @return array{data: list<array<string, mixed>>, next_cursor: string|null, has_more: bool}
     */
    public function favouritesFeed(User $viewer, int $perPage = 12, ?string $cursor = null): array
    {
        $perPage = min(30, max(1, $perPage));

        $favouriteProfileIds = ArtisanFavourite::query()
            ->where('user_id', $viewer->id)
            ->orderByDesc('created_at')
            ->pluck('artisan_profile_id')
            ->values()
            ->all();

        if ($favouriteProfileIds === []) {
            return [
                'data' => [],
                'next_cursor' => null,
                'has_more' => false,
            ];
        }

        $hidden = UserSetting::userIdsHiddenFromDiscovery();
        $orderMap = array_flip($favouriteProfileIds);

        $profiles = ArtisanProfile::query()
            ->with([
                'user',
                'baseLga',
                'preferredCatalogService.category',
                'showcaseVideos' => fn ($q) => $this->activeReadyClipsQuery($q),
            ])
            ->whereIn('id', $favouriteProfileIds)
            ->where('profile_status', 'approved')
            ->when($hidden !== [], fn (Builder $q) => $q->whereHas(
                'user',
                fn (Builder $u) => $u->whereNotIn('id', $hidden),
            ))
            ->get()
            ->filter(fn (ArtisanProfile $profile) => $profile->showcaseVideos->isNotEmpty())
            ->sortBy(fn (ArtisanProfile $profile) => $orderMap[$profile->id] ?? PHP_INT_MAX)
            ->values();

        $offset = 0;
        if ($cursor !== null && $cursor !== '') {
            $cursorIndex = (int) $cursor;
            if ($cursorIndex > 0) {
                $offset = $cursorIndex;
            }
        }

        $slice = $profiles->slice($offset, $perPage + 1)->values();
        $hasMore = $slice->count() > $perPage;
        if ($hasMore) {
            $slice = $slice->take($perPage);
        }

        $data = $slice
            ->map(fn (ArtisanProfile $profile) => $this->formatFeedItem($profile, $viewer))
            ->values()
            ->all();

        $nextCursor = $hasMore ? (string) ($offset + $perPage) : null;

        return [
            'data' => $data,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function explore(
        ?User $viewer,
        int $page = 1,
        int $perPage = 12,
        ?string $search = null,
        ?int $serviceCategoryId = null,
        ?int $serviceId = null,
        ?int $lgaId = null,
        string $sort = 'trending',
    ): LengthAwarePaginator {
        $perPage = min(30, max(1, $perPage));
        $hidden = UserSetting::userIdsHiddenFromDiscovery();

        $query = ShowcaseVideo::query()
            ->with([
                'videoMedia',
                'artisanService.service',
                'artisanService.serviceCategory',
                'artisanProfile.user',
                'artisanProfile.baseLga',
                'artisanProfile.preferredCatalogService',
            ])
            ->where('status', ShowcaseVideoStatus::Active)
            ->whereHas('videoMedia', fn ($q) => $q->where('status', VideoMediaStatus::Ready))
            ->whereHas('artisanProfile', function (Builder $q) use ($hidden): void {
                $q->where('profile_status', 'approved')
                    ->when($hidden !== [], fn (Builder $inner) => $inner->whereNotIn('user_id', $hidden));
            });

        if ($viewer !== null && $viewer->artisanProfile !== null) {
            $query->where('artisan_profile_id', '!=', $viewer->artisanProfile->id);
        }

        if ($serviceCategoryId !== null) {
            $query->whereHas('artisanService', fn ($q) => $q->where('service_category_id', $serviceCategoryId));
        }

        if ($serviceId !== null) {
            $query->whereHas('artisanService', fn ($q) => $q->where('service_id', $serviceId));
        }

        if ($lgaId !== null) {
            $query->whereHas('artisanProfile', fn ($q) => $q->where('base_lga_id', $lgaId));
        }

        if ($search !== null && trim($search) !== '') {
            $like = '%'.trim($search).'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('caption', 'like', $like)
                    ->orWhere('location_label', 'like', $like)
                    ->orWhereHas('artisanProfile.user', fn ($u) => $u->where('name', 'like', $like))
                    ->orWhereHas('artisanService.service', fn ($s) => $s->where('name', 'like', $like));
            });
        }

        $this->applyExploreSort($query, $sort);

        /** @var LengthAwarePaginator<ShowcaseVideo> $paginator */
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return $paginator->through(fn (ShowcaseVideo $v) => $this->formatExploreClip($v, $viewer));
    }

    /**
     * @return array{artisan: array<string, mixed>, clips: list<array<string, mixed>>, portfolio_videos: list<array<string, mixed>>}
     */
    public function artisanByUsername(string $username, ?User $viewer): array
    {
        $profile = ArtisanProfile::query()
            ->where('profile_status', 'approved')
            ->whereHas('user', fn ($q) => $q->where('username', $username))
            ->with([
                'user',
                'baseLga',
                'preferredCatalogService.category',
                'showcaseVideos' => fn ($q) => $this->activeReadyClipsQuery($q),
            ])
            ->firstOrFail();

        $portfolio = ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service'])
            ->where('artisan_profile_id', $profile->id)
            ->where('status', ShowcaseVideoStatus::Portfolio)
            ->orderByDesc('archived_at')
            ->limit(20)
            ->get()
            ->map(fn (ShowcaseVideo $v) => $this->queries->formatVideo($v))
            ->values()
            ->all();

        return [
            'artisan' => $this->formatArtisanSummary($profile),
            'clips' => $profile->showcaseVideos
                ->map(fn (ShowcaseVideo $v) => $this->formatPublicClip($v, $viewer))
                ->values()
                ->all(),
            'portfolio_videos' => $portfolio,
        ];
    }

    public function single(string $uuid, ?User $viewer): array
    {
        $video = ShowcaseVideo::query()
            ->with([
                'videoMedia',
                'artisanService.service',
                'artisanService.serviceCategory',
                'artisanProfile.user',
                'artisanProfile.baseLga',
            ])
            ->where('uuid', $uuid)
            ->whereIn('status', [ShowcaseVideoStatus::Active, ShowcaseVideoStatus::Portfolio])
            ->firstOrFail();

        return $this->formatPublicClip($video, $viewer, true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function portfolioVideosForUsername(string $username): array
    {
        $profile = ArtisanProfile::query()
            ->where('profile_status', 'approved')
            ->whereHas('user', fn ($q) => $q->where('username', $username))
            ->firstOrFail();

        return ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service'])
            ->where('artisan_profile_id', $profile->id)
            ->where('status', ShowcaseVideoStatus::Portfolio)
            ->orderByDesc('archived_at')
            ->get()
            ->map(fn (ShowcaseVideo $v) => $this->queries->formatVideo($v))
            ->values()
            ->all();
    }

    /**
     * @param  Builder<ShowcaseVideo>|HasMany<ShowcaseVideo>  $query
     * @return Builder<ShowcaseVideo>|HasMany<ShowcaseVideo>
     */
    private function activeReadyClipsQuery(Builder|HasMany $query): Builder|HasMany
    {
        return $query
            ->with(['videoMedia', 'artisanService.service', 'artisanService.serviceCategory'])
            ->where('status', ShowcaseVideoStatus::Active)
            ->whereHas('videoMedia', fn ($m) => $m->where('status', VideoMediaStatus::Ready))
            ->orderByDesc('published_at');
    }

    /**
     * @param  Builder<ShowcaseVideo>  $query
     */
    private function applyExploreSort(Builder $query, string $sort): void
    {
        match ($sort) {
            'newest' => $query->orderByDesc('published_at'),
            'most_viewed' => $query->orderByDesc('views_count')->orderByDesc('published_at'),
            'nearest' => $query->orderByDesc('published_at'),
            default => $query
                ->orderByDesc(DB::raw(ShowcaseTrendingScore::sqlExpression()))
                ->orderByDesc('published_at'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFeedItem(ArtisanProfile $profile, ?User $viewer): array
    {
        return [
            'artisan' => $this->formatArtisanSummary($profile, $viewer),
            'clips' => $profile->showcaseVideos
                ->map(fn (ShowcaseVideo $v) => $this->formatPublicClip($v, $viewer))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatExploreClip(ShowcaseVideo $video, ?User $viewer): array
    {
        $clip = $this->formatPublicClip($video, $viewer);
        $profile = $video->artisanProfile;

        return array_merge($clip, [
            'artisan' => $profile ? $this->formatArtisanSummary($profile, $viewer) : null,
            'trending_score' => ShowcaseTrendingScore::score($video),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPublicClip(ShowcaseVideo $video, ?User $viewer, bool $expanded = false): array
    {
        $payload = $this->queries->formatVideo($video, true);
        $service = $video->artisanService;
        $profile = $video->artisanProfile;
        $user = $profile?->user;

        $payload['service_category_id'] = $service?->service_category_id;
        $payload['service_id'] = $service?->service_id;
        $payload['artisan_service_id'] = $video->artisan_service_id;
        $payload['artisan_profile_id'] = $video->artisan_profile_id;
        $payload['artisan_user_id'] = $user?->id;
        $payload['estimated_price_from'] = $service?->price_amount;
        $payload['price_type'] = $service?->price_type;

        if ($viewer !== null) {
            $payload['viewer'] = [
                'reactions' => $this->reactions->viewerState($viewer, $video),
                'favourited' => $profile !== null
                    ? $this->favourites->isFavourited($viewer, $profile)
                    : false,
            ];
        }

        if ($expanded && $service !== null) {
            $payload['service'] = [
                'id' => $service->service_id,
                'name' => $service->service?->name,
                'category_id' => $service->service_category_id,
                'price_amount' => $service->price_amount,
                'price_type' => $service->price_type,
            ];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatArtisanSummary(ArtisanProfile $profile, ?User $viewer = null): array
    {
        $user = $profile->user;
        $category = $profile->preferredCatalogService?->category?->name
            ?? $profile->preferredCatalogService?->name;

        $payload = [
            'profile_id' => $profile->id,
            'user_id' => $user?->id,
            'username' => $user?->username,
            'name' => $user?->name,
            'first_name' => $user?->first_name ?? explode(' ', trim((string) $user?->name))[0] ?? null,
            'avatar' => ApiUserFormatter::publicAvatarUrl($user?->avatar),
            'location' => $profile->baseLga?->name,
            'service_category' => $category,
            'is_verified' => (bool) ($user?->is_verified ?? false),
            'total_jobs' => (int) ($profile->total_jobs ?? 0),
            'active_clips_count' => (int) $profile->showcaseVideos?->count(),
        ];

        if ($viewer !== null) {
            $payload['favourited'] = $this->favourites->isFavourited($viewer, $profile);
        }

        return $payload;
    }
}
