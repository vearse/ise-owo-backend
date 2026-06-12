<?php

namespace App\Http\Resources;

use App\Models\CollectionTier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CollectionTier */
class CollectionTierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (string) $this->price,
            'estimated_hours' => (string) $this->estimated_hours,
            'requires_materials' => (bool) $this->requires_materials,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
