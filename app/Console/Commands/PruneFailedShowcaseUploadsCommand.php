<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\DirectVideoUploadContext;
use App\Enums\VideoMediaStatus;
use App\Models\VideoMedia;
use App\Services\VideoCdn\VideoCdnManager;
use Illuminate\Console\Command;

final class PruneFailedShowcaseUploadsCommand extends Command
{
    protected $signature = 'showcase:prune-failed-uploads {--hours=48 : Age threshold in hours}';

    protected $description = 'Delete orphan showcase video_media rows that never linked to a showcase';

    public function handle(VideoCdnManager $cdn): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);
        $deleted = 0;

        VideoMedia::query()
            ->where('context', DirectVideoUploadContext::ArtisanShowcaseVideo->value)
            ->whereNull('subject_id')
            ->where('created_at', '<=', $cutoff)
            ->whereIn('status', [
                VideoMediaStatus::Failed->value,
                VideoMediaStatus::PendingUpload->value,
                VideoMediaStatus::Processing->value,
            ])
            ->orderBy('id')
            ->chunkById(50, function ($rows) use ($cdn, &$deleted): void {
                foreach ($rows as $row) {
                    /** @var VideoMedia $row */
                    try {
                        if ($row->remote_id) {
                            $cdn->driver()->destroy($row->remote_id);
                        }
                    } catch (\Throwable) {
                        // continue deleting local row
                    }
                    $row->delete();
                    $deleted++;
                }
            });

        $this->info("Pruned {$deleted} orphan showcase upload(s).");

        return self::SUCCESS;
    }
}
