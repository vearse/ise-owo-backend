<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\ReEngagementNotification;
use App\Services\Engagement\ReEngagementService;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DispatchReengagementCommand extends Command
{
    protected $signature = 'reengagement:dispatch';

    protected $description = 'Notify inactive users on a progressive 2-day+ schedule while they remain away';

    public function handle(ReEngagementService $reEngagement): int
    {
        $baseInterval = (int) config('reengagement.base_interval_days', 2);
        $threshold = now()->subDays($baseInterval);

        User::query()
            ->where('is_active', true)
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '<', $threshold)
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($reEngagement): void {
                foreach ($users as $user) {
                    DB::transaction(function () use ($user, $reEngagement): void {
                        $fresh = User::query()->whereKey($user->id)->lockForUpdate()->first();
                        if (! $fresh) {
                            return;
                        }

                        $sendCount = $reEngagement->resolveNextSend($fresh);
                        if ($sendCount === null) {
                            return;
                        }

                        $copy = $reEngagement->messageFor($fresh, $sendCount);

                        NotificationTopicGate::notify(
                            $fresh,
                            UserSetting::NOTIFICATION_PROMOS_REFERRALS,
                            new ReEngagementNotification(
                                sendCount: $sendCount,
                                messageTier: $copy['tier'],
                                title: $copy['title'],
                                body: $copy['body'],
                            ),
                        );

                        $reEngagement->markSent($fresh);
                    });
                }
            });

        return self::SUCCESS;
    }
}
