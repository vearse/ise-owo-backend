<?php

declare(strict_types=1);

namespace App\Jobs\Showcase;

use App\Enums\ShowcaseReactionType;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\Showcase\ShowcaseReactionNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

final class NotifyShowcaseReactionJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public int $showcaseVideoId,
        public int $reactorUserId,
        public string $reactionType,
    ) {}

    public function handle(): void
    {
        $showcase = ShowcaseVideo::query()->with('artisanProfile.user')->find($this->showcaseVideoId);
        if ($showcase === null) {
            return;
        }

        $artisanUser = $showcase->artisanProfile?->user;
        if ($artisanUser === null || (int) $artisanUser->id === $this->reactorUserId) {
            return;
        }

        $type = ShowcaseReactionType::tryFrom($this->reactionType) ?? ShowcaseReactionType::Like;
        $debounceKey = sprintf('showcase:reaction_notify:%d:%s', $showcase->id, $type->value);

        if (! Cache::add($debounceKey, 1, now()->addMinutes(5))) {
            return;
        }

        $reactor = User::query()->find($this->reactorUserId);

        NotificationTopicGate::notify(
            $artisanUser,
            UserSetting::NOTIFICATION_SHOWCASE,
            new ShowcaseReactionNotification($showcase, $reactor, $type),
        );
    }
}
