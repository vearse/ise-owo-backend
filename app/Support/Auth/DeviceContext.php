<?php

declare(strict_types=1);

namespace App\Support\Auth;

final readonly class DeviceContext
{
    public function __construct(
        public ?string $deviceId,
        public ?string $platform,
        public ?string $deviceName = null,
        public ?string $appVersion = null,
    ) {}

    public function hasDeviceId(): bool
    {
        return $this->deviceId !== null && trim($this->deviceId) !== '';
    }

    public function normalizedPlatform(): string
    {
        $platform = strtolower(trim((string) ($this->platform ?? '')));

        return in_array($platform, ['ios', 'android'], true) ? $platform : 'unknown';
    }
}
