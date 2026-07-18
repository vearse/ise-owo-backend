<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanDispatchStatus;
use App\Enums\RecurringPlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecurringOccurrenceResource;
use App\Http\Resources\RecurringPlanResource;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\RecurringPlanDispatch;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Services\Recurring\RecurringPlanDispatchService;
use App\Services\Recurring\RecurringPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanRecurringPlanController extends Controller
{
    public function __construct(
        private RecurringPlanService $plans,
        private RecurringPlanDispatchService $dispatch,
        private ArtisanCashLimitService $cashLimit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $artisanId = (int) $request->user()->id;
        $tab = $request->query('tab', 'active');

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
            ->with(['service.category', 'customer', 'preferredArtisan', 'occurrences.job', 'occurrences.plan'])
            ->orderByDesc('created_at')
            ->get();

        $activeQuery = RecurringPlan::query()
            ->where('preferred_artisan_id', $artisanId)
            ->where('status', RecurringPlanStatus::Active);

        $pastQuery = RecurringPlan::query()
            ->where('preferred_artisan_id', $artisanId)
            ->whereIn('status', [
                RecurringPlanStatus::Paused,
                RecurringPlanStatus::Cancelled,
                RecurringPlanStatus::StoppedByArtisan,
            ]);

        $activePlans = (clone $activeQuery)
            ->with(['service.category', 'customer', 'preferredArtisan', 'occurrences.job', 'occurrences.plan'])
            ->orderByDesc('created_at')
            ->get();

        $pastPlans = (clone $pastQuery)
            ->with(['service.category', 'customer', 'preferredArtisan', 'occurrences.job', 'occurrences.plan'])
            ->orderByDesc('updated_at')
            ->get();

        $activeCount = (clone $activeQuery)->count();
        $completedCount = RecurringOccurrence::query()
            ->whereHas('plan', fn ($q) => $q->where('preferred_artisan_id', $artisanId))
            ->where('status', RecurringOccurrenceStatus::Completed)
            ->count();
        $nextCount = RecurringOccurrence::query()
            ->whereHas('plan', fn ($q) => $q->where('preferred_artisan_id', $artisanId)->where('status', RecurringPlanStatus::Active))
            ->whereIn('status', [
                RecurringOccurrenceStatus::PendingConfirmation,
                RecurringOccurrenceStatus::Confirmed,
                RecurringOccurrenceStatus::AwaitingCustomerCompletion,
            ])
            ->whereDate('scheduled_for', '>=', now()->toDateString())
            ->count();
        $monthlyIncome = $activePlans->sum(fn (RecurringPlan $plan) => app(RecurringPlanService::class)->computeMonthlySummaryAmount($plan));

        $listed = $tab === 'past' ? $pastPlans : $activePlans;

        return response()->success([
            'pending_offers' => RecurringPlanResource::collection($pending)->resolve($request),
            'active_plans' => RecurringPlanResource::collection($activePlans)->resolve($request),
            'past_plans' => RecurringPlanResource::collection($pastPlans)->resolve($request),
            'plans' => RecurringPlanResource::collection($listed)->resolve($request),
            'stats' => [
                'active_jobs' => $activeCount,
                'completed_visits' => $completedCount,
                'next_visits' => $nextCount,
                'monthly_income_estimate' => round($monthlyIncome, 2),
            ],
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid, withOccurrences: true);
        $this->plans->autoBookPendingOccurrencesForPlan($plan);
        $plan = $plan->fresh(['service', 'customer', 'preferredArtisan', 'occurrences.plan', 'occurrences.job', 'originalJob.media', 'originalJob.servicePackage', 'originalJob.serviceCategory']);
        $payload = (new RecurringPlanResource($plan))->resolve($request);
        $payload['has_open_dispatch'] = $this->dispatch->artisanHasOpenDispatch($plan, (int) $request->user()->id);
        if ($plan->relationLoaded('customer') && $plan->customer && isset($payload['customer']) && is_array($payload['customer'])) {
            $payload['customer']['phone'] = $plan->customer->phone;
        }

        return response()->success(['plan' => $payload]);
    }

    public function accept(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        if (! $this->dispatch->artisanHasOpenDispatch($plan, (int) $request->user()->id)) {
            abort(422, 'No open recurring offer.');
        }

        $profile = $request->user()->artisanProfile;
        if ($profile) {
            $this->cashLimit->assertCanAccept($profile);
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
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $plan = $this->dispatch->declineDispatch($plan, $request->user(), $data['reason']);

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer'])))->resolve($request),
        ]);
    }

    public function markOccurrenceUnavailable(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->markOccurrenceUnavailable($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence->load(['job', 'plan'])))->resolve($request),
        ]);
    }

    public function markOccurrenceComplete(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->markOccurrenceCompleteByArtisan($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence->load(['job', 'plan'])))->resolve($request),
        ]);
    }

    public function markOccurrenceNotComplete(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->markOccurrenceNotCompleteByArtisan($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence->load(['job', 'plan'])))->resolve($request),
        ]);
    }

    public function stop(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $note = trim((string) ($data['note'] ?? $data['reason'] ?? ''));

        $plan = $this->findArtisanPlan($request, $uuid);
        $plan = $this->plans->requestStopByArtisan($plan, $request->user(), $note !== '' ? $note : null);

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer', 'occurrences'])))->resolve($request),
        ]);
    }

    public function occurrences(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        $perPage = max(1, min(50, (int) $request->query('per_page', 25)));

        $paginator = $plan->occurrences()
            ->with(['job'])
            ->orderByDesc('scheduled_for')
            ->paginate($perPage);

        return response()->success($paginator->through(
            fn (RecurringOccurrence $occurrence) => (new RecurringOccurrenceResource(
                $occurrence->setRelation('plan', $plan)
            ))->resolve($request)
        ));
    }

    public function pause(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        $plan = $this->plans->pauseByArtisan($plan, $request->user());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer', 'occurrences'])))->resolve($request),
        ]);
    }

    public function resume(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findArtisanPlan($request, $uuid);
        $plan = $this->plans->resumeByArtisan($plan, $request->user());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'customer', 'occurrences'])))->resolve($request),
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

        $q->with(['service.category', 'customer', 'preferredArtisan', 'originalJob.media', 'originalJob.servicePackage', 'originalJob.serviceCategory']);
        if ($withOccurrences) {
            $q->with(['occurrences.job', 'occurrences.plan']);
        }

        return $q->firstOrFail();
    }
}
