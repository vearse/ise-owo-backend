<?php

declare(strict_types=1);

namespace App\Enums;

enum DirectVideoUploadContext: string
{
    case ArtisanShowcaseVideo = 'artisan_showcase_video';

    /**
     * @return array<int, non-falsy-string>
     */
    public static function strings(): array
    {
        return array_map(static fn (self $c) => $c->value, self::cases());
    }
}
