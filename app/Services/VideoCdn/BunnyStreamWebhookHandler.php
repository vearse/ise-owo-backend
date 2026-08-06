<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Data\VideoCdn\VideoWebhookEvent;
use App\Enums\VideoMediaStatus;
use App\Models\VideoMedia;
use Illuminate\Support\Facades\Log;

final class BunnyStreamWebhookHandler
{
    public function __construct(
        private VideoCdnManager $cdn,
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

            return;
        }

        if ($event->ready) {
            $row->status = VideoMediaStatus::Ready;
            $row->playback_url = $event->playbackUrl ?? $row->playback_url;
            $row->thumbnail_url = $event->thumbnailUrl ?? $row->thumbnail_url;
            if ($event->durationSeconds !== null && $event->durationSeconds > 0) {
                $row->duration_seconds = $event->durationSeconds;
            }
            $row->metadata = $metadata;
            $row->save();

            return;
        }

        if ($row->status !== VideoMediaStatus::Ready) {
            $row->status = VideoMediaStatus::Processing;
            $row->metadata = $metadata;
            $row->save();
        }
    }

    public function verifySecret(?string $provided): bool
    {
        $expected = trim((string) config('video_cdn.bunny.webhook_secret'));
        if ($expected === '') {
            return app()->environment('testing');
        }

        return is_string($provided) && hash_equals($expected, $provided);
    }
}
