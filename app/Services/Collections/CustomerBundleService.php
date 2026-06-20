<?php

namespace App\Services\Collections;

use App\Enums\CustomerBundleStatus;
use App\Models\CollectionTier;
use App\Models\CustomerBundle;
use App\Models\CustomerBundleItem;
use App\Models\Service;
use App\Models\ServiceCollection;
use App\Models\ServiceCollectionItem;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\Jobs\JobBookingService;
use App\Services\Jobs\SuggestedPriceCalculator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerBundleService
{
    public function __construct(
        private JobBookingService $jobBookings,
        private SuggestedPriceCalculator $pricing,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFromWizard(User $customer, array $data): CustomerBundle
    {
        $collection = ServiceCollection::query()
            ->where('slug', $data['service_collection_slug'])
            ->where('is_active', true)
            ->firstOrFail();

        $collection->load(['tiers', 'items.service']);

        $tier = $this->resolveTier($collection, $data['collection_tier_id'] ?? null);
        $location = $this->resolveLocation($customer, (int) $data['user_location_id']);

        $itemsPayload = collect($data['items'] ?? []);
        if ($itemsPayload->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one service item is required.']);
        }

        $enabledItems = $itemsPayload->filter(fn ($row) => (bool) ($row['is_enabled'] ?? false))->values();
        if ($enabledItems->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one enabled service is required.']);
        }

        foreach ($enabledItems as $index => $row) {
            if (empty($row['scheduled_date']) || empty($row['scheduled_time'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.schedule" => 'Scheduled date and time are required for each enabled service.',
                ]);
            }
        }

        $pricePerItem = $this->splitTierPrice($tier, $enabledItems->count());

        return DB::transaction(function () use (
            $customer,
            $collection,
            $tier,
            $location,
            $data,
            $itemsPayload,
            $enabledItems,
            $pricePerItem,
        ): CustomerBundle {
            $bundle = CustomerBundle::query()->create([
                'customer_id' => $customer->id,
                'service_collection_id' => $collection->id,
                'collection_tier_id' => $tier?->id,
                'user_location_id' => $location->id,
                'name' => $collection->name,
                'description' => $collection->description,
                'status' => CustomerBundleStatus::JobsCreated,
                'event_scheduled_date' => $data['event_scheduled_date'] ?? null,
                'event_scheduled_time' => $data['event_scheduled_time'] ?? null,
                'managed_by_platform' => (bool) ($data['managed_by_platform'] ?? true),
                'enable_customer_tracking' => (bool) ($data['enable_customer_tracking'] ?? false),
                'internal_notes' => $data['internal_notes'] ?? null,
            ]);

            $templateItemsById = $collection->items->keyBy('id');

            foreach ($itemsPayload->sortBy('step_order')->values() as $row) {
                $serviceId = (int) $row['service_id'];
                $service = Service::query()->where('id', $serviceId)->where('is_active', true)->first();
                if (! $service) {
                    throw ValidationException::withMessages([
                        'items' => "Service #{$serviceId} is not available.",
                    ]);
                }

                $sourceId = isset($row['source_collection_item_id']) ? (int) $row['source_collection_item_id'] : null;
                if ($sourceId && ! $templateItemsById->has($sourceId)) {
                    throw ValidationException::withMessages([
                        'items' => "Invalid template item reference #{$sourceId}.",
                    ]);
                }

                $notes = $sourceId ? ($templateItemsById->get($sourceId)?->notes) : null;

                $bundleItem = CustomerBundleItem::query()->create([
                    'customer_bundle_id' => $bundle->id,
                    'service_id' => $serviceId,
                    'source_collection_item_id' => $sourceId,
                    'is_enabled' => (bool) ($row['is_enabled'] ?? false),
                    'step_order' => (int) ($row['step_order'] ?? 1),
                    'scheduled_date' => $row['scheduled_date'] ?? null,
                    'scheduled_time' => $row['scheduled_time'] ?? null,
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'budget_min' => $row['budget_min'] ?? null,
                    'budget_max' => $row['budget_max'] ?? null,
                ]);

                if (! ($row['is_enabled'] ?? false)) {
                    continue;
                }

                $eventDateLabel = ! empty($data['event_scheduled_date'])
                    ? 'Event date: '.$data['event_scheduled_date']
                    : null;
                $descriptionParts = array_filter([
                    $notes,
                    $eventDateLabel,
                    ! empty($data['internal_notes']) ? 'Bundle notes: '.$data['internal_notes'] : null,
                ]);
                $description = implode("\n\n", $descriptionParts);
                if (strlen($description) < 20) {
                    $description = str_pad($description !== '' ? $description : "Service: {$service->name}", 20, '.');
                }

                $durationHours = $service->avg_hours !== null ? (string) $service->avg_hours : null;
                $priced = $this->pricing->forJob($service, null, $durationHours);
                $offeredPrice = $pricePerItem ?? $priced['suggested'];

                $job = $this->jobBookings->createDraft($customer, [
                    'service_id' => $service->id,
                    'service_category_id' => $service->service_category_id,
                    'description' => $description,
                    'user_location_id' => $location->id,
                    'scheduled_date' => $row['scheduled_date'],
                    'scheduled_time' => $row['scheduled_time'],
                    'duration_hours' => $priced['duration_hours'] ?? $durationHours,
                    'offered_price' => $offeredPrice,
                    'customer_bundle_id' => $bundle->id,
                    'title' => $service->name,
                ]);

                $bundleItem->update(['job_id' => $job->id]);
            }

            return $bundle->fresh(['items.job', 'jobs', 'serviceCollection', 'collectionTier']);
        });
    }

    private function resolveTier(ServiceCollection $collection, mixed $tierId): ?CollectionTier
    {
        $tiers = $collection->tiers;

        if ($tiers->isEmpty()) {
            return null;
        }

        if ($tierId === null) {
            throw ValidationException::withMessages([
                'collection_tier_id' => 'A tier selection is required for this bundle.',
            ]);
        }

        $tier = $tiers->firstWhere('id', (int) $tierId);
        if (! $tier) {
            throw ValidationException::withMessages([
                'collection_tier_id' => 'Selected tier does not belong to this bundle.',
            ]);
        }

        return $tier;
    }

    private function resolveLocation(User $customer, int $locationId): UserLocation
    {
        $location = UserLocation::query()
            ->where('id', $locationId)
            ->where('user_id', $customer->id)
            ->first();

        if (! $location) {
            throw ValidationException::withMessages([
                'user_location_id' => 'Select a valid saved address.',
            ]);
        }

        return $location;
    }

    private function splitTierPrice(?CollectionTier $tier, int $enabledCount): ?string
    {
        if ($tier === null || $enabledCount < 1) {
            return null;
        }

        $each = ((float) $tier->price) / $enabledCount;

        return number_format($each, 2, '.', '');
    }

    public function markCompleteByCustomer(CustomerBundle $bundle, User $customer): CustomerBundle
    {
        if ((int) $bundle->customer_id !== (int) $customer->id) {
            abort(403);
        }

        if ($bundle->status === CustomerBundleStatus::Completed || $bundle->customer_marked_complete_at) {
            abort(422, 'This collection is already marked complete.');
        }

        if (! $bundle->event_scheduled_date) {
            abort(422, 'This collection has no event date.');
        }

        $eventEnd = Carbon::parse($bundle->event_scheduled_date->format('Y-m-d'));
        if ($bundle->event_scheduled_time) {
            $time = is_string($bundle->event_scheduled_time)
                ? substr($bundle->event_scheduled_time, 0, 5)
                : Carbon::parse($bundle->event_scheduled_time)->format('H:i');
            $eventEnd = Carbon::parse($bundle->event_scheduled_date->format('Y-m-d').' '.$time);
        }

        if (now()->lt($eventEnd)) {
            abort(422, 'You can mark this collection complete after the event date.');
        }

        $bundle->update([
            'status' => CustomerBundleStatus::Completed,
            'customer_marked_complete_at' => now(),
        ]);

        return $bundle->fresh(['serviceCollection', 'items.service', 'items.job', 'jobs']);
    }
}
