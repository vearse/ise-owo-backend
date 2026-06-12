<?php

namespace App\Http\Resources;

use App\Models\RecurringOccurrence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecurringOccurrence */
class RecurringOccurrenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $plan = $this->relationLoaded('plan') ? $this->plan : null;

        return [
            'id' => $this->id,
            'scheduled_for' => $this->scheduled_for?->format('Y-m-d'),
            'scheduled_for_label' => $this->scheduled_for?->format('D M j'),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'notification_sent_at' => $this->notification_sent_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'auto_confirmed' => (bool) $this->auto_confirmed,
            'job_uuid' => $this->whenLoaded('job', fn () => $this->job?->uuid),
            'job_status' => $this->whenLoaded('job', fn () => $this->job?->status?->value),
            'agreed_price' => $plan?->agreed_price,
            'assigned_artisan_name' => $plan?->relationLoaded('preferredArtisan')
                ? $plan->preferredArtisan?->name
                : null,
        ];
    }
}
