<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseReportStatus;
use App\Enums\ShowcaseVideoStatus;
use App\Models\Admin;
use App\Models\ShowcaseReport;
use App\Models\ShowcaseVideo;
use App\Services\VideoCdn\VideoMediaDestroyService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ShowcaseModerationService
{
    public function __construct(
        private VideoMediaDestroyService $videoDestroyer,
        private ShowcaseQueryService $queries,
    ) {}

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateVideos(string $status = 'active', int $perPage = 20): LengthAwarePaginator
    {
        $perPage = min(100, max(5, $perPage));

        $query = ShowcaseVideo::query()
            ->with(['videoMedia', 'artisanProfile.user', 'artisanService.service'])
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('published_at');

        /** @var LengthAwarePaginator<ShowcaseVideo> $paginator */
        $paginator = $query->paginate($perPage);

        return $paginator->through(fn (ShowcaseVideo $v) => array_merge(
            $this->queries->formatVideo($v, true),
            [
                'artisan_name' => $v->artisanProfile?->user?->name,
                'artisan_username' => $v->artisanProfile?->user?->username,
            ],
        ));
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateReports(int $perPage = 20): LengthAwarePaginator
    {
        $perPage = min(100, max(5, $perPage));

        /** @var LengthAwarePaginator<ShowcaseReport> $paginator */
        $paginator = ShowcaseReport::query()
            ->with(['showcaseVideo.artisanProfile.user', 'reporter:id,name'])
            ->where('status', ShowcaseReportStatus::Pending)
            ->orderByDesc('id')
            ->paginate($perPage);

        return $paginator->through(fn (ShowcaseReport $report): array => [
            'id' => $report->id,
            'reason' => $report->reason,
            'status' => $report->status instanceof ShowcaseReportStatus ? $report->status->value : (string) $report->status,
            'created_at' => $report->created_at?->toIso8601String(),
            'reporter_name' => $report->reporter?->name,
            'showcase' => $report->showcaseVideo
                ? $this->queries->formatVideo($report->showcaseVideo->loadMissing(['videoMedia', 'artisanService.service']), true)
                : null,
        ]);
    }

    public function remove(ShowcaseVideo $video, Admin $admin, ?string $reason = null): void
    {
        DB::transaction(function () use ($video, $admin, $reason): void {
            $video->status = ShowcaseVideoStatus::Removed;
            $video->moderated_at = now();
            $video->moderated_by = $admin->id;
            $video->moderation_reason = $reason;
            $video->save();
            $video->delete();

            $media = $video->videoMedia;
            if ($media !== null && $media->remote_id) {
                try {
                    $this->videoDestroyer->destroyForUser(
                        $video->artisanProfile?->user ?? $media->uploadedBy,
                        $media,
                    );
                } catch (\Throwable) {
                    // keep moderation row even if remote delete fails
                }
            }
        });
    }

    public function dismissReport(ShowcaseReport $report, Admin $admin, ?string $notes = null): void
    {
        $report->status = ShowcaseReportStatus::Dismissed;
        $report->reviewed_by = $admin->id;
        $report->reviewed_at = now();
        $report->admin_notes = $notes;
        $report->save();
    }
}
