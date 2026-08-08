<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Enums\VideoMediaStatus;
use App\Models\VideoMedia;
use Illuminate\Support\Facades\Log;

final class VideoMediaSyncService
{
    public function __construct(
        private VideoCdnManager $cdn,
        private BunnyStreamWebhookHandler $handler,
    ) {}

    public function sync(VideoMedia $row): bool
    {
        if ($row->remote_id === null || trim($row->remote_id) === '' || $row->driver !== 'bunny') {
            return false;
        }

        if (! $this->cdn->isConfigured()) {
            return false;
        }

        try {
            $remote = $this->cdn->driver()->verifyRemoteAsset($row->remote_id);
            $event = $this->cdn->driver()->eventFromRemoteAsset($remote);
        } catch (\Throwable $e) {
            Log::warning('video.sync.failed', [
                'video_media_id' => $row->id,
                'remote_id' => $row->remote_id,
                'message' => $e->getMessage(),
            ]);

            return false;
        }

        if ($event === null) {
            return false;
        }

        $beforeStatus = $row->status;
        $this->handler->applyEvent($event);
        $row->refresh();

        return $beforeStatus !== $row->status
            || ($event->ready && $row->status === VideoMediaStatus::Ready)
            || ($event->failed && $row->status === VideoMediaStatus::Failed);
    }

    public function syncProcessing(): int
    {
        $updated = 0;

        VideoMedia::query()
            ->where('driver', 'bunny')
            ->where('status', VideoMediaStatus::Processing)
            ->whereNotNull('remote_id')
            ->orderBy('id')
            ->chunkById(25, function ($rows) use (&$updated): void {
                foreach ($rows as $row) {
                    if ($this->sync($row)) {
                        $updated++;
                    }
                }
            });

        return $updated;
    }
}
