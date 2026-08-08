<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Data\VideoCdn\VideoWebhookEvent;
use App\Enums\VideoMediaStatus;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\UserSetting;
use App\Models\VideoMedia;
use App\Notifications\Showcase\ShowcaseVideoFailedNotification;
use App\Notifications\Showcase\ShowcaseVideoReadyNotification;
use App\Services\Notifications\NotificationTopicGate;
use App\Services\Showcase\ShowcasePublishService;
use Illuminate\Support\Facades\Log;

final class BunnyStreamWebhookHandler
{
    public function __construct(
        private VideoCdnManager $cdn,
        private ShowcasePublishService $showcasePublish,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|null>  $headers
     */
    public function handle(array $payload, array $headers = []): void
    {
        $event = $this->cdn->driver()->parseWebhook($payload, $headers);
        if (! $event instanceof VideoWebhookEvent) {
            return;
        }

        $this->applyEvent($event);
    }

    public function applyEvent(VideoWebhookEvent $event): void
    {
        $row = VideoMedia::query()->where('remote_id', $event->remoteId)->first();
        if ($row === null) {
            Log::info('bunny.webhook.orphan', ['remote_id' => $event->remoteId]);

            return;
        }

        $metadata = is_array($row->metadata) ? $row->metadata : [];
        $metadata['last_webhook_event'] = $event->eventType;

        if ($event->failed) {
            $row->status = VideoMediaStatus::Failed;
            $metadata['error'] = $event->errorMessage;
            $row->metadata = $metadata;
            $row->save();
            $this->showcasePublish->onVideoMediaFailed($row);
            $this->notifyShowcaseOwner($row, failed: true);

            return;
        }

        if ($event->ready) {
            $row->status = VideoMediaStatus::Ready;
            $row->playback_url = $event->playbackUrl ?? $row->playback_url;
            $row->thumbnail_url = $event->thumbnailUrl ?? $row->thumbnail_url;
            if ($event->durationSeconds !== null && $event->durationSeconds > 0) {
                $row->duration_seconds = $event->durationSeconds;
            }

            $playbackContext = $metadata;
            try {
                $remote = $this->cdn->driver()->verifyRemoteAsset($event->remoteId);
                $row->playback_url = $remote->playbackUrl ?? $row->playback_url;
                $row->thumbnail_url = $remote->thumbnailUrl ?? $row->thumbnail_url;
                $playbackContext = array_merge($playbackContext, $remote->playbackContext);
            } catch (\Throwable $e) {
                Log::warning('bunny.webhook.playback_context', [
                    'remote_id' => $event->remoteId,
                    'message' => $e->getMessage(),
                ]);
            }

            $urls = $this->cdn->driver()->playbackUrls($event->remoteId, $playbackContext);
            $metadata = array_merge($metadata, $playbackContext);
            $metadata['embed_url'] = $urls['embed_url'] ?? ($metadata['embed_url'] ?? null);
            $metadata['mp4_url'] = $urls['mp4_url'] ?? ($metadata['mp4_url'] ?? null);
            $metadata['mp4_file'] = $metadata['mp4_file'] ?? $this->mp4FileFromUrl($urls['mp4_url'] ?? null);
            $metadata['bunny_encode_status'] = 4;
            $row->metadata = $metadata;
            $row->save();
            $this->showcasePublish->onVideoMediaReady($row);
            $this->notifyShowcaseOwner($row, failed: false);

            return;
        }

        if ($row->status !== VideoMediaStatus::Ready) {
            $row->status = VideoMediaStatus::Processing;
            $row->metadata = $metadata;
            $row->save();
        }
    }

    private function notifyShowcaseOwner(VideoMedia $video, bool $failed): void
    {
        if ($video->subject_type !== ShowcaseVideo::class || $video->subject_id === null) {
            return;
        }

        $showcase = ShowcaseVideo::query()->find($video->subject_id);
        if ($showcase === null) {
            return;
        }

        $user = User::query()->find($video->uploaded_by);
        if ($user === null) {
            return;
        }

        $notification = $failed
            ? new ShowcaseVideoFailedNotification($showcase)
            : new ShowcaseVideoReadyNotification($showcase);

        NotificationTopicGate::notify($user, UserSetting::NOTIFICATION_SHOWCASE, $notification);
    }

    public function verifySecret(?string $provided): bool
    {
        $expected = trim((string) config('video_cdn.bunny.webhook_secret'));
        if ($expected === '') {
            return ! app()->environment('production');
        }

        return is_string($provided) && $provided !== '' && hash_equals($expected, $provided);
    }

    private function mp4FileFromUrl(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return null;
        }

        $file = basename($path);

        return $file !== '' ? $file : null;
    }
}
