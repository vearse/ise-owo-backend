<?php

namespace App\Http\Resources;

use App\Enums\CollectionGroup;
use App\Models\ServiceCollection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceCollection */
class ServiceCollectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $group = CollectionGroup::tryFromGroup($this->group);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'group' => $this->group,
            'group_label' => $group?->label() ?? ucfirst(str_replace('_', ' ', (string) $this->group)),
            'sort_order' => (int) $this->sort_order,
            'services_count' => (int) ($this->items_count ?? $this->items()->count()),
            'tiers_count' => (int) ($this->tiers_count ?? ($this->relationLoaded('tiers') ? $this->tiers->count() : $this->tiers()->count())),
            'estimated_duration_label' => $this->estimatedDurationLabel(),
            'items' => $this->when($this->relationLoaded('items'), function () use ($request) {
                return ServiceCollectionItemResource::collection($this->items)->resolve($request);
            }),
            'tiers' => $this->when($this->relationLoaded('tiers'), function () use ($request) {
                return CollectionTierResource::collection($this->tiers)->resolve($request);
            }),
        ];
    }

    private function estimatedDurationLabel(): ?string
    {
        if ($this->relationLoaded('tiers') && $this->tiers->isNotEmpty()) {
            $hours = (float) $this->tiers->min('estimated_hours');
            if ($hours > 0) {
                $days = max(1, (int) ceil($hours / 8));

                return $days === 1 ? '1 day' : "{$days} days";
            }
        }

        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            $totalHours = $this->items->sum(function ($item) {
                return (float) ($item->service?->avg_hours ?? 0);
            });
            if ($totalHours > 0) {
                $days = max(1, (int) ceil($totalHours / 8));

                return $days === 1 ? '1 day' : "{$days} days";
            }
        }

        return null;
    }
}
