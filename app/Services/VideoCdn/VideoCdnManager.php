<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Contracts\VideoCdn\VideoCdnDriver;
use App\Models\VideoMedia;
use App\Services\VideoCdn\Drivers\BunnyStreamDriver;
use App\Services\VideoCdn\Drivers\NullVideoDriver;
use InvalidArgumentException;

final class VideoCdnManager
{
    public function driver(?string $name = null): VideoCdnDriver
    {
        $name = $name ?? (string) config('video_cdn.driver', 'bunny');

        return match ($name) {
            'bunny' => app(BunnyStreamDriver::class),
            'null' => app(NullVideoDriver::class),
            default => throw new InvalidArgumentException("Unsupported video CDN driver [{$name}]."),
        };
    }

    public function isConfigured(): bool
    {
        return $this->driver()->isConfigured();
    }

    /**
     * Fresh CDN URLs (signed when token auth is configured).
     *
     * @return array{playback_url: string|null, mp4_url: string|null, thumbnail_url: string|null}
     */
    public function resolvedMediaUrls(VideoMedia $media): array
    {
        $remoteId = trim((string) $media->remote_id);
        if ($media->driver === 'bunny' && $remoteId !== '' && $this->isConfigured()) {
            $metadata = is_array($media->metadata) ? $media->metadata : [];
            $urls = $this->driver()->playbackUrls($remoteId, [
                'mp4_file' => $metadata['mp4_file'] ?? null,
                'video_height' => $metadata['video_height'] ?? null,
                'available_resolutions' => $metadata['available_resolutions'] ?? null,
            ]);

            return [
                'playback_url' => $urls['playback_url'] ?? null,
                'mp4_url' => $urls['mp4_url'] ?? null,
                'thumbnail_url' => $urls['thumbnail_url'] ?? null,
            ];
        }

        $metadata = is_array($media->metadata) ? $media->metadata : [];

        return [
            'playback_url' => $media->playback_url,
            'mp4_url' => $metadata['mp4_url'] ?? null,
            'thumbnail_url' => $media->thumbnail_url,
        ];
    }
}
