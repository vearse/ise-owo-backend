<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Collections;

use App\Enums\RecurringPlanStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\RecurringPlan;
use App\Services\Admin\AdminRecurringPlanCancellationService;
use App\Services\Admin\AdminRecurringPlanQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class RecurringPlanController extends Controller
{
    public function __construct(
        private AdminRecurringPlanQuery $queries,
        private AdminRecurringPlanCancellationService $cancellations,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Collections/RecurringPlans/Index', [
            'plansPaginator' => $this->queries->paginate($request),
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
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

        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();
        $canCancel = $admin !== null
            && $admin->can('jobs.override')
            && $this->cancellations->canCancelPlan($plan);

        return Inertia::render('Admin/Collections/RecurringPlans/Show', [
            'plan' => $this->queries->showPayload($plan, $admin),
            'canAdminCancelPlan' => $canCancel,
        ]);
    }

    public function cancel(Request $request, string $uuid): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $plan = RecurringPlan::query()->where('uuid', $uuid)->firstOrFail();
        $this->cancellations->cancelPlanByAdmin($plan, $admin, $data['note'] ?? null);

        return redirect()
            ->route('admin.collections.recurring.show', $uuid)
            ->with('success', 'Recurring booking cancelled. Open occurrences and their jobs were cancelled where applicable.');
    }
}
