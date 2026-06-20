<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerBundleResource;
use App\Services\Collections\CustomerBundleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerBundleController extends Controller
{
    public function __construct(private CustomerBundleService $bundles) {}

    public function index(Request $request): JsonResponse
    {
        $bundles = $request->user()
            ->customerBundles()
            ->with([
                'serviceCollection',
                'items' => fn ($q) => $q->where('is_enabled', true)->whereNull('removed_at'),
                'jobs',
            ])
            ->orderByDesc('created_at')
            ->get();

        return response()->success([
            'bundles' => CustomerBundleResource::collection($bundles)->resolve($request),
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $bundle = $request->user()
            ->customerBundles()
            ->where('uuid', $uuid)
            ->with([
                'serviceCollection',
                'collectionTier',
                'userLocation',
                'items' => fn ($q) => $q->where('is_enabled', true)->whereNull('removed_at')->orderBy('step_order'),
                'items.service',
                'items.sourceCollectionItem',
                'items.job',
                'jobs',
            ])
            ->firstOrFail();

        return response()->success([
            'bundle' => (new CustomerBundleResource($bundle))->resolve($request),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_collection_slug' => ['required', 'string', 'max:191'],
            'collection_tier_id' => ['nullable', 'integer', 'exists:collection_tiers,id'],
            'user_location_id' => ['required', 'integer', 'exists:user_locations,id'],
            'event_scheduled_date' => ['required', 'date'],
            'event_scheduled_time' => ['required', 'date_format:H:i'],
            'managed_by_platform' => ['sometimes', 'boolean'],
            'enable_customer_tracking' => ['sometimes', 'boolean'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.source_collection_item_id' => ['nullable', 'integer', 'exists:service_collection_items,id'],
            'items.*.is_enabled' => ['required', 'boolean'],
            'items.*.step_order' => ['required', 'integer', 'min:1'],
            'items.*.scheduled_date' => ['nullable', 'date'],
            'items.*.scheduled_time' => ['nullable', 'date_format:H:i'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'items.*.budget_min' => ['nullable', 'numeric', 'min:0'],
            'items.*.budget_max' => ['nullable', 'numeric', 'min:0'],
        ]);

        $bundle = $this->bundles->createFromWizard($request->user(), $data);

        return response()->success(
            new CustomerBundleResource($bundle),
            'Collection created',
            201,
        );
    }

    public function markComplete(Request $request, string $uuid): JsonResponse
    {
        $bundle = $request->user()
            ->customerBundles()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $bundle = $this->bundles->markCompleteByCustomer($bundle, $request->user());

        return response()->success([
            'bundle' => (new CustomerBundleResource($bundle))->resolve($request),
        ], 'Collection marked complete');
    }
}
