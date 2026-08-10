<?php

namespace App\Support\Guest;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\VideoMediaStatus;
use App\Models\ArtisanProfile;
use App\Models\ShowcaseVideo;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Services\VideoCdn\VideoCdnManager;
use App\Support\ApiUserFormatter;

final class GuestArtisanPortfolioBuilder
{
    public function __construct(
        private ArtisanJobCompletionStatsService $jobCompletionStats,
        private VideoCdnManager $cdn,
    ) {}

    /**
     * Build a customer-facing portfolio payload matching the authenticated public profile
     * shape, with contact and internal fields removed.
     *
     * @return array<string, mixed>
     */
    public function build(ArtisanProfile $profile): array
    {
        $profile->load([
            'user.kyc',
            'preferredCatalogService',
            'services' => fn ($q) => $q->where('status', 'active')
                ->where('is_hidden_from_customers', false)
                ->with([
                    'serviceCategory',
                    'service',
                    'packages' => fn ($p) => $p->where('is_active', true),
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

        $this->jobCompletionStats->appendToProfile($profile);
        $profile->loadMissing(['baseLga', 'baseState']);

        $user = $profile->user;

        $portfolio = array_merge($profile->toArray(), $profile->publicAvatarFields(), [
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => ApiUserFormatter::publicAvatarUrl($user->avatar),
                'username' => $user->username,
                'created_at' => $user->created_at?->toIso8601String(),
                'is_phone_verified' => (bool) ($user->is_phone_verified ?? $user->is_verified ?? false),
                'is_verified' => (bool) ($user->is_verified ?? false),
                'kyc' => [
                    'nin_verified' => (bool) optional($user->kyc)->nin_verified,
                    'nin_status' => optional($user->kyc)->nin_status,
                    'kyc_status' => optional($user->kyc)->kyc_status,
                ],
            ] : null,
            'base_lga' => $profile->baseLga ? [
                'id' => $profile->baseLga->id,
                'name' => $profile->baseLga->name,
            ] : null,
            'base_state' => $profile->baseState ? [
                'id' => $profile->baseState->id,
                'name' => $profile->baseState->name,
            ] : null,
            'base_lga_name' => $profile->baseLga?->name,
            'preferred_service' => $profile->preferredCatalogService ? [
                'id' => $profile->preferredCatalogService->id,
                'name' => $profile->preferredCatalogService->name,
            ] : null,
            'job_completion_rate_percent' => $this->jobCompletionStats->ratePercent(
                (int) ($profile->completed_jobs_count ?? 0),
                (int) ($profile->assigned_jobs_count ?? 0),
            ),
            'completed_jobs_count' => (int) ($profile->completed_jobs_count ?? 0),
            'assigned_jobs_count' => (int) ($profile->assigned_jobs_count ?? 0),
            'active_showcase_clips' => $this->activeShowcaseClips($profile),
            'portfolio_videos' => $this->portfolioVideos($profile),
            'is_reliable' => ($profile->guarantor_verification_status ?? '') === 'verified',
            'guarantor_verified' => ($profile->guarantor_verification_status ?? '') === 'verified',
        ]);

        return $this->stripSensitiveFields($portfolio);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeShowcaseClipsFor(ArtisanProfile $profile): array
    {
        return $this->activeShowcaseClips($profile);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function portfolioVideosFor(ArtisanProfile $profile): array
    {
        return $this->portfolioVideos($profile);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activeShowcaseClips(ArtisanProfile $profile): array
    {
        return ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service'])
            ->where('artisan_profile_id', $profile->id)
            ->where('status', ShowcaseVideoStatus::Active)
            ->whereHas('videoMedia', fn ($q) => $q->where('status', VideoMediaStatus::Ready))
            ->orderByDesc('published_at')
            ->limit(5)
            ->get()
            ->map(function (ShowcaseVideo $v): array {
                $media = $v->videoMedia;
                $urls = $media !== null ? $this->cdn->resolvedMediaUrls($media) : [
                    'playback_url' => null,
                    'mp4_url' => null,
                    'thumbnail_url' => null,
                ];

                return [
                    'uuid' => $v->uuid,
                    'caption' => $v->caption,
                    'thumbnail_url' => $urls['thumbnail_url'],
                    'playback_url' => $urls['playback_url'],
                    'mp4_url' => $urls['mp4_url'],
                    'service_name' => $v->artisanService?->service?->name,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function portfolioVideos(ArtisanProfile $profile): array
    {
        return ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanService.service'])
            ->where('artisan_profile_id', $profile->id)
            ->where('status', ShowcaseVideoStatus::Portfolio)
            ->orderByDesc('archived_at')
            ->limit(20)
            ->get()
            ->map(function (ShowcaseVideo $v): array {
                $media = $v->videoMedia;
                $urls = $media !== null ? $this->cdn->resolvedMediaUrls($media) : [
                    'playback_url' => null,
                    'mp4_url' => null,
                    'thumbnail_url' => null,
                ];

                return [
                    'uuid' => $v->uuid,
                    'caption' => $v->caption,
                    'originally_showcase' => (bool) $v->originally_showcase,
                    'archived_at' => $v->archived_at?->toIso8601String(),
                    'views_count' => (int) $v->views_count,
                    'service_name' => $v->artisanService?->service?->name,
                    'thumbnail_url' => $urls['thumbnail_url'],
                    'playback_url' => $urls['playback_url'],
                    'mp4_url' => $urls['mp4_url'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $portfolio
     * @return array<string, mixed>
     */
    private function stripSensitiveFields(array $portfolio): array
    {
        unset(
            $portfolio['whatsapp_number'],
            $portfolio['whatsapp_verified'],
            $portfolio['rejection_reason'],
            $portfolio['verification_admin_notes_internal'],
            $portfolio['approved_by'],
            $portfolio['verification_submitted_at'],
            $portfolio['verification_reviewed_at'],
        );

        if (isset($portfolio['user']) && is_array($portfolio['user'])) {
            unset(
                $portfolio['user']['phone'],
                $portfolio['user']['email'],
                $portfolio['user']['password'],
            );
        }

        return $portfolio;
    }
}
