<?php

namespace App\Http\Resources;

use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceCategory */
class CatalogCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'group' => $this->group,
            'description' => $this->description,
            'icon' => $this->icon,
            'color' => $this->color,
            'sort_order' => $this->sort_order,
            'services' => $this->resolveCatalogServices($request),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveCatalogServices(Request $request): array
    {
        if ($this->relationLoaded('services')) {
            if ($this->services->isEmpty()) {
                return [];
            }

            return ServiceResource::collection($this->services)->resolve($request);
        }

        return [
            [
                'id' => $this->id,
                'name' => $this->name,
                'slug' => $this->slug,
                'description' => $this->description,
                'icon' => $this->icon,
                'price' => 2300,
                'sort_order' => $this->sort_order,
                'avg_hours' => null,
                'available_artisans_count' => 0,
                'packages' => [],
            ],
        ];
    }
}
