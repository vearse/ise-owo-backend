<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ArtisanProfileStatus;
use App\Enums\ShowcaseVideoStatus;
use App\Enums\VideoMediaStatus;
use App\Jobs\VideoCdn\SyncVideoMediaFromBunnyJob;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\VideoMedia;
use App\Services\VideoCdn\VideoMediaDestroyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShowcasePublishService
{
    public function __construct(
        private VideoMediaDestroyService $videoDestroyer,
    ) {}

    /**
     * @param  array{
     *   video_media_uuid: string,
     *   artisan_service_id: int,
     *   caption?: string|null,
     *   location_label?: string|null,
     *   is_before_after?: bool,
     *   client_duration_seconds?: int|null
     * }  $input
     */
    public function publish(User $user, array $input): ShowcaseVideo
    {
        $profile = $user->artisanProfile;
        if ($profile === null) {
            throw ValidationException::withMessages(['artisan' => ['Artisan profile required.']]);
        }

        $status = $profile->profile_status instanceof ArtisanProfileStatus
            ? $profile->profile_status
            : ArtisanProfileStatus::tryFrom((string) $profile->profile_status);

        if ($status !== ArtisanProfileStatus::Approved && $profile->approved_at === null) {
            throw ValidationException::withMessages(['artisan' => ['Only approved artisans can publish showcase videos.']]);
        }

        if (! ShowcaseSettings::isOpen()) {
            $opensAt = ShowcaseSettings::opensAtIso();
            $message = $opensAt
                ? sprintf('Showcase is not open yet. It opens at %s.', $opensAt)
                : 'Showcase is currently closed. Check back later.';
            throw ValidationException::withMessages(['showcase' => [$message]]);
        }

        $maxActive = ShowcaseSettings::maxActive();
        $blockingCount = ShowcaseVideo::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', [ShowcaseVideoStatus::Active, ShowcaseVideoStatus::Processing])
            ->count();

        if ($blockingCount >= $maxActive) {
            throw ValidationException::withMessages([
                'showcase' => [sprintf('You already have %d active showcase video(s). Wait for expiry or delete one.', $maxActive)],
            ]);
        }

        $video = VideoMedia::query()->where('uuid', $input['video_media_uuid'])->first();
        if ($video === null) {
            throw ValidationException::withMessages(['video_media_uuid' => ['Video not found.']]);
        }

        if ((int) $video->uploaded_by !== (int) $user->id) {
            throw ValidationException::withMessages(['video_media_uuid' => ['You do not own this video upload.']]);
        }

        if ($video->context !== 'artisan_showcase_video') {
            throw ValidationException::withMessages(['video_media_uuid' => ['Invalid video upload context.']]);
        }

        $existing = ShowcaseVideo::query()->where('video_media_id', $video->id)->first();
        if ($existing !== null) {
            return $existing->load(['videoMedia', 'artisanService']);
        }

        $service = ArtisanService::query()
            ->where('id', (int) $input['artisan_service_id'])
            ->where('artisan_profile_id', $profile->id)
            ->whereNull('deleted_at')
            ->first();

        if ($service === null) {
            throw ValidationException::withMessages(['artisan_service_id' => ['Related service not found on your profile.']]);
        }

        $clientDuration = isset($input['client_duration_seconds']) ? (int) $input['client_duration_seconds'] : null;
        $maxDuration = (int) config('video_cdn.contexts.artisan_showcase_video.max_duration_seconds', 60);
        if ($clientDuration !== null && $clientDuration > $maxDuration) {
            throw ValidationException::withMessages([
                'client_duration_seconds' => [sprintf('Video must be %d seconds or less.', $maxDuration)],
            ]);
        }

        if ($video->duration_seconds !== null && (int) $video->duration_seconds > $maxDuration) {
            throw ValidationException::withMessages([
                'video_media_uuid' => [sprintf('Encoded video exceeds %d seconds.', $maxDuration)],
            ]);
        }

        $videoReady = $video->status === VideoMediaStatus::Ready;
        $now = now();

        return DB::transaction(function () use ($profile, $video, $service, $input, $videoReady, $now): ShowcaseVideo {
            $row = ShowcaseVideo::query()->create([
                'artisan_profile_id' => $profile->id,
                'video_media_id' => $video->id,
                'artisan_service_id' => $service->id,
                'caption' => isset($input['caption']) ? mb_substr(trim((string) $input['caption']), 0, 300) : null,
                'location_label' => isset($input['location_label'])
                    ? mb_substr(trim((string) $input['location_label']), 0, 120)
                    : null,
                'is_before_after' => (bool) ($input['is_before_after'] ?? false),
                'status' => $videoReady ? ShowcaseVideoStatus::Active : ShowcaseVideoStatus::Processing,
                'visibility' => 'public',
                'published_at' => $now,
                'expires_at' => $now->copy()->addHours(ShowcaseSettings::lifetimeHours()),
                'originally_showcase' => true,
            ]);

            $video->subject_type = ShowcaseVideo::class;
            $video->subject_id = $row->id;
            $video->save();

            $showcase = $row->load(['videoMedia', 'artisanService']);

            if (! $videoReady && $video->id !== null) {
                SyncVideoMediaFromBunnyJob::dispatch($video->id)->delay(now()->addSeconds(15));
            }

            return $showcase;
        });
    }

    public function destroyForOwner(User $user, ShowcaseVideo $row): void
    {
        $profile = $user->artisanProfile;
        abort_if($profile === null || (int) $row->artisan_profile_id !== (int) $profile->id, 403);

        DB::transaction(function () use ($user, $row): void {
            $video = $row->videoMedia;
            $row->status = ShowcaseVideoStatus::Removed;
            $row->save();
            $row->delete();

            if ($video !== null) {
                $this->videoDestroyer->destroyForUser($user, $video);
            }
        });
    }

    /**
     * When Bunny marks video ready, promote linked processing showcase to active.
     */
    public function onVideoMediaReady(VideoMedia $video): void
    {
        if ($video->subject_type !== ShowcaseVideo::class || $video->subject_id === null) {
            return;
        }

        $row = ShowcaseVideo::query()->find($video->subject_id);
        if ($row === null) {
            return;
        }

        $maxDuration = (int) config('video_cdn.contexts.artisan_showcase_video.max_duration_seconds', 60);
        if ($video->duration_seconds !== null && (int) $video->duration_seconds > $maxDuration) {
            $row->status = ShowcaseVideoStatus::Failed;
            $row->save();

            return;
        }

        if ($row->status === ShowcaseVideoStatus::Processing) {
            $row->status = ShowcaseVideoStatus::Active;
            if ($row->published_at === null) {
                $row->published_at = now();
            }
            if ($row->expires_at === null) {
                $row->expires_at = now()->addHours(ShowcaseSettings::lifetimeHours());
            }
            $row->save();
        }
    }

    public function onVideoMediaFailed(VideoMedia $video): void
    {
        if ($video->subject_type !== ShowcaseVideo::class || $video->subject_id === null) {
            return;
        }

        $row = ShowcaseVideo::query()->find($video->subject_id);
        if ($row === null) {
            return;
        }

        if (in_array($row->status, [ShowcaseVideoStatus::Processing, ShowcaseVideoStatus::Active], true)) {
            $row->status = ShowcaseVideoStatus::Failed;
            $row->save();
        }
    }
}
