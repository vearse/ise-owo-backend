<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\ReEngagementNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DispatchReengagementCommand extends Command
{
    protected $signature = 'reengagement:dispatch';

    protected $description = 'Notify users who have been inactive for 3+ days (at most once every 3 days)';

    public function handle(): int
    {
        $threshold = now()->subDays(3);

        User::query()
            ->where('is_active', true)
            ->where(function ($q) use ($threshold): void {
                $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $threshold);
            })
            ->where(function ($q) use ($threshold): void {
                $q->whereNull('last_reengagement_notification_at')
                    ->orWhere('last_reengagement_notification_at', '<', $threshold);
            })
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    DB::transaction(function () use ($user): void {
                        $fresh = User::query()->whereKey($user->id)->lockForUpdate()->first();
                        if (! $fresh) {
                            return;
                        }
                        $t = now()->subDays(3);
                        if ($fresh->last_seen_at && $fresh->last_seen_at->gte($t)) {
                            return;
                        }
                        if ($fresh->last_reengagement_notification_at && $fresh->last_reengagement_notification_at->gte($t)) {
                            return;
                        }
                        NotificationTopicGate::notify(
                            $fresh,
                            UserSetting::NOTIFICATION_PROMOS_REFERRALS,
                            new ReEngagementNotification,
                        );
                        $fresh->forceFill(['last_reengagement_notification_at' => now()])->save();
                    });
                }
            });

        return self::SUCCESS;
    }
}
