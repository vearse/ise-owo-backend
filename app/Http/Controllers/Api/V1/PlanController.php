<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Models\Plan;
use App\Services\Audit\UserActivityLogger;
use App\Services\Plan\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function __construct(
        private PlanService $plans,
        private UserActivityLogger $activityLog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $enum = is_string($status) && $status !== ''
            ? PlanStatus::tryFrom($status)
            : null;

        return response()->success($this->plans->listForUser($request->user(), $enum));
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = $this->plans->create($request->user(), $request->validated());
        $plan->load('remindable');
        $this->activityLog->log($request->user(), 'plan.created', $plan, [
            'remindable_type' => $plan->remindable_type,
        ], $request);

        return response()->created($plan);
    }

    public function update(UpdatePlanRequest $request, int $id): JsonResponse
    {
        $plan = $this->resolvePlan($request, $id);
        $updated = $this->plans->update($plan, $request->validated());

        $this->activityLog->log($request->user(), 'plan.updated', $updated, null, $request);

        return response()->success($updated, 'Updated.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $plan = $this->resolvePlan($request, $id);
        $this->plans->cancel($plan);
        $this->activityLog->log($request->user(), 'plan.cancelled', $plan, null, $request);

        return response()->success(null, 'Cancelled.');
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $plan = $this->resolvePlan($request, $id);
        $updated = $this->plans->markCompletedByUser($plan);
        $this->activityLog->log($request->user(), 'plan.completed_by_user', $updated, null, $request);

        return response()->success($updated, 'Completed.');
    }

    private function resolvePlan(Request $request, int $id): Plan
    {
        return Plan::query()->where('user_id', $request->user()->id)->findOrFail($id);
    }
}
