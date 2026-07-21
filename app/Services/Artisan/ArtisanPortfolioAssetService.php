<?php

namespace App\Services\Artisan;

use App\Models\ArtisanCertification;
use App\Models\ArtisanCertificationFile;
use App\Models\ArtisanPortfolioPhoto;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Media;
use App\Services\Media\CloudinaryAssetDestroyService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtisanPortfolioAssetService
{
    public const MAX_PHOTOS_PER_SERVICE = 6;

    public const MIN_CERTIFICATION_FILES = 1;

    public const MAX_CERTIFICATION_FILES = 3;

    public function __construct(
        private CloudinaryAssetDestroyService $destroyer,
    ) {}

    public function listCertifications(ArtisanProfile $profile): Collection
    {
        return $profile->certifications()
            ->with([
                'serviceCategory',
                'artisanService.service',
                'files',
            ])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  list<array{file_url: string, file_type: string}>  $files
     * @param  array{title: string, issuing_body: string, artisan_service_id: int, issued_date: string}  $meta
     */
    public function createCertificationBatch(ArtisanProfile $profile, array $meta, array $files): ArtisanCertification
    {
        if (count($files) < self::MIN_CERTIFICATION_FILES || count($files) > self::MAX_CERTIFICATION_FILES) {
            throw ValidationException::withMessages([
                'files' => ['Each certification must include between '.self::MIN_CERTIFICATION_FILES.' and '.self::MAX_CERTIFICATION_FILES.' files.'],
            ]);
        }

        /** @phpstan-ignore argument.type */
        $service = ArtisanService::query()
            ->whereKey((int) $meta['artisan_service_id'])
            ->where('artisan_profile_id', $profile->id)
            ->firstOrFail();

        $primary = $files[0];

        return DB::transaction(function () use ($profile, $meta, $files, $service, $primary): ArtisanCertification {
            $cert = $profile->certifications()->create([
                'artisan_service_id' => $service->id,
                'service_category_id' => $service->service_category_id,
                'title' => $meta['title'],
                'issuing_body' => $meta['issuing_body'],
                'issued_date' => $meta['issued_date'],
                'expiry_date' => null,
                'file_url' => $primary['file_url'],
                'file_type' => $primary['file_type'],
                'verification_status' => 'unverified',
                'rejection_reason' => null,
                'is_visible' => false,
            ]);

            foreach ($files as $index => $file) {
                $cert->files()->create([
                    'file_url' => $file['file_url'],
                    'file_type' => $file['file_type'],
                    'sort_order' => $index,
                ]);
            }

            return $cert->fresh(['serviceCategory', 'artisanService.service', 'files']);
        });
    }

    /**
     * @param  array{title?: string, issuing_body?: string, issued_date?: string}  $meta
     */
    public function updateCertificationMetadata(
        ArtisanProfile $profile,
        int $id,
        array $meta,
    ): ArtisanCertification {
        /** @phpstan-ignore argument.type */
        $cert = $profile->certifications()->whereKey($id)->firstOrFail();

        if (! in_array($cert->verification_status, ['unverified', 'rejected', 'need_review'], true)) {
            throw ValidationException::withMessages([
                'certification' => ['Only pending, rejected, or needs-review certifications can be edited.'],
            ]);
        }

        $updates = [];
        if (isset($meta['title']) && is_string($meta['title']) && trim($meta['title']) !== '') {
            $title = trim($meta['title']);
            if (mb_strlen($title) < 5) {
                throw ValidationException::withMessages([
                    'title' => ['Title must be at least 5 characters.'],
                ]);
            }
            $updates['title'] = $title;
        }
        if (isset($meta['issuing_body']) && is_string($meta['issuing_body']) && trim($meta['issuing_body']) !== '') {
            $issuingBody = trim($meta['issuing_body']);
            if (mb_strlen($issuingBody) < 5) {
                throw ValidationException::withMessages([
                    'issuing_body' => ['Issuing body must be at least 5 characters.'],
                ]);
            }
            $updates['issuing_body'] = $issuingBody;
        }
        if (isset($meta['issued_date']) && is_string($meta['issued_date']) && $meta['issued_date'] !== '') {
            $updates['issued_date'] = $meta['issued_date'];
        }

        if ($updates !== []) {
            if (in_array($cert->verification_status, ['rejected', 'need_review'], true)) {
                $updates['verification_status'] = 'unverified';
                $updates['rejection_reason'] = null;
                $updates['admin_review_note'] = null;
            }
            $cert->forceFill($updates)->save();
        }

        return $cert->fresh(['serviceCategory', 'artisanService.service', 'files']);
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
            'verification_status' => 'unverified',
            'is_visible' => false,
        ]);
    }

    public function deleteCertification(ArtisanProfile $profile, int $id): void
    {
        /** @phpstan-ignore argument.type */
        $cert = $profile->certifications()->whereKey($id)->firstOrFail();
        $media = Media::query()
            ->where('subject_type', ArtisanCertification::class)
            ->where('subject_id', $cert->getKey())
            ->get();
        foreach ($media as $m) {
            $this->destroyer->destroyMediaRecord($m);
        }
        $cert->files()->delete();
        $cert->delete();
    }

    public function toggleCertVisibility(ArtisanCertification $cert): void
    {
        if ($cert->verification_status !== 'verified') {
            throw ValidationException::withMessages([
                'certification' => ['Only verified certifications can be shown on your public profile.'],
            ]);
        }
        $cert->forceFill(['is_visible' => ! $cert->is_visible])->save();
    }

    public function listPhotos(ArtisanProfile $profile): Collection
    {
        return $profile->portfolioPhotos()
            ->with(['serviceCategory', 'artisanService.service'])
            ->orderBy('sort_order')
            ->get();
    }

    public function addPhoto(ArtisanProfile $profile, string $photoUrl, int $artisanServiceId, ?string $caption): ArtisanPortfolioPhoto
    {
        /** @phpstan-ignore argument.type */
        $service = ArtisanService::query()
            ->whereKey($artisanServiceId)
            ->where('artisan_profile_id', $profile->id)
            ->firstOrFail();

        $count = $profile->portfolioPhotos()->where('artisan_service_id', $artisanServiceId)->count();
        if ($count >= self::MAX_PHOTOS_PER_SERVICE) {
            throw ValidationException::withMessages([
                'artisan_service_id' => ['Maximum '.self::MAX_PHOTOS_PER_SERVICE.' photos for this offering.'],
            ]);
        }

        $sort = (int) $profile->portfolioPhotos()->max('sort_order') + 1;

        return $profile->portfolioPhotos()->create([
            'artisan_service_id' => $service->id,
            'service_category_id' => $service->service_category_id,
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
