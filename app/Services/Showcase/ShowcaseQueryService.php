<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\VideoMediaStatus;
use App\Models\ArtisanProfile;
use App\Models\ShowcaseVideo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ShowcaseQueryService
{
    /**
     * @return array{active: list<array<string, mixed>>, portfolio: list<array<string, mixed>>}
     */
    public function ownerLists(ArtisanProfile $profile): array
    {
        $active = ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service'])
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', [ShowcaseVideoStatus::Active, ShowcaseVideoStatus::Processing])
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (ShowcaseVideo $v) => $this->formatVideo($v))
            ->values()
            ->all();

        $portfolio = ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service'])
            ->where('artisan_profile_id', $profile->id)
            ->where('status', ShowcaseVideoStatus::Portfolio)
            ->orderByDesc('archived_at')
            ->get()
            ->map(fn (ShowcaseVideo $v) => $this->formatVideo($v))
            ->values()
            ->all();

        return [
            'active' => $active,
            'portfolio' => $portfolio,
        ];
    }

    /**
     * @return array{active_count: int, max_active: int, can_publish: bool, has_active: bool}
     */
    public function ownerStatus(ArtisanProfile $profile): array
    {
        $max = ShowcaseSettings::maxActive();
        $activeCount = ShowcaseVideo::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', ShowcaseVideoStatus::Active)
            ->count();

        // Processing also blocks a slot if max is 1 (counts toward "has something live/pending")
        $blockingCount = ShowcaseVideo::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', [ShowcaseVideoStatus::Active, ShowcaseVideoStatus::Processing])
            ->count();

        return [
            'active_count' => $activeCount,
            'max_active' => $max,
            'can_publish' => $blockingCount < $max,
            'has_active' => $blockingCount > 0,
        ];
    }

    /**
     * @return array{mine: list<array<string, mixed>>, popular: LengthAwarePaginator}
     */
    public function artisanExplore(ArtisanProfile $profile, int $page = 1, int $perPage = 12): array
    {
        $mine = ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service', 'artisanProfile.user'])
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', [ShowcaseVideoStatus::Active, ShowcaseVideoStatus::Processing, ShowcaseVideoStatus::Portfolio])
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'processing' THEN 1 ELSE 2 END")
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (ShowcaseVideo $v) => $this->formatVideo($v, true))
            ->values()
            ->all();

        $popular = ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service', 'artisanProfile.user'])
            ->where('status', ShowcaseVideoStatus::Active)
            ->where('artisan_profile_id', '!=', $profile->id)
            ->whereHas('videoMedia', fn ($q) => $q->where('status', VideoMediaStatus::Ready))
            ->orderByDesc('views_count')
            ->orderByDesc('published_at')
            ->paginate($perPage, ['*'], 'page', $page);

        $popular->getCollection()->transform(fn (ShowcaseVideo $v) => $this->formatVideo($v, true));

        return [
            'mine' => $mine,
            'popular' => $popular,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatVideo(ShowcaseVideo $v, bool $withArtisan = false): array
    {
        $media = $v->videoMedia;
        $service = $v->artisanService;

        $payload = [
            'uuid' => $v->uuid,
            'status' => $v->status instanceof ShowcaseVideoStatus ? $v->status->value : (string) $v->status,
            'caption' => $v->caption,
            'location_label' => $v->location_label,
            'is_before_after' => (bool) $v->is_before_after,
            'originally_showcase' => (bool) $v->originally_showcase,
            'published_at' => $v->published_at?->toIso8601String(),
            'expires_at' => $v->expires_at?->toIso8601String(),
            'archived_at' => $v->archived_at?->toIso8601String(),
            'views_count' => (int) $v->views_count,
            'likes_count' => (int) $v->likes_count,
            'fires_count' => (int) $v->fires_count,
            'artisan_service_id' => $v->artisan_service_id,
            'service_name' => $service?->service?->name ?? $service?->description,
            'video' => $media === null ? null : [
                'uuid' => $media->uuid,
                'status' => $media->status instanceof VideoMediaStatus ? $media->status->value : (string) $media->status,
                'playback_url' => $media->playback_url,
                'mp4_url' => is_array($media->metadata) ? ($media->metadata['mp4_url'] ?? null) : null,
                'thumbnail_url' => $media->thumbnail_url,
                'duration_seconds' => $media->duration_seconds,
                'bytes' => $media->bytes,
            ],
        ];

        if ($withArtisan) {
            $artisan = $v->artisanProfile;
            $user = $artisan?->user;
            $payload['artisan'] = [
                'profile_id' => $artisan?->id,
                'user_id' => $user?->id,
                'name' => $user?->name,
                'username' => $user?->username,
                'avatar' => $user?->avatar,
            ];
        }

        return $payload;
    }
}
