<?php

namespace App\Jobs;

use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\UserSetting;
use App\Notifications\PlanReminderNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendPlanReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $planId,
    ) {}

    public function handle(): void
    {
        try {
            DB::transaction(function (): void {
                $plan = Plan::query()->whereKey($this->planId)->lockForUpdate()->first();
                if (! $plan || $plan->status !== PlanStatus::Pending) {
                    return;
                }
                if ($plan->remind_at->isFuture()) {
                    return;
                }
                $user = $plan->user;
                if (! $user) {
                    $plan->forceFill(['status' => PlanStatus::Failed])->save();

                    return;
                }

                NotificationTopicGate::notify(
                    $user,
                    UserSetting::NOTIFICATION_PROMOS_REFERRALS,
                    new PlanReminderNotification($plan),
                );
                $plan->forceFill([
                    'status' => PlanStatus::Sent,
                    'sent_at' => now(),
                ])->save();
            });
        } catch (\Throwable $e) {
            Log::error('Plan reminder failed', ['plan_id' => $this->planId, 'exception' => $e]);
            Plan::query()->whereKey($this->planId)->where('status', PlanStatus::Pending->value)->update([
                'status' => PlanStatus::Failed->value,
            ]);
        }
    }
}
