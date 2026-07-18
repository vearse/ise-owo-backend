<?php

namespace App\Services\Recurring;

use App\Enums\RecurringPlanDispatchStatus;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\RecurringPlan;
use App\Models\RecurringPlanDispatch;
use App\Models\User;
use App\Services\Jobs\ArtisanPoolBuilder;
use App\Services\Jobs\ArtisanRanker;
use App\Services\Notifications\RecurringPlanNotifier;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecurringPlanDispatchService
{
    public function __construct(
        private ArtisanPoolBuilder $poolBuilder,
        private ArtisanRanker $ranker,
        private RecurringPlanNotifier $notifier,
    ) {}

    /**
     * @param  list<int>  $excludeArtisanIds
     * @return list<int>
     */
    public function dispatchPlan(RecurringPlan $plan, User $customer, array $excludeArtisanIds = [], bool $forcePool = false): array
    {
        $this->cancelOpenDispatches($plan);

        $preferredId = $plan->preferred_artisan_id ? (int) $plan->preferred_artisan_id : null;
        if ($preferredId && ! in_array($preferredId, $excludeArtisanIds, true)) {
            $profile = ArtisanProfile::query()->where('user_id', $preferredId)->first();
            if ($profile && $this->isEligible($profile, $plan, $customer)) {
                return $this->sendToArtisans($plan, collect([$profile]));
            }
        }

        if (! $forcePool && ! $plan->allow_artisan_replacement) {
            return [];
        }

        $stub = $this->jobStubFromPlan($plan, $customer);
        $profiles = $this->ranker->rank($this->poolBuilder->eligibleProfiles($stub), $stub)
            ->filter(fn (ArtisanProfile $p) => ! in_array((int) $p->user_id, $excludeArtisanIds, true))
            ->take((int) config('jobs.broadcast_pool_size', 7));

        if ($profiles->isEmpty()) {
            return [];
        }

        return $this->sendToArtisans($plan, $profiles);
    }

    public function acceptDispatch(RecurringPlan $plan, User $artisan): RecurringPlan
    {
        $dispatch = $this->openDispatchForArtisan($plan, $artisan);
        if (! $dispatch) {
            abort(422, 'No open recurring offer for you.');
        }

        return DB::transaction(function () use ($plan, $dispatch, $artisan): RecurringPlan {
            $dispatch->update([
                'status' => RecurringPlanDispatchStatus::Accepted,
                'responded_at' => now(),
            ]);

            RecurringPlanDispatch::query()
                ->where('recurring_plan_id', $plan->id)
                ->where('id', '!=', $dispatch->id)
                ->where('status', RecurringPlanDispatchStatus::Sent)
                ->update(['status' => RecurringPlanDispatchStatus::Cancelled]);

            if (! $plan->preferred_artisan_id) {
                $plan->preferred_artisan_id = $artisan->id;
            }

            $plan->save();

            return $plan;
        });
    }

    public function declineDispatch(RecurringPlan $plan, User $artisan, ?string $reason = null): RecurringPlan
    {
        $dispatch = $this->openDispatchForArtisan($plan, $artisan);
        if (! $dispatch) {
            abort(422, 'No open recurring offer for you.');
        }

        return DB::transaction(function () use ($plan, $dispatch, $artisan, $reason): RecurringPlan {
            $dispatch->update([
                'status' => RecurringPlanDispatchStatus::Rejected,
                'responded_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $plan->loadMissing('customer');
            $exclude = RecurringPlanDispatch::query()
                ->where('recurring_plan_id', $plan->id)
                ->whereIn('status', [
                    RecurringPlanDispatchStatus::Rejected,
                    RecurringPlanDispatchStatus::Cancelled,
                ])
                ->pluck('artisan_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($plan->allow_artisan_replacement && $plan->customer) {
                $notified = $this->dispatchPlan($plan->fresh(), $plan->customer, $exclude);
                if ($notified === []) {
                    $this->notifier->notifyCustomerPlanDeclined($plan);
                }
            } else {
                $this->notifier->notifyCustomerPlanDeclined($plan);
            }

            return $plan->fresh();
        });
    }

    public function openDispatchForArtisan(RecurringPlan $plan, User $artisan): ?RecurringPlanDispatch
    {
        return RecurringPlanDispatch::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('artisan_id', $artisan->id)
            ->where('status', RecurringPlanDispatchStatus::Sent)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();
    }

    public function artisanHasOpenDispatch(RecurringPlan $plan, int $artisanUserId): bool
    {
        return RecurringPlanDispatch::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('artisan_id', $artisanUserId)
            ->where('status', RecurringPlanDispatchStatus::Sent)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    /**
     * Customer-facing dispatch state while a plan is pending artisan acceptance.
     *
     * @return array{
     *     artisan_declined: bool,
     *     finding_replacement: bool,
     *     can_redispatch: bool,
     *     declined_artisan_name: string|null
     * }
     */
    public function customerPendingDispatchState(RecurringPlan $plan): array
    {
        $base = [
            'artisan_declined' => false,
            'finding_replacement' => false,
            'can_redispatch' => false,
            'declined_artisan_name' => null,
        ];

        if ($plan->status !== \App\Enums\RecurringPlanStatus::PendingArtisan) {
            return $base;
        }

        $hasOpen = RecurringPlanDispatch::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('status', RecurringPlanDispatchStatus::Sent)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        $latestRejected = RecurringPlanDispatch::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('status', RecurringPlanDispatchStatus::Rejected)
            ->with('artisan:id,name')
            ->orderByDesc('responded_at')
            ->first();

        if (! $latestRejected) {
            return $base;
        }

        $base['artisan_declined'] = true;
        $base['finding_replacement'] = $hasOpen;
        $base['can_redispatch'] = ! $hasOpen;
        $base['declined_artisan_name'] = $latestRejected->artisan?->name;

        return $base;
    }

    private function cancelOpenDispatches(RecurringPlan $plan): void
    {
        RecurringPlanDispatch::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('status', RecurringPlanDispatchStatus::Sent)
            ->update(['status' => RecurringPlanDispatchStatus::Cancelled]);
    }

    /**
     * @param  Collection<int, ArtisanProfile>  $profiles
     * @return list<int>
     */
    private function sendToArtisans(RecurringPlan $plan, Collection $profiles): array
    {
        $ttl = (int) config('jobs.dispatch_ttl_minutes', 60);
        $expiresAt = Carbon::now()->addMinutes($ttl);
        $notified = [];

        foreach ($profiles as $profile) {
            $uid = (int) $profile->user_id;
            RecurringPlanDispatch::query()->create([
                'recurring_plan_id' => $plan->id,
                'artisan_id' => $uid,
                'status' => RecurringPlanDispatchStatus::Sent,
                'sent_at' => now(),
                'expires_at' => $expiresAt,
            ]);
            $notified[] = $uid;
        }

        $planId = $plan->id;
        $ids = $notified;
        DB::afterCommit(function () use ($planId, $ids): void {
            $fresh = RecurringPlan::query()->find($planId);
            if ($fresh) {
                $this->notifier->notifyArtisansPlanOffered($fresh, $ids);
            }
        });

        return $notified;
    }

    private function isEligible(ArtisanProfile $profile, RecurringPlan $plan, User $customer): bool
    {
        if ((int) $profile->user_id === (int) $customer->id) {
            return false;
        }

        $stub = $this->jobStubFromPlan($plan, $customer);

        return $this->poolBuilder->eligibleProfiles($stub)->contains(
            fn (ArtisanProfile $p) => (int) $p->user_id === (int) $profile->user_id
        );
    }

    private function jobStubFromPlan(RecurringPlan $plan, User $customer): Job
    {
        $date = $plan->next_occurrence_date?->format('Y-m-d') ?? now()->addDay()->toDateString();
        $time = is_string($plan->preferred_time)
            ? substr($plan->preferred_time, 0, 8)
            : '09:00:00';

        $job = new Job([
            'customer_id' => $customer->id,
            'service_id' => $plan->service_id,
            'service_category_id' => $plan->service_category_id,
            'country_id' => $plan->country_id,
            'state_id' => $plan->state_id,
            'lga_id' => $plan->lga_id,
            'scheduled_date' => $date,
            'scheduled_time' => $time,
            'scheduled_at' => Carbon::parse($date.' '.$time),
        ]);

        return $job;
    }
}
