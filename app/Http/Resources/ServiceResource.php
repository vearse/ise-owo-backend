<?php

namespace App\Http\Resources;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $packages = collect();
        if ($this->relationLoaded('packages')) {
            $packages = $this->packages
                ->filter(fn ($p) => $p->is_active)
                ->sortBy(fn ($p) => [$p->sort_order, $p->id])
                ->values();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'icon' => $this->icon,
            'price' => $this->price !== null ? (string) $this->price : null,
            'sort_order' => $this->sort_order,
            'avg_hours' => $this->avg_hours !== null ? (string) $this->avg_hours : null,
            'available_artisans_count' => (int) ($this->available_artisans_count ?? 0),
            'packages' => ServicePackageResource::collection($packages)->resolve($request),
            'tools' => $this->whenLoaded('tools', function () {
                return $this->tools
                    ->sortBy(fn ($t) => [(int) ($t->pivot->priority ?? 0), $t->id])
                    ->values()
                    ->map(fn ($t) => [
                        'id' => $t->id,
                        'name' => $t->name,
                        'slug' => $t->slug,
                        'icon' => $t->icon,
                        'category' => $t->category,
                        'is_required' => (bool) $t->pivot->is_required,
                        'is_recommended' => (bool) $t->pivot->is_recommended,
                        'priority' => (int) ($t->pivot->priority ?? 0),
                    ])
                    ->all();
            }),
        ];
    }
}
