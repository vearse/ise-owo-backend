<?php

namespace App\Services\Plan;

use App\Enums\PlanStatus;
use App\Models\ArtisanTool;
use App\Models\Job;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Validation\ValidationException;

class PlanService
{
    /**
     * @param  array{remind_at: string, remindable_type: string, remindable_id?: int|null, title?: ?string, body?: ?string, meta?: ?array}  $data
     */
    public function create(User $user, array $data): Plan
    {
        $remindAt = Carbon::parse($data['remind_at']);
        if ($remindAt->isPast()) {
            throw ValidationException::withMessages(['remind_at' => ['Reminder time must be in the future.']]);
        }

        if (($data['remindable_type'] ?? '') === 'manual') {
            return Plan::query()->create([
                'user_id' => $user->id,
                'remind_at' => $remindAt,
                'remindable_type' => null,
                'remindable_id' => null,
                'title' => $data['title'] ?? null,
                'body' => $data['body'] ?? null,
                'meta' => $data['meta'] ?? null,
                'status' => PlanStatus::Pending,
            ]);
        }

        $remindable = $this->resolveRemindable($data['remindable_type'], (int) $data['remindable_id']);
        $this->assertUserOwnsRemindable($user, $remindable);

        return Plan::query()->create([
            'user_id' => $user->id,
            'remind_at' => $remindAt,
            'remindable_type' => $remindable->getMorphClass(),
            'remindable_id' => $remindable->getKey(),
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'meta' => $data['meta'] ?? null,
            'status' => PlanStatus::Pending,
        ]);
    }

    /**
     * @return Collection<int, Plan>
     */
    public function listForUser(User $user, ?PlanStatus $status = null): Collection
    {
        $q = Plan::query()->where('user_id', $user->id)
            ->with([
                'remindable' => function (MorphTo $morphTo): void {
                    $morphTo->morphWith([
                        Job::class => ['userLocation', 'service', 'serviceCategory'],
                        ArtisanTool::class => ['tool'],
                    ]);
                },
            ])
            ->orderByDesc('remind_at');
        if ($status !== null) {
            $q->where('status', $status);
        }

        return $q->get();
    }

    /**
     * @param  array{remind_at?: string, title?: ?string, body?: ?string, meta?: ?array}  $data
     */
    public function update(Plan $plan, array $data): Plan
    {
        if ($plan->status !== PlanStatus::Pending) {
            throw ValidationException::withMessages(['plan' => ['Only pending plans can be updated.']]);
        }
        if (array_key_exists('remind_at', $data)) {
            $remindAt = Carbon::parse($data['remind_at']);
            if ($remindAt->isPast()) {
                throw ValidationException::withMessages(['remind_at' => ['Reminder time must be in the future.']]);
            }
            $plan->remind_at = $remindAt;
        }
        foreach (['title', 'body', 'meta'] as $key) {
            if (array_key_exists($key, $data)) {
                $plan->{$key} = $data[$key];
            }
        }
        $plan->save();

        return $plan->fresh()->load('remindable');
    }

    public function cancel(Plan $plan): void
    {
        if ($plan->status !== PlanStatus::Pending) {
            throw ValidationException::withMessages(['plan' => ['Only pending plans can be cancelled.']]);
        }
        $plan->forceFill([
            'status' => PlanStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();
    }

    /** User-marked complete (dismiss from upcoming) — distinct from push delivery (`SendPlanReminderJob`). */
    public function markCompletedByUser(Plan $plan): Plan
    {
        if ($plan->status !== PlanStatus::Pending) {
            throw ValidationException::withMessages(['plan' => ['Only pending plans can be completed.']]);
        }
        $plan->forceFill([
            'status' => PlanStatus::Sent,
            'sent_at' => now(),
            'cancelled_at' => null,
        ])->save();

        return $plan->fresh()->load('remindable');
    }

    private function resolveRemindable(string $type, int $id): Model
    {
        $class = match ($type) {
            'job', Job::class => Job::class,
            'artisan_tool', ArtisanTool::class => ArtisanTool::class,
            default => throw ValidationException::withMessages(['remindable_type' => ['Unsupported remindable type.']]),
        };

        /** @var Model $model */
        $model = $class::query()->find($id);
        if (! $model) {
            throw ValidationException::withMessages(['remindable_id' => ['Not found.']]);
        }

        return $model;
    }

    private function assertUserOwnsRemindable(User $user, Model $remindable): void
    {
        if ($remindable instanceof Job) {
            if ($remindable->customer_id !== $user->id && $remindable->artisan_id !== $user->id) {
                throw ValidationException::withMessages(['remindable_id' => ['You cannot set a reminder on this job.']]);
            }

            return;
        }
        if ($remindable instanceof ArtisanTool) {
            $profile = $user->artisanProfile;
            if (! $profile || $remindable->artisan_profile_id !== $profile->id) {
                throw ValidationException::withMessages(['remindable_id' => ['You cannot set a reminder on this tool.']]);
            }

            return;
        }

        throw ValidationException::withMessages(['remindable_type' => ['Unsupported remindable.']]);
    }
}
