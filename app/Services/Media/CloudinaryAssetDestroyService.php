<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use App\Services\Artisan\CloudinaryUploadService;

final class CloudinaryAssetDestroyService
{
    public function __construct(
        private CloudinaryUploadService $cloudinary,
    ) {}

    public function destroyMediaRecord(Media $media): void
    {
        try {
            $this->cloudinary->destroyRemote($media->public_id, $media->resource_type !== '' ? $media->resource_type : 'image');
        } catch (\Throwable) {
            // Continue with DB deletion if asset already absent
        }

        $media->delete();
    }
}
