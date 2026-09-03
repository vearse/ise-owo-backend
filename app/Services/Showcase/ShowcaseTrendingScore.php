<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseReactionType;
use App\Enums\ShowcaseVideoStatus;
use App\Enums\VideoMediaStatus;
use App\Models\ArtisanProfile;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ShowcaseTrendingScore
{
    public static function sqlExpression(string $alias = 'showcase_videos'): string
    {
        return sprintf(
            '(%1$s.fires_count * 3 + %1$s.likes_count * 2 + %1$s.bookings_started_count * 5 + %1$s.unique_viewers_count)',
            $alias,
        );
    }

    public static function score(ShowcaseVideo $video): int
    {
        return (int) $video->fires_count * 3
            + (int) $video->likes_count * 2
            + (int) $video->bookings_started_count * 5
            + (int) $video->unique_viewers_count;
    }
}
