<?php

namespace App\Services\Artisan;

use App\Models\ArtisanCertification;
use App\Models\ArtisanPortfolioPhoto;
use App\Models\ArtisanProfile;
use App\Models\Media;
use App\Services\Media\CloudinaryAssetDestroyService;
use Illuminate\Validation\ValidationException;

class ArtisanPortfolioAssetService
{
    public const MAX_PHOTOS_PER_SERVICE = 6;

    public function __construct(
        private CloudinaryAssetDestroyService $destroyer,
    ) {}

    public function listCertifications(ArtisanProfile $profile): \Illuminate\Database\Eloquent\Collection
    {
        return $profile->certifications()->with('serviceCategory')->orderBy('id')->get();
    }

    /**
     * @param  array{title: string, issuing_body?: ?string, service_category_id?: ?int, issued_date?: ?string, expiry_date?: ?string}  $meta
     */
    public function addCertification(ArtisanProfile $profile, string $fileUrl, string $fileType, array $meta): ArtisanCertification
    {
        return $profile->certifications()->create([
            'service_category_id' => $meta['service_category_id'] ?? null,
            'title' => $meta['title'],
            'issuing_body' => $meta['issuing_body'] ?? null,
            'issued_date' => $meta['issued_date'] ?? null,
            'expiry_date' => $meta['expiry_date'] ?? null,
            'file_url' => $fileUrl,
            'file_type' => $fileType,
        ]);
    }

    public function deleteCertification(ArtisanProfile $profile, int $id): void
    {
        /** @phpstan-ignore argument.type */
        $cert = $profile->certifications()->whereKey($id)->firstOrFail();
        $media = Media::query()
            ->where('subject_type', ArtisanCertification::class)
            ->where('subject_id', $cert->getKey())
            ->first();
        if ($media) {
            $this->destroyer->destroyMediaRecord($media);
        }
        $cert->delete();
    }

    public function toggleCertVisibility(ArtisanCertification $cert): void
    {
        $cert->forceFill(['is_visible' => ! $cert->is_visible])->save();
    }

    public function listPhotos(ArtisanProfile $profile): \Illuminate\Database\Eloquent\Collection
    {
        return $profile->portfolioPhotos()->with('serviceCategory')->orderBy('sort_order')->get();
    }

    public function addPhoto(ArtisanProfile $profile, string $photoUrl, ?int $serviceCategoryId, ?string $caption): ArtisanPortfolioPhoto
    {
        $q = $profile->portfolioPhotos();
        if ($serviceCategoryId) {
            $count = (clone $q)->where('service_category_id', $serviceCategoryId)->count();
            if ($count >= self::MAX_PHOTOS_PER_SERVICE) {
                throw ValidationException::withMessages([
                    'service_category_id' => ['Maximum '.self::MAX_PHOTOS_PER_SERVICE.' photos for this service.'],
                ]);
            }
        }

        $sort = (int) $profile->portfolioPhotos()->max('sort_order') + 1;

        return $profile->portfolioPhotos()->create([
            'service_category_id' => $serviceCategoryId,
            'photo_url' => $photoUrl,
            'caption' => $caption,
            'sort_order' => $sort,
        ]);
    }

    public function deletePhoto(ArtisanProfile $profile, int $id): void
    {
        /** @phpstan-ignore argument.type */
        $photo = $profile->portfolioPhotos()->whereKey($id)->firstOrFail();
        $media = Media::query()
            ->where('subject_type', ArtisanPortfolioPhoto::class)
            ->where('subject_id', $photo->getKey())
            ->first();
        if ($media) {
            $this->destroyer->destroyMediaRecord($media);
        }
        $photo->delete();
    }

    public function updatePhotoCaption(ArtisanPortfolioPhoto $photo, ?string $caption): ArtisanPortfolioPhoto
    {
        $photo->forceFill(['caption' => $caption])->save();

        return $photo->fresh();
    }
}
