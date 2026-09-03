<?php

namespace App\Support\Guest;

use App\Models\ArtisanPortfolioPhoto;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\JobReview;
use App\Support\ApiUserFormatter;

final class GuestArtisanFormatter
{
    /**
     * @return array<string, mixed>
     */
    public static function listItem(ArtisanProfile $profile): array
    {
        $profile->loadMissing(['user', 'baseLga', 'preferredCatalogService', 'portfolioPhotos']);

        $user = $profile->user;
        $categoryName = self::categoryName($profile);
        $avatarFields = $profile->publicAvatarFields();

        return [
            'id' => $profile->id,
            'username' => $user?->username,
            'name' => $user?->name,
            'avatar' => $avatarFields['display_avatar'],
            'live_avatar' => $avatarFields['live_avatar'],
            'brand_photo_url' => $avatarFields['brand_photo_url'],
            'avatar_display_preference' => $avatarFields['avatar_display_preference'],
            'display_avatar' => $avatarFields['display_avatar'],
            'category' => $categoryName,
            'base_lga' => $profile->baseLga ? [
                'id' => $profile->baseLga->id,
                'name' => $profile->baseLga->name,
            ] : null,
            'base_lga_name' => $profile->baseLga?->name,
            'average_rating' => $profile->average_rating,
            'total_reviews' => (int) ($profile->total_reviews ?? 0),
            'total_jobs' => (int) ($profile->total_jobs ?? 0),
            'portfolio_thumbnail' => self::portfolioThumbnail($profile),
            'is_available' => (bool) $profile->is_available,
            'tier' => $profile->tier,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function show(ArtisanProfile $profile): array
    {
        $profile->loadMissing([
            'user',
            'baseLga',
            'baseState',
            'preferredCatalogService',
            'portfolioPhotos',
            'services.serviceCategory',
            'services.service',
        ]);

        $user = $profile->user;
        $avatarFields = $profile->publicAvatarFields();

        return [
            'id' => $profile->id,
            'username' => $user?->username,
            'name' => $user?->name,
            'avatar' => $avatarFields['display_avatar'],
            'live_avatar' => $avatarFields['live_avatar'],
            'brand_photo_url' => $avatarFields['brand_photo_url'],
            'avatar_display_preference' => $avatarFields['avatar_display_preference'],
            'display_avatar' => $avatarFields['display_avatar'],
            'category' => self::categoryName($profile),
            'bio' => $profile->bio,
            'years_experience' => $profile->years_experience,
            'average_rating' => $profile->average_rating,
            'total_reviews' => (int) ($profile->total_reviews ?? 0),
            'total_jobs' => (int) ($profile->total_jobs ?? 0),
            'tier' => $profile->tier,
            'is_available' => (bool) $profile->is_available,
            'base_lga' => $profile->baseLga ? [
                'id' => $profile->baseLga->id,
                'name' => $profile->baseLga->name,
            ] : null,
            'base_lga_name' => $profile->baseLga?->name,
            'base_state' => $profile->baseState ? [
                'id' => $profile->baseState->id,
                'name' => $profile->baseState->name,
            ] : null,
            'portfolio_images' => self::portfolioImages($profile),
            'services' => $profile->services
                ->filter(fn (ArtisanService $s) => $s->status === 'active' && ! $s->is_hidden_from_customers)
                ->map(fn (ArtisanService $s): array => [
                    'id' => $s->id,
                    'name' => $s->service?->name,
                    'category' => $s->serviceCategory ? [
                        'id' => $s->serviceCategory->id,
                        'name' => $s->serviceCategory->name,
                    ] : null,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function review(JobReview $review): array
    {
        $review->loadMissing(['customer', 'serviceCategory']);

        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'artisan_response' => $review->artisan_response,
            'created_at' => $review->created_at?->toIso8601String(),
            'customer' => $review->customer ? [
                'id' => $review->customer->id,
                'name' => $review->customer->name,
                'avatar' => ApiUserFormatter::publicAvatarUrl($review->customer->avatar),
            ] : null,
            'service_category' => $review->serviceCategory ? [
                'id' => $review->serviceCategory->id,
                'name' => $review->serviceCategory->name,
            ] : null,
        ];
    }

    private static function categoryName(ArtisanProfile $profile): ?string
    {
        if ($profile->preferredCatalogService?->name) {
            return $profile->preferredCatalogService->name;
        }

        $firstService = $profile->services
            ->first(fn (ArtisanService $s) => $s->status === 'active' && ! $s->is_hidden_from_customers);

        return $firstService?->serviceCategory?->name
            ?? $firstService?->service?->name;
    }

    private static function portfolioThumbnail(ArtisanProfile $profile): ?string
    {
        $photo = $profile->portfolioPhotos
            ->filter(fn (ArtisanPortfolioPhoto $p) => $p->is_visible)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->first();

        return $photo?->photo_public_url;
    }

    /**
     * @return list<array{id: int, url: string|null, caption: string|null}>
     */
    private static function portfolioImages(ArtisanProfile $profile): array
    {
        return $profile->portfolioPhotos
            ->filter(fn (ArtisanPortfolioPhoto $p) => $p->is_visible)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->map(fn (ArtisanPortfolioPhoto $p): array => [
                'id' => $p->id,
                'url' => $p->photo_public_url,
                'caption' => $p->caption,
            ])
            ->values()
            ->all();
    }
}
