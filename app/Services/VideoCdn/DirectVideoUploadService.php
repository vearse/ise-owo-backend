<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Enums\DirectVideoUploadContext;
use App\Enums\VideoMediaStatus;
use App\Jobs\VideoCdn\SyncVideoMediaFromBunnyJob;
use App\Models\AppSetting;
use App\Models\User;
use App\Models\VideoMedia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DirectVideoUploadService
{
    public function __construct(
        private VideoCdnManager $cdn,
    ) {}

    public function maxBytes(): int
    {
        $default = (int) config('video_cdn.default_max_bytes', 104_857_600);

        return AppSetting::getInt(AppSetting::KEY_VIDEO_UPLOAD_MAX_BYTES, $default);
    }

    public function maxDurationSeconds(DirectVideoUploadContext $context): int
    {
        /** @var mixed $ctx */
        $ctx = config('video_cdn.contexts.'.$context->value);
        if (is_array($ctx) && isset($ctx['max_duration_seconds'])) {
            return max(1, (int) $ctx['max_duration_seconds']);
        }

        return max(1, (int) config('video_cdn.default_max_duration_seconds', 60));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function configPayload(DirectVideoUploadContext $context, User $user, array $input = []): array
    {
        if (! $this->cdn->isConfigured()) {
            throw new RuntimeException('Video CDN is not configured.');
        }

        $title = isset($input['title']) ? trim((string) $input['title']) : '';

        $session = $this->cdn->driver()->createUploadSession($context, $user, [
            'title' => $title !== '' ? $title : null,
            'max_bytes' => $this->maxBytes(),
            'max_duration_seconds' => $this->maxDurationSeconds($context),
        ]);

        return $session->toArray();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function confirm(User $user, array $input, ?string $idempotencyKey = null): array
    {
        if ($idempotencyKey !== null && trim($idempotencyKey) !== '') {
            $cacheKey = 'video_upload_confirm:'.sha1((string) $user->id.'|'.trim($idempotencyKey));
            /** @var array<string, mixed>|null $cached */
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $data = Validator::make($input, [
            'context' => ['required', 'string', Rule::in(DirectVideoUploadContext::strings())],
            'remote_id' => ['required', 'string', 'max:64'],
            'bytes' => ['required', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $context = DirectVideoUploadContext::from($data['context']);
        $remoteId = trim((string) $data['remote_id']);
        $bytes = (int) $data['bytes'];
        $maxBytes = $this->maxBytes();

        if ($bytes > $maxBytes) {
            throw ValidationException::withMessages([
                'bytes' => [sprintf('Video exceeds maximum allowed size of %d bytes.', $maxBytes)],
            ]);
        }

        $existing = VideoMedia::query()->where('remote_id', $remoteId)->first();
        if ($existing !== null) {
            if ((int) $existing->uploaded_by !== (int) $user->id) {
                throw ValidationException::withMessages(['remote_id' => ['This upload belongs to another user.']]);
            }

            return $this->formatVideoMediaResponse($existing);
        }

        $remote = $this->cdn->driver()->verifyRemoteAsset($remoteId);

        if ($remote->bytes > 0 && $bytes > $remote->bytes) {
            throw ValidationException::withMessages(['bytes' => ['Reported size exceeds uploaded file size.']]);
        }

        if ($remote->bytes > $maxBytes) {
            throw ValidationException::withMessages(['bytes' => ['Uploaded video exceeds platform size limit.']]);
        }

        $storedBytes = $remote->bytes > 0 ? $remote->bytes : $bytes;
        $status = $remote->encodeStatus === 4
            ? VideoMediaStatus::Ready
            : VideoMediaStatus::Processing;

        $urls = $this->cdn->driver()->playbackUrls($remoteId, $remote->playbackContext);

        $createdRow = null;
        $payload = DB::transaction(function () use ($user, $context, $remoteId, $remote, $storedBytes, $status, $data, $urls, &$createdRow): array {
            $createdRow = VideoMedia::query()->create([
                'uploaded_by' => $user->id,
                'context' => $context->value,
                'driver' => $this->cdn->driver()->driverName(),
                'remote_id' => $remoteId,
                'playback_url' => $remote->playbackUrl,
                'thumbnail_url' => $remote->thumbnailUrl,
                'status' => $status,
                'bytes' => $storedBytes,
                'duration_seconds' => $remote->durationSeconds,
                'metadata' => [
                    'title' => isset($data['title']) ? trim((string) $data['title']) : null,
                    'encode_status' => $remote->encodeStatus,
                    'embed_url' => $urls['embed_url'] ?? null,
                    'mp4_url' => $urls['mp4_url'] ?? null,
                    'mp4_file' => $remote->playbackContext['mp4_file'] ?? null,
                    'video_height' => $remote->playbackContext['video_height'] ?? null,
                    'available_resolutions' => $remote->playbackContext['available_resolutions'] ?? null,
                ],
            ]);

            return $this->formatVideoMediaResponse($createdRow);
        });

        if ($createdRow !== null && $createdRow->status === VideoMediaStatus::Processing) {
            SyncVideoMediaFromBunnyJob::dispatch($createdRow->id)->delay(now()->addSeconds(15));
        }

        if (isset($cacheKey)) {
            Cache::put($cacheKey, $payload, 86_400);
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function formatVideoMediaResponse(VideoMedia $row): array
    {
        $urls = $this->cdn->resolvedMediaUrls($row);

        return [
            'video_media' => [
                'uuid' => $row->uuid,
                'context' => $row->context,
                'driver' => $row->driver,
                'remote_id' => $row->remote_id,
                'status' => $row->status instanceof VideoMediaStatus ? $row->status->value : (string) $row->status,
                'playback_url' => $urls['playback_url'],
                'mp4_url' => $urls['mp4_url'],
                'thumbnail_url' => $urls['thumbnail_url'],
                'bytes' => $row->bytes,
                'duration_seconds' => $row->duration_seconds,
            ],
        ];
    }
}
