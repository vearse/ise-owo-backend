<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ServicePackage */
class ServicePackageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_id' => $this->service_id,
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'price' => $this->price,
            'estimated_hours' => $this->estimated_hours,
            'requires_materials' => (bool) $this->requires_materials,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
