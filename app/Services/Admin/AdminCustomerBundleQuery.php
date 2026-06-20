<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\CustomerBundleStatus;
use App\Models\CustomerBundle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class AdminCustomerBundleQuery
{
    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(Request $request, bool $managedByPlatform): LengthAwarePaginator
    {
        $perPage = max(5, min(100, (int) $request->input('per_page', 20)));

        $base = CustomerBundle::query()
            ->where('managed_by_platform', $managedByPlatform)
            ->with([
                'customer:id,name,phone',
                'serviceCollection:id,name,slug',
                'collectionTier:id,name',
            ])
            ->withCount(['items', 'jobs']);

        $this->applyFilters($base, $request);

        /** @var LengthAwarePaginator<CustomerBundle> $paginator */
        $paginator = $base->orderByDesc('id')->paginate($perPage)->withQueryString();

        /** @phpstan-ignore-next-line */
        return $paginator->through(fn (CustomerBundle $bundle): array => $this->toRowDto($bundle));
    }

    /**
     * @return array<string, mixed>
     */
    public function showPayload(CustomerBundle $bundle): array
    {
        $bundle->load([
            'customer:id,name,phone,avatar',
            'serviceCollection:id,name,slug,group',
            'collectionTier:id,name,price',
            'userLocation:id,label,street_address',
            'items.service:id,name',
            'items.job:id,uuid,title,status',
            'jobs:id,uuid,title,status,customer_bundle_id',
        ]);

        $status = $bundle->status instanceof CustomerBundleStatus ? $bundle->status : CustomerBundleStatus::JobsCreated;

        return [
            'id' => $bundle->id,
            'uuid' => $bundle->uuid,
            'name' => $bundle->name,
            'description' => $bundle->description,
            'status' => $status->value,
            'status_label' => ucfirst(str_replace('_', ' ', $status->value)),
            'managed_by_platform' => (bool) $bundle->managed_by_platform,
            'enable_customer_tracking' => (bool) $bundle->enable_customer_tracking,
            'internal_notes' => $bundle->internal_notes,
            'event_scheduled_date' => optional($bundle->event_scheduled_date)->format('Y-m-d'),
            'event_scheduled_time' => $bundle->event_scheduled_time,
            'customer_marked_complete_at' => optional($bundle->customer_marked_complete_at)->toIso8601String(),
            'created_at' => optional($bundle->created_at)->toIso8601String(),
            'customer' => $bundle->customer
                ? ['id' => $bundle->customer->id, 'name' => $bundle->customer->name, 'phone' => $bundle->customer->phone]
                : null,
            'template' => $bundle->serviceCollection
                ? ['id' => $bundle->serviceCollection->id, 'name' => $bundle->serviceCollection->name, 'slug' => $bundle->serviceCollection->slug]
                : null,
            'tier' => $bundle->collectionTier
                ? ['id' => $bundle->collectionTier->id, 'name' => $bundle->collectionTier->name, 'price' => (string) $bundle->collectionTier->price]
                : null,
            'location' => [
                'label' => $bundle->userLocation?->label,
                'street_address' => $bundle->userLocation?->street_address,
            ],
            'items' => $bundle->items->map(fn ($item): array => [
                'id' => $item->id,
                'step_order' => (int) $item->step_order,
                'is_enabled' => (bool) $item->is_enabled,
                'scheduled_date' => optional($item->scheduled_date)->format('Y-m-d'),
                'scheduled_time' => $item->scheduled_time,
                'service' => ['id' => $item->service?->id, 'name' => $item->service?->name],
                'job' => $item->job
                    ? ['id' => $item->job->id, 'uuid' => $item->job->uuid, 'title' => $item->job->title, 'status' => $item->job->status?->value ?? (string) $item->job->status]
                    : null,
            ])->values()->all(),
            'jobs' => $bundle->jobs->map(fn ($job): array => [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'title' => $job->title,
                'status' => $job->status?->value ?? (string) $job->status,
            ])->values()->all(),
        ];
    }

    private function applyFilters(Builder $q, Request $request): void
    {
        $status = $request->string('status')->toString();
        if ($status !== '' && $status !== 'all') {
            $try = CustomerBundleStatus::tryFrom($status);
            if ($try instanceof CustomerBundleStatus) {
                $q->where('status', $try);
            }
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            if ($term !== '') {
                $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
                $q->where(function (Builder $w) use ($escaped): void {
                    $w->where('uuid', 'like', $escaped)
                        ->orWhereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                        ->orWhereHas('customer', function (Builder $cq) use ($escaped): void {
                            $cq->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$escaped])
                                ->orWhere('users.phone', 'like', $escaped);
                        })
                        ->orWhereHas('serviceCollection', function (Builder $sq) use ($escaped): void {
                            $sq->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped]);
                        });
                });
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toRowDto(CustomerBundle $bundle): array
    {
        $status = $bundle->status instanceof CustomerBundleStatus ? $bundle->status : CustomerBundleStatus::JobsCreated;

        return [
            'id' => $bundle->id,
            'uuid' => $bundle->uuid,
            'name' => $bundle->name,
            'status' => $status->value,
            'status_label' => ucfirst(str_replace('_', ' ', $status->value)),
            'managed_by_platform' => (bool) $bundle->managed_by_platform,
            'event_scheduled_date' => optional($bundle->event_scheduled_date)->format('Y-m-d'),
            'event_scheduled_time' => $bundle->event_scheduled_time,
            'customer' => ['id' => $bundle->customer_id, 'name' => $bundle->customer?->name],
            'template' => ['name' => $bundle->serviceCollection?->name],
            'tier' => ['name' => $bundle->collectionTier?->name],
            'items_count' => (int) ($bundle->items_count ?? 0),
            'jobs_count' => (int) ($bundle->jobs_count ?? 0),
            'created_at' => optional($bundle->created_at)->toIso8601String(),
        ];
    }
}
