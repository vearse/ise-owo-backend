<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Collections;

use App\Enums\RecurringPlanStatus;
use App\Http\Controllers\Controller;
use App\Models\RecurringPlan;
use App\Services\Admin\AdminRecurringPlanQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class RecurringPlanController extends Controller
{
    public function __construct(
        private AdminRecurringPlanQuery $queries,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Collections/RecurringPlans/Index', [
            'plansPaginator' => $this->queries->paginate($request),
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'statusOptions' => collect(RecurringPlanStatus::cases())
                ->map(fn (RecurringPlanStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values()
                ->all(),
        ]);
    }

    public function show(string $uuid): Response
    {
        $plan = RecurringPlan::query()->where('uuid', $uuid)->firstOrFail();

        return Inertia::render('Admin/Collections/RecurringPlans/Show', [
            'plan' => $this->queries->showPayload($plan),
        ]);
    }
}
