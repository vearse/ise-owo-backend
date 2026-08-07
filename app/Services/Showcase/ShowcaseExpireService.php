<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Models\ShowcaseVideo;
use Illuminate\Support\Facades\DB;

final class ShowcaseExpireService
{
    public function expireDue(int $chunkSize = 100): int
    {
        $expired = 0;

        ShowcaseVideo::query()
            ->where('status', ShowcaseVideoStatus::Active)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById($chunkSize, function ($rows) use (&$expired): void {
                foreach ($rows as $row) {
                    /** @var ShowcaseVideo $row */
                    DB::transaction(function () use ($row, &$expired): void {
                        $fresh = ShowcaseVideo::query()->lockForUpdate()->find($row->id);
                        if ($fresh === null || $fresh->status !== ShowcaseVideoStatus::Active) {
                            return;
                        }
                        if ($fresh->expires_at === null || $fresh->expires_at->isFuture()) {
                            return;
                        }

                        $fresh->status = ShowcaseVideoStatus::Portfolio;
                        $fresh->archived_at = now();
                        $fresh->save();
                        $expired++;
                    });
                }
            });

        return $expired;
    }
}
