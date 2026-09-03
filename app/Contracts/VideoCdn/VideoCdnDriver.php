<?php

declare(strict_types=1);

namespace App\Contracts\VideoCdn;

use App\Data\VideoCdn\VideoRemoteAsset;
use App\Data\VideoCdn\VideoUploadSession;
use App\Data\VideoCdn\VideoWebhookEvent;
use App\Enums\DirectVideoUploadContext;
use App\Models\User;

interface VideoCdnDriver
{
    public function driverName(): string;

    public function isConfigured(): bool;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function createUploadSession(DirectVideoUploadContext $context, User $user, array $meta = []): VideoUploadSession;

    public function verifyRemoteAsset(string $remoteId): VideoRemoteAsset;

    /**
     * @param  array<string, mixed>  $context  Optional: mp4_file, video_height, available_resolutions
     * @return array{playback_url: string|null, thumbnail_url: string|null, mp4_url: string|null, embed_url: string|null}
     */
    public function playbackUrls(string $remoteId, array $context = []): array;

    public function eventFromRemoteAsset(VideoRemoteAsset $asset): ?VideoWebhookEvent;

    public function destroy(string $remoteId): void;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|null>  $headers
     */
    public function parseWebhook(array $payload, array $headers = []): ?VideoWebhookEvent;
}
