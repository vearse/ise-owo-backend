<?php

declare(strict_types=1);

namespace App\Services\VideoCdn\Drivers;

use App\Contracts\VideoCdn\VideoCdnDriver;
use App\Data\VideoCdn\VideoRemoteAsset;
use App\Data\VideoCdn\VideoUploadSession;
use App\Data\VideoCdn\VideoWebhookEvent;
use App\Enums\DirectVideoUploadContext;
use App\Models\User;
use Illuminate\Support\Str;
use RuntimeException;

/** No-op driver for tests and when video CDN is disabled. */
final class NullVideoDriver implements VideoCdnDriver
{
    public function driverName(): string
    {
        return 'null';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function createUploadSession(DirectVideoUploadContext $context, User $user, array $meta = []): VideoUploadSession
    {
        throw new RuntimeException('Video CDN driver is not configured.');
    }

    public function verifyRemoteAsset(string $remoteId): VideoRemoteAsset
    {
        throw new RuntimeException('Video CDN driver is not configured.');
    }

    public function playbackUrls(string $remoteId, array $context = []): array
    {
        return [
            'playback_url' => null,
            'thumbnail_url' => null,
            'mp4_url' => null,
            'embed_url' => null,
        ];
    }

    public function eventFromRemoteAsset(VideoRemoteAsset $asset): ?VideoWebhookEvent
    {
        return null;
    }

    public function destroy(string $remoteId): void
    {
        // no-op
    }

    public function parseWebhook(array $payload, array $headers = []): ?VideoWebhookEvent
    {
        return null;
    }
}
