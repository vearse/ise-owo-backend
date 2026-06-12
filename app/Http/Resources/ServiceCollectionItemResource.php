<?php

namespace App\Http\Resources;

use App\Models\ServiceCollectionItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceCollectionItem */
class ServiceCollectionItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'step_order' => (int) $this->step_order,
            'notes' => $this->notes,
            'is_optional' => (bool) $this->is_optional,
            'service' => $this->whenLoaded('service', function () use ($request) {
                return (new ServiceResource($this->service))->resolve($request);
            }),
        ];
    }
}
