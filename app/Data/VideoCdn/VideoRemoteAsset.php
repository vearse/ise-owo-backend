<?php

declare(strict_types=1);

namespace App\Data\VideoCdn;

final readonly class VideoRemoteAsset
{
    /**
     * @param  array<string, mixed>  $playbackContext
     */
    public function __construct(
        public string $remoteId,
        public int $bytes,
        public ?int $durationSeconds,
        public int $encodeStatus,
        public ?string $playbackUrl,
        public ?string $thumbnailUrl,
        public array $playbackContext = [],
    ) {}
}
