<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\RecurringPlanDispatchStatus;
use App\Enums\RecurringPlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecurringPlanResource;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\RecurringPlanDispatch;
use App\Services\Recurring\RecurringPlanDispatchService;
use App\Services\Recurring\RecurringPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanRecurringPlanController extends Controller
{
    public function __construct(
        private RecurringPlanService $plans,
        private RecurringPlanDispatchService $dispatch,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $artisanId = (int) $request->user()->id;

        $pendingIds = RecurringPlanDispatch::query()
            ->where('artisan_id', $artisanId)
            ->where('status', RecurringPlanDispatchStatus::Sent)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->pluck('recurring_plan_id');

        $pending = RecurringPlan::query()
            ->whereIn('id', $pendingIds)
            ->where('status', RecurringPlanStatus::PendingArtisan)
            ->with(['service', 'customer', 'preferredArtisan', 'occurrences'])
            ->orderByDesc('created_at')
            ->get();

        $active = RecurringPlan::query()
            ->where('preferred_artisan_id', $artisanId)
            ->where('status', RecurringPlanStatus::Active)
            ->with(['service', 'customer', 'preferredArtisan', 'occurrences'])
            ->orderByDesc('created_at')
            ->get();

        return response()->success([
            'pending_offers' => RecurringPlanResource::collection($pending)->resolve($request),
            'active_plans' => RecurringPlanResource::collection($active)->resolve($request),
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid, withOccurrences: true);
        $payload = (new RecurringPlanResource($plan))->resolve($request);
        $payload['has_open_dispatch'] = $this->dispatch->artisanHasOpenDispatch($plan, (int) $request->user()->id);
        $payload['unavailability_count_this_month'] = $this->plans->unavailabilityCountThisMonth(
            $plan,
            (int) $request->user()->id,
        );
        $payload['can_stop_recurring'] = $payload['unavailability_count_this_month'] >= 2
            && $plan->status === RecurringPlanStatus::Active;

        return response()->success(['plan' => $payload]);
    }

    public function accept(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        if (! $this->dispatch->artisanHasOpenDispatch($plan, (int) $request->user()->id)) {
            abort(422, 'No open recurring offer.');
        }

        $this->dispatch->acceptDispatch($plan, $request->user());
        $plan = $this->plans->activateAfterArtisanAccept($plan->fresh());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer', 'occurrences'])))->resolve($request),
        ]);
    }

    public function decline(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        $plan = $this->dispatch->declineDispatch($plan, $request->user());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer'])))->resolve($request),
        ]);
    }

    public function markOccurrenceUnavailable(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->markOccurrenceUnavailable($occurrence, $request->user());

        return response()->success([
            'occurrence' => $occurrence,
        ]);
    }

    public function stop(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        $plan = $this->plans->stopByArtisan($plan, $request->user());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer'])))->resolve($request),
        ]);
    }

    private function findArtisanPlan(Request $request, string $uuid, bool $withOccurrences = false): RecurringPlan
    {
        $artisanId = (int) $request->user()->id;

        $q = RecurringPlan::query()->where('uuid', $uuid)->where(function ($query) use ($artisanId): void {
            $query->where('preferred_artisan_id', $artisanId)
                ->orWhereHas('dispatches', function ($dq) use ($artisanId): void {
                    $dq->where('artisan_id', $artisanId)
                        ->where('status', RecurringPlanDispatchStatus::Sent);
                });
        });

        $q->with(['service', 'customer', 'preferredArtisan']);
        if ($withOccurrences) {
            $q->with(['occurrences.job']);
        }

        return $q->firstOrFail();
    }
}
