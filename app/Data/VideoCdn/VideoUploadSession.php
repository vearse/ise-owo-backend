<?php

declare(strict_types=1);

namespace App\Data\VideoCdn;

final readonly class VideoUploadSession
{
    /**
     * @param  array<string, int|string>  $headers
     */
    public function __construct(
        public string $driver,
        public string $remoteId,
        public string $uploadMethod,
        public string $tusEndpoint,
        public array $headers,
        public int $maxBytes,
        public int $maxDurationSeconds,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'driver' => $this->driver,
            'remote_id' => $this->remoteId,
            'upload_method' => $this->uploadMethod,
            'tus_endpoint' => $this->tusEndpoint,
            'headers' => $this->headers,
            'max_bytes' => $this->maxBytes,
            'max_duration_seconds' => $this->maxDurationSeconds,
        ];
    }
}
