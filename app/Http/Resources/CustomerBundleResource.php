<?php

namespace App\Http\Resources;

use App\Enums\CustomerBundleStatus;
use App\Models\CustomerBundle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerBundle */
class CustomerBundleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'service_collection_id' => $this->service_collection_id,
            'collection_tier_id' => $this->collection_tier_id,
            'user_location_id' => $this->user_location_id,
            'event_scheduled_date' => $this->event_scheduled_date?->format('Y-m-d'),
            'event_scheduled_time' => $this->event_scheduled_time,
            'managed_by_platform' => (bool) $this->managed_by_platform,
            'enable_customer_tracking' => (bool) $this->enable_customer_tracking,
            'internal_notes' => $this->internal_notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'customer_marked_complete_at' => $this->customer_marked_complete_at?->toIso8601String(),
            'can_mark_complete' => $this->when(
                $request->user() && (int) $request->user()->id === (int) $this->customer_id,
                fn () => $this->resolveCanMarkComplete(),
            ),
            'template_icon' => $this->whenLoaded('serviceCollection', fn () => $this->serviceCollection?->icon),
            'template_slug' => $this->whenLoaded('serviceCollection', fn () => $this->serviceCollection?->slug),
            'services_count' => $this->when(
                $this->relationLoaded('items'),
                fn () => $this->items->where('is_enabled', true)->whereNull('removed_at')->count()
            ),
            'progress_percent' => $this->when(
                $this->relationLoaded('jobs') && $this->relationLoaded('items'),
                fn () => $this->computeProgressPercent()
            ),
            'completed_services_count' => $this->when(
                $this->relationLoaded('jobs'),
                fn () => $this->jobs->where('status', \App\Enums\JobStatus::Completed)->count()
            ),
            'display_status' => $this->when(
                $this->relationLoaded('jobs'),
                fn () => $this->resolveDisplayStatus()
            ),
            'items' => $this->whenLoaded('items', function () {
                return $this->items
                    ->sortBy('step_order')
                    ->values()
                    ->map(fn ($item) => [
                        'id' => $item->id,
                        'service_id' => $item->service_id,
                        'service_name' => $item->relationLoaded('service') ? $item->service?->name : null,
                        'is_enabled' => (bool) $item->is_enabled,
                        'step_order' => (int) $item->step_order,
                        'scheduled_date' => $item->scheduled_date?->format('Y-m-d'),
                        'scheduled_time' => $item->scheduled_time,
                        'job_uuid' => $item->relationLoaded('job') ? $item->job?->uuid : null,
                        'job_status' => $item->relationLoaded('job') && $item->job?->status
                            ? ($item->job->status instanceof \BackedEnum ? $item->job->status->value : $item->job->status)
                            : null,
                        'job_publication_status' => $item->relationLoaded('job') && $item->job?->publication_status
                            ? ($item->job->publication_status instanceof \BackedEnum ? $item->job->publication_status->value : $item->job->publication_status)
                            : null,
                        'notes' => $item->relationLoaded('sourceCollectionItem')
                            ? $item->sourceCollectionItem?->notes
                            : null,
                    ])
                    ->all();
            }),
            'job_uuids' => $this->whenLoaded('jobs', function () {
                return $this->jobs->pluck('uuid')->values()->all();
            }),
        ];
    }

    private function computeProgressPercent(): int
    {
        $total = $this->items->where('is_enabled', true)->whereNull('removed_at')->count();
        if ($total === 0) {
            return 0;
        }

        $completed = $this->jobs->where('status', \App\Enums\JobStatus::Completed)->count();

        return (int) min(100, round(($completed / $total) * 100));
    }

    private function resolveDisplayStatus(): string
    {
        if ($this->status === CustomerBundleStatus::Completed || $this->customer_marked_complete_at) {
            return 'completed';
        }

        if (! $this->relationLoaded('jobs')) {
            return 'draft';
        }

        $hasPublished = $this->jobs->contains(
            fn ($job) => $job->publication_status === \App\Enums\JobPublicationStatus::Published
        );

        if ($hasPublished || $this->computeProgressPercent() > 0) {
            return 'active';
        }

        return 'draft';
    }

    private function resolveCanMarkComplete(): bool
    {
        if ($this->status === CustomerBundleStatus::Completed || $this->customer_marked_complete_at) {
            return false;
        }

        if (! $this->event_scheduled_date) {
            return false;
        }

        $eventEnd = \Carbon\Carbon::parse($this->event_scheduled_date->format('Y-m-d'));
        if ($this->event_scheduled_time) {
            $time = is_string($this->event_scheduled_time)
                ? substr($this->event_scheduled_time, 0, 5)
                : \Carbon\Carbon::parse($this->event_scheduled_time)->format('H:i');
            $eventEnd = \Carbon\Carbon::parse($this->event_scheduled_date->format('Y-m-d').' '.$time);
        }

        return now()->gte($eventEnd);
    }
}
