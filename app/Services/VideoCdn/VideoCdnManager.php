<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Contracts\VideoCdn\VideoCdnDriver;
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
}
