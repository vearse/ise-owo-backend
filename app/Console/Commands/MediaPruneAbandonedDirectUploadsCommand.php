<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\DirectUploadContext;
use App\Models\Media;
use App\Services\Media\CloudinaryAssetDestroyService;
use Illuminate\Console\Command;

class MediaPruneAbandonedDirectUploadsCommand extends Command
{
    protected $signature = 'media:prune-abandoned-direct-uploads';

    protected $description = 'Remove orphaned direct-upload media rows (no subject morph) older than MEDIA_ABANDONED_AFTER_HOURS (excludes profile + KYC rows that stay unattached intentionally)';

    public function handle(CloudinaryAssetDestroyService $destroyer): int
    {
        $hours = max(1, (int) config('cloudinary_uploads.abandoned_hours', 168));
        $cutoff = now()->subHours($hours);

        $skipContexts = [
            DirectUploadContext::ProfileAvatar->value,
            DirectUploadContext::ArtisanBrandPhoto->value,
            DirectUploadContext::KycAltId->value,
            DirectUploadContext::KycFacePhoto->value,
        ];

        $count = 0;

        Media::query()
            ->whereNull('subject_type')
            ->whereNull('subject_id')
            ->where('created_at', '<', $cutoff)
            ->whereNotIn('context', $skipContexts)
            ->chunkById(75, function ($chunk) use ($destroyer, &$count): void {
                foreach ($chunk as $media) {
                    if (! $media instanceof Media) {
                        continue;
                    }
                    $destroyer->destroyMediaRecord($media);
                    ++$count;
                }
            });

        $this->info(sprintf('Removed %d abandoned media rows.', $count));

        return self::SUCCESS;
    }
}
