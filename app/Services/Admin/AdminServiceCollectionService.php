<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\CollectionGroup;
use App\Models\Service;
use App\Models\ServiceCollection;
use App\Models\ServiceCollectionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminServiceCollectionService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listSummaries(): array
    {
        return ServiceCollection::query()
            ->withCount(['items', 'tiers'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (ServiceCollection $c): array => $this->toSummaryDto($c))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(ServiceCollection $collection): array
    {
        $collection->load([
            'items.service:id,name,slug,service_category_id',
            'items.service.category:id,name',
            'tiers',
        ]);

        return [
            'collection' => $this->toDetailDto($collection),
            'groups' => collect(CollectionGroup::cases())
                ->map(fn (CollectionGroup $g) => ['value' => $g->value, 'label' => $g->label()])
                ->values()
                ->all(),
            'available_services' => Service::query()
                ->where('is_active', true)
                ->with('category:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'service_category_id'])
                ->map(fn (Service $s): array => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'slug' => $s->slug,
                    'category_name' => $s->category?->name,
                ])
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMetadata(ServiceCollection $collection, array $data): ServiceCollection
    {
        $collection->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'group' => $data['group'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? $collection->sort_order),
            'is_active' => (bool) ($data['is_active'] ?? $collection->is_active),
        ]);

        return $collection->fresh();
    }

    /**
     * @param  list<array{service_id: int, step_order: int, notes?: string|null, is_optional?: bool}>  $items
     */
    public function syncItems(ServiceCollection $collection, array $items): ServiceCollection
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'A bundle must include at least one service.',
            ]);
        }

        $serviceIds = collect($items)->pluck('service_id')->map(fn ($id) => (int) $id);
        if ($serviceIds->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Each service can only appear once in a bundle.',
            ]);
        }

        $validCount = Service::query()->whereIn('id', $serviceIds->all())->count();
        if ($validCount !== $serviceIds->count()) {
            throw ValidationException::withMessages([
                'items' => 'One or more selected services are invalid.',
            ]);
        }

        DB::transaction(function () use ($collection, $items): void {
            $collection->items()->delete();

            foreach ($items as $row) {
                ServiceCollectionItem::query()->create([
                    'service_collection_id' => $collection->id,
                    'service_id' => (int) $row['service_id'],
                    'step_order' => (int) $row['step_order'],
                    'notes' => $row['notes'] ?? null,
                    'is_optional' => (bool) ($row['is_optional'] ?? false),
                ]);
            }
        });

        return $collection->fresh(['items.service']);
    }

    public function setActive(ServiceCollection $collection, bool $active): ServiceCollection
    {
        $collection->update(['is_active' => $active]);

        return $collection->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function toSummaryDto(ServiceCollection $collection): array
    {
        $group = CollectionGroup::tryFromGroup($collection->group);

        return [
            'id' => $collection->id,
            'slug' => $collection->slug,
            'name' => $collection->name,
            'description' => $collection->description,
            'icon' => $collection->icon,
            'group' => $collection->group,
            'group_label' => $group?->label() ?? ($collection->group ?? 'General'),
            'is_active' => (bool) $collection->is_active,
            'sort_order' => (int) $collection->sort_order,
            'services_count' => (int) ($collection->items_count ?? 0),
            'tiers_count' => (int) ($collection->tiers_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toDetailDto(ServiceCollection $collection): array
    {
        $summary = $this->toSummaryDto($collection);

        return [
            ...$summary,
            'items' => $collection->items->map(fn (ServiceCollectionItem $item): array => [
                'id' => $item->id,
                'step_order' => (int) $item->step_order,
                'notes' => $item->notes,
                'is_optional' => (bool) $item->is_optional,
                'service' => [
                    'id' => $item->service?->id,
                    'name' => $item->service?->name,
                    'slug' => $item->service?->slug,
                    'category_name' => $item->service?->category?->name,
                ],
            ])->values()->all(),
            'tiers' => $collection->tiers->map(fn ($tier): array => [
                'id' => $tier->id,
                'name' => $tier->name,
                'description' => $tier->description,
                'price' => (string) $tier->price,
                'estimated_hours' => (string) $tier->estimated_hours,
                'requires_materials' => (bool) $tier->requires_materials,
                'sort_order' => (int) $tier->sort_order,
            ])->values()->all(),
        ];
    }
}
