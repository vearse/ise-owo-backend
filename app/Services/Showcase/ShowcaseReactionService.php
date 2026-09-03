<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseReactionType;
use App\Enums\ShowcaseVideoStatus;
use App\Jobs\Showcase\NotifyShowcaseReactionJob;
use App\Models\ShowcaseReaction;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShowcaseReactionService
{
    public function toggle(User $user, ShowcaseVideo $video, ShowcaseReactionType $type): array
    {
        $this->assertCanReact($user, $video);

        $added = false;

        DB::transaction(function () use ($user, $video, $type, &$added): void {
            $existing = ShowcaseReaction::query()
                ->where('showcase_video_id', $video->id)
                ->where('user_id', $user->id)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            $locked = ShowcaseVideo::query()->lockForUpdate()->find($video->id);
            if ($locked === null) {
                return;
            }

            if ($existing !== null) {
                $existing->delete();
                $this->decrementCounter($locked, $type);

                return;
            }

            ShowcaseReaction::query()->create([
                'showcase_video_id' => $video->id,
                'user_id' => $user->id,
                'type' => $type,
            ]);
            $this->incrementCounter($locked, $type);
            $added = true;
        });

        if ($added) {
            NotifyShowcaseReactionJob::dispatch($video->id, $user->id, $type->value);
        }

        $fresh = $video->fresh();

        return [
            'reacted' => $added,
            'type' => $type->value,
            'likes_count' => (int) $fresh?->likes_count,
            'fires_count' => (int) $fresh?->fires_count,
        ];
    }

    public function remove(User $user, ShowcaseVideo $video, ShowcaseReactionType $type): array
    {
        $this->assertCanReact($user, $video);

        DB::transaction(function () use ($user, $video, $type): void {
            $existing = ShowcaseReaction::query()
                ->where('showcase_video_id', $video->id)
                ->where('user_id', $user->id)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                return;
            }

            $existing->delete();

            $locked = ShowcaseVideo::query()->lockForUpdate()->find($video->id);
            if ($locked !== null) {
                $this->decrementCounter($locked, $type);
            }
        });

        $fresh = $video->fresh();

        return [
            'reacted' => false,
            'type' => $type->value,
            'likes_count' => (int) $fresh?->likes_count,
            'fires_count' => (int) $fresh?->fires_count,
        ];
    }

    /**
     * @return array{liked: bool, fired: bool}
     */
    public function viewerState(User $user, ShowcaseVideo $video): array
    {
        $types = ShowcaseReaction::query()
            ->where('showcase_video_id', $video->id)
            ->where('user_id', $user->id)
            ->pluck('type')
            ->map(static fn ($t) => $t instanceof ShowcaseReactionType ? $t->value : (string) $t)
            ->all();

        return [
            'liked' => in_array(ShowcaseReactionType::Like->value, $types, true),
            'fired' => in_array(ShowcaseReactionType::Fire->value, $types, true),
        ];
    }

    private function assertCanReact(User $user, ShowcaseVideo $video): void
    {
        if ($video->status !== ShowcaseVideoStatus::Active) {
            throw ValidationException::withMessages(['showcase' => ['This showcase is no longer active.']]);
        }

        $profile = $video->artisanProfile;
        if ($profile !== null && (int) $profile->user_id === (int) $user->id) {
            throw ValidationException::withMessages(['showcase' => ['You cannot react to your own showcase.']]);
        }
    }

    private function incrementCounter(ShowcaseVideo $video, ShowcaseReactionType $type): void
    {
        if ($type === ShowcaseReactionType::Like) {
            $video->increment('likes_count');
        } else {
            $video->increment('fires_count');
        }
    }

    private function decrementCounter(ShowcaseVideo $video, ShowcaseReactionType $type): void
    {
        if ($type === ShowcaseReactionType::Like) {
            $video->decrement('likes_count');
        } else {
            $video->decrement('fires_count');
        }
    }
}
