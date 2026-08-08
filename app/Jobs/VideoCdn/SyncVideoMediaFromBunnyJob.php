<?php

declare(strict_types=1);

namespace App\Jobs\VideoCdn;

use App\Enums\VideoMediaStatus;
use App\Models\VideoMedia;
use App\Services\VideoCdn\VideoMediaSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SyncVideoMediaFromBunnyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 12;

    /** @return list<int> */
    public function backoff(): array
    {
        return [15, 30, 60, 120, 300, 600, 900, 1200, 1800, 3600];
    }

    public function __construct(
        public int $videoMediaId,
    ) {}

    public function handle(VideoMediaSyncService $sync): void
    {
        $row = VideoMedia::query()->find($this->videoMediaId);
        if ($row === null) {
            return;
        }

        if ($row->status !== VideoMediaStatus::Processing) {
            return;
        }

        $sync->sync($row);

        if ($row->fresh()?->status === VideoMediaStatus::Processing) {
            $this->release(60);
        }
    }
}
