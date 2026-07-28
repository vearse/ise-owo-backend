<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class AuditLogQueryService
{
    /**
     * @return Builder<AuditLog>
     */
    public function forActor(Model $actor): Builder
    {
        return AuditLog::query()
            ->where('actor_type', $actor::class)
            ->where('actor_id', $actor->getKey());
    }

    /**
     * @return Builder<AuditLog>
     */
    public function forAuditable(Model $model): Builder
    {
        return AuditLog::query()
            ->where('auditable_type', $model::class)
            ->where('auditable_id', $model->getKey());
    }

    /**
     * @return Builder<AuditLog>
     */
    public function forUserTimeline(User $user): Builder
    {
        return AuditLog::query()
            ->where(function (Builder $query) use ($user): void {
                $query->where(function (Builder $q) use ($user): void {
                    $q->where('actor_type', User::class)
                        ->where('actor_id', $user->id);
                })->orWhere(function (Builder $q) use ($user): void {
                    $q->where('auditable_type', User::class)
                        ->where('auditable_id', $user->id);
                });
            });
    }

    /**
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function paginatedForAdmin(Request $request): LengthAwarePaginator
    {
        $perPage = min(100, max(10, (int) $request->input('per_page', 50)));

        $query = AuditLog::query()
            ->with(['actor', 'auditable'])
            ->latest('created_at');

        if ($action = $request->string('action')->trim()->toString()) {
            $query->where('action', 'like', $action.'%');
        }

        if ($actorType = $request->string('actor_type')->trim()->toString()) {
            if ($actorType === 'system') {
                $query->whereNull('actor_type');
            } else {
                $query->where('actor_type', $actorType);
            }
        }

        if ($from = $request->string('from')->trim()->toString()) {
            $query->where('created_at', '>=', $from);
        }

        if ($to = $request->string('to')->trim()->toString()) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('action', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function formatForAdminUi(iterable $logs): array
    {
        $rows = [];

        foreach ($logs as $log) {
            if (! $log instanceof AuditLog) {
                continue;
            }

            $rows[] = $this->formatRow($log);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function formatRow(AuditLog $log): array
    {
        [$oldValues, $newValues, $contextMetadata] = $this->normalizeChangePayload($log);

        return [
            'id' => $log->id,
            'action' => $log->action,
            'actor_label' => $this->resolveActorLabel($log),
            'actor_user_id' => $log->actor instanceof User ? $log->actor_id : null,
            'actor_admin_id' => $log->actor instanceof Admin ? $log->actor_id : null,
            'auditable_label' => $this->resolveAuditableLabel($log),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $contextMetadata,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    private function normalizeChangePayload(AuditLog $log): array
    {
        $old = is_array($log->old_values) ? $log->old_values : [];
        $new = is_array($log->new_values) ? $log->new_values : [];
        $meta = is_array($log->metadata) ? $log->metadata : [];

        if ($old === [] && isset($meta['old']) && is_array($meta['old'])) {
            $old = $meta['old'];
        }

        if ($new === [] && isset($meta['new']) && is_array($meta['new'])) {
            $new = $meta['new'];
        }

        $context = $this->contextMetadata($meta);

        if ($old === [] && $new === [] && $context !== []) {
            $new = $context;
            $context = [];
        }

        return [$old, $new, $context];
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function contextMetadata(array $metadata): array
    {
        $clientKeys = ['platform', 'device_name', 'app_version'];
        $context = [];

        foreach ($metadata as $key => $value) {
            if (in_array($key, $clientKeys, true)) {
                continue;
            }

            if ($key === 'old' || $key === 'new') {
                continue;
            }

            $context[$key] = $value;
        }

        return $context;
    }

    private function resolveActorLabel(AuditLog $log): ?string
    {
        if ($log->actor === null) {
            return 'system';
        }

        if ($log->actor instanceof Admin) {
            return '[Admin] '.($log->actor->name ?? 'unknown');
        }

        if ($log->actor instanceof User) {
            return $log->actor->name ?? 'User #'.$log->actor_id;
        }

        if (isset($log->actor->name)) {
            return (string) $log->actor->name;
        }

        return class_basename($log->actor_type).' #'.$log->actor_id;
    }

    private function resolveAuditableLabel(AuditLog $log): ?string
    {
        if ($log->auditable === null) {
            return null;
        }

        if ($log->auditable instanceof User) {
            return 'User: '.($log->auditable->name ?? '#'.$log->auditable_id);
        }

        if ($log->auditable instanceof Admin) {
            return 'Admin: '.($log->auditable->name ?? '#'.$log->auditable_id);
        }

        if (isset($log->auditable->title)) {
            return class_basename($log->auditable_type).': '.(string) $log->auditable->title;
        }

        if (isset($log->auditable->name)) {
            return class_basename($log->auditable_type).': '.(string) $log->auditable->name;
        }

        return class_basename($log->auditable_type).' #'.$log->auditable_id;
    }
}
