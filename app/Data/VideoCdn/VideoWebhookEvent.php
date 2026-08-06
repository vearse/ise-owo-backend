<?php

declare(strict_types=1);

namespace App\Data\VideoCdn;

final readonly class VideoWebhookEvent
{
    public function __construct(
        public string $remoteId,
        public string $eventType,
        public bool $ready,
        public bool $failed,
        public ?int $durationSeconds,
        public ?string $playbackUrl,
        public ?string $thumbnailUrl,
        public ?string $errorMessage,
    ) {}
}
