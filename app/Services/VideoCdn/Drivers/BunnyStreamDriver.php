<?php

declare(strict_types=1);

namespace App\Services\VideoCdn\Drivers;

use App\Contracts\VideoCdn\VideoCdnDriver;
use App\Data\VideoCdn\VideoRemoteAsset;
use App\Data\VideoCdn\VideoUploadSession;
use App\Data\VideoCdn\VideoWebhookEvent;
use App\Enums\DirectVideoUploadContext;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

final class BunnyStreamDriver implements VideoCdnDriver
{
    /** Bunny Stream status: finished / playable. */
    private const STATUS_FINISHED = 4;

    /** Bunny Stream status: error. */
    private const STATUS_ERROR = 5;

    public function driverName(): string
    {
        return 'bunny';
    }

    public function isConfigured(): bool
    {
        return $this->libraryId() !== '' && $this->apiKey() !== '';
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function createUploadSession(DirectVideoUploadContext $context, User $user, array $meta = []): VideoUploadSession
    {
        $this->assertConfigured();

        $title = trim((string) ($meta['title'] ?? ''));
        if ($title === '') {
            $title = sprintf('%s-%s', $context->value, Str::uuid()->toString());
        }

        $body = ['title' => mb_substr($title, 0, 255)];
        $collectionId = $this->collectionIdForContext($context);
        if ($collectionId !== null && $collectionId !== '') {
            $body['collectionId'] = $collectionId;
        }

        $response = Http::withHeaders([
            'AccessKey' => $this->apiKey(),
            'Accept' => 'application/json',
        ])->post($this->apiBase().'/library/'.$this->libraryId().'/videos', $body);

        if (! $response->successful()) {
            throw new RuntimeException('Bunny Stream create video failed: '.$response->body());
        }

        /** @var array<string, mixed> $json */
        $json = $response->json();
        $remoteId = trim((string) ($json['guid'] ?? $json['Guid'] ?? ''));

        if ($remoteId === '') {
            throw new RuntimeException('Bunny Stream create video returned no guid.');
        }

        $expires = time() + $this->signatureTtlSeconds();
        $signature = $this->tusSignature($remoteId, $expires);

        return new VideoUploadSession(
            driver: $this->driverName(),
            remoteId: $remoteId,
            uploadMethod: 'tus',
            tusEndpoint: (string) config('video_cdn.bunny.tus_endpoint'),
            headers: [
                'AuthorizationSignature' => $signature,
                'AuthorizationExpire' => $expires,
                'LibraryId' => (int) $this->libraryId(),
                'VideoId' => $remoteId,
            ],
            maxBytes: (int) ($meta['max_bytes'] ?? config('video_cdn.default_max_bytes')),
            maxDurationSeconds: (int) ($meta['max_duration_seconds'] ?? config('video_cdn.default_max_duration_seconds')),
        );
    }

    public function verifyRemoteAsset(string $remoteId): VideoRemoteAsset
    {
        $this->assertConfigured();
        $remoteId = trim($remoteId);
        if ($remoteId === '') {
            throw new RuntimeException('Missing Bunny video id.');
        }

        /** @var array<string, mixed> $json */
        $json = $this->fetchVideoJson($remoteId);
        $status = (int) ($json['status'] ?? $json['Status'] ?? 0);
        $bytes = (int) ($json['storageSize'] ?? $json['StorageSize'] ?? 0);
        $length = (int) ($json['length'] ?? $json['Length'] ?? 0);

        $urls = $this->playbackUrls($remoteId, $this->videoContextFromJson($json));
        $ready = $status === self::STATUS_FINISHED;

        return new VideoRemoteAsset(
            remoteId: $remoteId,
            bytes: max(0, $bytes),
            durationSeconds: $length > 0 ? $length : null,
            encodeStatus: $status,
            playbackUrl: $ready ? $this->preferredPlaybackUrl($urls) : null,
            thumbnailUrl: $ready ? ($urls['thumbnail_url'] ?? null) : null,
            playbackContext: $this->videoContextFromJson($json),
        );
    }

    public function eventFromRemoteAsset(VideoRemoteAsset $asset): ?VideoWebhookEvent
    {
        $urls = $this->playbackUrls($asset->remoteId, $asset->playbackContext);
        $ready = $asset->encodeStatus === self::STATUS_FINISHED;
        $failed = $asset->encodeStatus === self::STATUS_ERROR;

        return new VideoWebhookEvent(
            remoteId: $asset->remoteId,
            eventType: 'poll',
            ready: $ready,
            failed: $failed,
            durationSeconds: $asset->durationSeconds,
            playbackUrl: $ready ? $this->preferredPlaybackUrl($urls) : null,
            thumbnailUrl: $ready ? ($urls['thumbnail_url'] ?? null) : null,
            errorMessage: $failed ? 'Encoding failed on Bunny Stream.' : null,
        );
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{playback_url: string|null, thumbnail_url: string|null, mp4_url: string|null, embed_url: string|null}
     */
    public function playbackUrls(string $remoteId, array $context = []): array
    {
        $remoteId = trim($remoteId);
        $libraryId = $this->libraryId();
        $host = $this->cdnHostname();

        $embedUrl = $libraryId !== '' && $remoteId !== ''
            ? sprintf('https://player.mediadelivery.net/play/%s/%s', $libraryId, $remoteId)
            : null;

        if ($host === '') {
            return [
                'playback_url' => null,
                'thumbnail_url' => null,
                'mp4_url' => null,
                'embed_url' => $embedUrl,
            ];
        }

        $mp4File = $this->resolveMp4File($remoteId, $context);

        $urls = [
            'playback_url' => sprintf('https://%s/%s/playlist.m3u8', $host, $remoteId),
            'thumbnail_url' => sprintf('https://%s/%s/thumbnail.jpg', $host, $remoteId),
            'mp4_url' => sprintf('https://%s/%s/%s', $host, $remoteId, $mp4File),
            'embed_url' => $embedUrl,
        ];

        if ($this->cdnTokenKey() !== '') {
            foreach (['playback_url', 'thumbnail_url', 'mp4_url'] as $field) {
                if (is_string($urls[$field]) && $urls[$field] !== '') {
                    $urls[$field] = $this->signCdnUrl($urls[$field], $remoteId);
                }
            }
        }

        return $urls;
    }

    /**
     * Bunny Stream CDN token auth: SHA256(securityKey + videoId + expires).
     *
     * @see https://support.bunny.net/hc/en-us/articles/8533327127708
     */
    private function signCdnUrl(string $url, string $remoteId): string
    {
        $expires = time() + $this->cdnTokenTtlSeconds();
        $token = hash('sha256', $this->cdnTokenKey().$remoteId.$expires);
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.'token='.$token.'&expires='.$expires;
    }

    private function cdnTokenKey(): string
    {
        return trim((string) config('video_cdn.bunny.cdn_token_key'));
    }

    private function cdnTokenTtlSeconds(): int
    {
        return max(3600, (int) config('video_cdn.bunny.cdn_token_ttl_seconds', 86_400));
    }

    /**
     * Prefer MP4 when CDN token auth is on (HLS segments need per-segment tokens on Stream).
     *
     * @param  array{playback_url?: string|null, mp4_url?: string|null}  $urls
     */
    private function preferredPlaybackUrl(array $urls): ?string
    {
        $mp4 = isset($urls['mp4_url']) ? trim((string) $urls['mp4_url']) : '';
        $hls = isset($urls['playback_url']) ? trim((string) $urls['playback_url']) : '';

        if ($this->cdnTokenKey() !== '') {
            return $mp4 !== '' ? $mp4 : ($hls !== '' ? $hls : null);
        }

        if ($hls !== '') {
            return $hls;
        }

        return $mp4 !== '' ? $mp4 : null;
    }

    public function destroy(string $remoteId): void
    {
        $this->assertConfigured();
        $remoteId = trim($remoteId);
        if ($remoteId === '') {
            return;
        }

        Http::withHeaders([
            'AccessKey' => $this->apiKey(),
        ])->delete($this->apiBase().'/library/'.$this->libraryId().'/videos/'.$remoteId);
    }

    public function parseWebhook(array $payload, array $headers = []): ?VideoWebhookEvent
    {
        $remoteId = trim((string) ($payload['VideoGuid'] ?? $payload['videoGuid'] ?? $payload['guid'] ?? ''));
        if ($remoteId === '') {
            return null;
        }

        $status = (int) ($payload['Status'] ?? $payload['status'] ?? 0);
        $ready = $status === self::STATUS_FINISHED;
        $failed = $status === self::STATUS_ERROR;
        $context = $this->videoContextFromJson($payload);
        $urls = $this->playbackUrls($remoteId, $context);

        $length = (int) ($payload['Length'] ?? $payload['length'] ?? 0);

        return new VideoWebhookEvent(
            remoteId: $remoteId,
            eventType: (string) ($payload['EventType'] ?? $payload['eventType'] ?? 'status'),
            ready: $ready,
            failed: $failed,
            durationSeconds: $length > 0 ? $length : null,
            playbackUrl: $ready ? $this->preferredPlaybackUrl($urls) : null,
            thumbnailUrl: $ready ? ($urls['thumbnail_url'] ?? null) : null,
            errorMessage: $failed ? trim((string) ($payload['Message'] ?? $payload['message'] ?? 'Encoding failed')) : null,
        );
    }

    public function tusSignature(string $remoteId, int $expiresAt): string
    {
        return hash('sha256', $this->libraryId().$this->apiKey().$expiresAt.$remoteId);
    }

    private function fetchVideoJson(string $remoteId): array
    {
        $response = Http::withHeaders([
            'AccessKey' => $this->apiKey(),
            'Accept' => 'application/json',
        ])->get($this->apiBase().'/library/'.$this->libraryId().'/videos/'.$remoteId);

        if (! $response->successful()) {
            throw new RuntimeException('Bunny Stream video lookup failed: '.$response->body());
        }

        /** @var array<string, mixed> */
        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array{mp4_file: string, video_height: int, available_resolutions: string}
     */
    private function videoContextFromJson(array $json): array
    {
        $available = trim((string) ($json['availableResolutions'] ?? $json['AvailableResolutions'] ?? ''));
        $height = (int) ($json['height'] ?? $json['Height'] ?? 0);

        return [
            'mp4_file' => $this->mp4FileFromVideoMeta($available, $height),
            'video_height' => $height,
            'available_resolutions' => $available,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolveMp4File(string $remoteId, array $context): string
    {
        $stored = trim((string) ($context['mp4_file'] ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        $available = trim((string) ($context['available_resolutions'] ?? ''));
        $height = (int) ($context['video_height'] ?? 0);
        if ($available !== '' || $height > 0) {
            return $this->mp4FileFromVideoMeta($available, $height);
        }

        return 'play_360p.mp4';
    }

    private function mp4FileFromVideoMeta(string $availableResolutions, int $height): string
    {
        $heights = $this->parseResolutionHeights($availableResolutions);
        if ($heights !== []) {
            return sprintf('play_%dp.mp4', max($heights));
        }

        foreach ([1080, 720, 480, 360, 240] as $std) {
            if ($height >= $std) {
                return sprintf('play_%dp.mp4', $std);
            }
        }

        return $height > 0 ? 'original' : 'play_360p.mp4';
    }

    /**
     * @return list<int>
     */
    private function parseResolutionHeights(string $availableResolutions): array
    {
        if ($availableResolutions === '') {
            return [];
        }

        preg_match_all('/(\d+)p/i', $availableResolutions, $matches);
        $heights = array_map('intval', $matches[1] ?? []);
        $heights = array_values(array_filter($heights, fn (int $h): bool => $h > 0));
        sort($heights);

        return $heights;
    }

    private function collectionIdForContext(DirectVideoUploadContext $context): ?string
    {
        /** @var mixed $ctx */
        $ctx = config('video_cdn.contexts.'.$context->value);
        if (! is_array($ctx)) {
            return null;
        }
        $id = $ctx['collection_id'] ?? null;

        return is_string($id) && trim($id) !== '' ? trim($id) : null;
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Bunny Stream is not configured. Set BUNNY_STREAM_LIBRARY_ID and BUNNY_STREAM_API_KEY.');
        }
    }

    private function libraryId(): string
    {
        return trim((string) config('video_cdn.bunny.library_id'));
    }

    private function apiKey(): string
    {
        return trim((string) config('video_cdn.bunny.api_key'));
    }

    private function cdnHostname(): string
    {
        return trim((string) config('video_cdn.bunny.cdn_hostname'));
    }

    private function apiBase(): string
    {
        return rtrim((string) config('video_cdn.bunny.api_base'), '/');
    }

    private function signatureTtlSeconds(): int
    {
        return max(3600, (int) config('video_cdn.bunny.signature_ttl_seconds', 3600));
    }
}
