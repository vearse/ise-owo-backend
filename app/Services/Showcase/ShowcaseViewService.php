<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Support\Facades\DB;

final class ShowcaseViewService
{
    public function record(
        User $user,
        ShowcaseVideo $video,
        ?string $sessionKey = null,
        bool $completed = false,
        int $watchMs = 0,
    ): array {
        abort_unless($this->canRecordView($user, $video), 404);

        $isNewUnique = false;

        DB::transaction(function () use ($user, $video, $sessionKey, $completed, $watchMs, &$isNewUnique): void {
            $row = \App\Models\ShowcaseView::query()
                ->where('showcase_video_id', $video->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                \App\Models\ShowcaseView::query()->create([
                    'showcase_video_id' => $video->id,
                    'user_id' => $user->id,
                    'session_key' => $sessionKey,
                    'started_at' => now(),
                    'completed' => $completed,
                    'watch_ms' => max(0, $watchMs),
                ]);
                $isNewUnique = true;
            } else {
                $row->completed = $row->completed || $completed;
                $row->watch_ms = max((int) $row->watch_ms, max(0, $watchMs));
                if ($sessionKey !== null && $row->session_key === null) {
                    $row->session_key = $sessionKey;
                }
                $row->save();
            }

            $locked = ShowcaseVideo::query()->lockForUpdate()->find($video->id);
            if ($locked === null) {
                return;
            }

            $locked->increment('views_count');
            if ($isNewUnique) {
                $locked->increment('unique_viewers_count');
            }
            if ($completed) {
                $locked->increment('completions_count');
            }
        });

        $fresh = $video->fresh();

        return [
            'views_count' => (int) $fresh?->views_count,
            'unique_viewers_count' => (int) $fresh?->unique_viewers_count,
            'completions_count' => (int) $fresh?->completions_count,
            'recorded_unique' => $isNewUnique,
        ];
    }

    private function canRecordView(User $user, ShowcaseVideo $video): bool
    {
        $profile = $video->artisanProfile;
        if ($profile === null) {
            return false;
        }

        $isOwner = (int) $profile->user_id === (int) $user->id;
        if ($isOwner) {
            return in_array($video->status, [
                ShowcaseVideoStatus::Active,
                ShowcaseVideoStatus::Processing,
            ], true);
        }

        return $this->isPubliclyVisible($video);
    }

    private function isPubliclyVisible(ShowcaseVideo $video): bool
    {
        if ($video->status !== ShowcaseVideoStatus::Active) {
            return false;
        }

        if ($video->visibility !== 'public') {
            return false;
        }

        $profile = $video->artisanProfile;
        if ($profile === null || $profile->profile_status !== 'approved') {
            return false;
        }

        $hidden = UserSetting::userIdsHiddenFromDiscovery();

        return ! in_array((int) $profile->user_id, $hidden, true);
    }
}
