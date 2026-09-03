<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\VideoCdn\VideoMediaSyncService;
use Illuminate\Console\Command;

final class SyncProcessingVideoMediaCommand extends Command
{
    protected $signature = 'video:sync-processing';

    protected $description = 'Poll Bunny Stream for processing video_media rows and promote ready showcases';

    public function handle(VideoMediaSyncService $sync): int
    {
        if (! app(\App\Services\VideoCdn\VideoCdnManager::class)->isConfigured()) {
            $this->warn('Video CDN is not configured — skipping sync.');

            return self::SUCCESS;
        }

        $updated = $sync->syncProcessing();
        $this->info("Synced {$updated} processing video(s) from Bunny Stream.");

        return self::SUCCESS;
    }
}
