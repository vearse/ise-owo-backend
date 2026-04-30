<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Models\Plan;
use App\Services\Plan\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function __construct(
        private PlanService $plans,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $enum = is_string($status) && $status !== ''
            ? \App\Enums\PlanStatus::tryFrom($status)
            : null;

        return response()->success($this->plans->listForUser($request->user(), $enum));
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = $this->plans->create($request->user(), $request->validated());

        return response()->created($plan->load('remindable'));
    }

    public function update(UpdatePlanRequest $request, int $id): JsonResponse
    {
        $plan = $this->resolvePlan($request, $id);
        $updated = $this->plans->update($plan, $request->validated());

        return response()->success($updated, 'Updated.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $plan = $this->resolvePlan($request, $id);
        $this->plans->cancel($plan);

        return response()->success(null, 'Cancelled.');
    }

    private function resolvePlan(Request $request, int $id): Plan
    {
        return Plan::query()->where('user_id', $request->user()->id)->findOrFail($id);
    }
}
