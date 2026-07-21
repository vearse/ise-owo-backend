<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RecurringPlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecurringOccurrenceResource;
use App\Http\Resources\RecurringPlanResource;
use App\Models\Job;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Services\Recurring\RecurringDateCalculator;
use App\Services\Recurring\RecurringJobFactory;
use App\Services\Recurring\RecurringOccurrenceWindowService;
use App\Services\Recurring\RecurringPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringPlanController extends Controller
{
    public function __construct(
        private RecurringPlanService $plans,
        private RecurringJobFactory $jobFactory,
        private RecurringDateCalculator $dates,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', 'active');
        $search = trim((string) $request->query('q', ''));

        $q = $request->user()->recurringPlans()->with(['service', 'preferredArtisan', 'originalJob:id,uuid', 'occurrences.plan', 'occurrences.job']);

        if ($status === 'active') {
            $q->where('status', RecurringPlanStatus::Active);
        } elseif ($status === 'paused') {
            $q->where('status', RecurringPlanStatus::Paused);
        } elseif ($status === 'pending_artisan') {
            $q->where('status', RecurringPlanStatus::PendingArtisan);
        } elseif ($status !== 'all') {
            $q->where('status', $status);
        }

        if ($search !== '') {
            $q->whereHas('service', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
        }

        $plans = $q->orderByDesc('created_at')->get();

        foreach ($plans as $plan) {
            if ($plan->status === RecurringPlanStatus::Active) {
                $this->plans->autoBookPendingOccurrencesForPlan($plan);
                $plan->load(['occurrences.plan', 'occurrences.job']);
            }
        }

        return response()->success([
            'plans' => RecurringPlanResource::collection($plans)->resolve($request),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePlanPayload($request);

        $job = Job::query()
            ->where('uuid', $data['original_job_uuid'])
            ->where('customer_id', $request->user()->id)
            ->firstOrFail();

        unset($data['original_job_uuid']);
        $plan = $this->plans->createFromCompletedJob($request->user(), $job, $data);

        return response()->success(
            ['plan' => (new RecurringPlanResource($plan->load(['service', 'preferredArtisan', 'originalJob', 'occurrences'])))->resolve($request)],
            'Recurring booking published',
            201
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findOwnedPlan($request, $uuid, withOccurrences: true);
        $this->plans->autoBookPendingOccurrencesForPlan($plan);
        $plan = $plan->fresh(['service', 'preferredArtisan', 'occurrences.plan', 'occurrences.job', 'originalJob.media', 'originalJob.servicePackage', 'originalJob.serviceCategory', 'billingPeriods']);
        $plan->loadMissing(['originalJob.media', 'originalJob.servicePackage', 'originalJob.serviceCategory', 'preferredArtisan', 'billingPeriods']);

        $payload = (new RecurringPlanResource($plan))->resolve($request);
        if ($plan->preferredArtisan && isset($payload['preferred_artisan']) && is_array($payload['preferred_artisan'])) {
            $payload['preferred_artisan']['phone'] = $plan->preferredArtisan->phone;
        }

        return response()->success([
            'plan' => $payload,
        ]);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findOwnedPlan($request, $uuid);
        $data = $this->validatePlanPayload($request, partial: true);
        unset($data['original_job_uuid']);

        $plan = $this->plans->updatePlan($plan, $request->user(), $data);

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'preferredArtisan', 'occurrences'])))->resolve($request),
        ]);
    }

    public function pause(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->plans->pause($this->findOwnedPlan($request, $uuid), $request->user());

        return response()->success(['plan' => (new RecurringPlanResource($plan->load(['service', 'preferredArtisan'])))->resolve($request)]);
    }

    public function resume(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->plans->resume($this->findOwnedPlan($request, $uuid), $request->user());

        return response()->success(['plan' => (new RecurringPlanResource($plan->load(['service', 'preferredArtisan', 'occurrences'])))->resolve($request)]);
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->plans->cancel($this->findOwnedPlan($request, $uuid), $request->user());

        return response()->success(['plan' => (new RecurringPlanResource($plan->load(['service'])))->resolve($request)]);
    }

    public function occurrences(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findOwnedPlan($request, $uuid);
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

    public function continueWithReplacement(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findOwnedPlan($request, $uuid);
        $plan = $this->plans->continueWithReplacement($plan, $request->user());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'preferredArtisan', 'originalJob'])))->resolve($request),
        ]);
    }

    public function redispatch(Request $request, string $uuid): JsonResponse
    {
        $plan = $this->findOwnedPlan($request, $uuid);
        $plan = $this->plans->redispatchAfterDecline($plan, $request->user());

        return response()->success([
            'plan' => (new RecurringPlanResource($plan->load(['service', 'preferredArtisan', 'originalJob'])))->resolve($request),
        ]);
    }

    public function previewDates(Request $request): JsonResponse
    {
        $data = $this->validatePlanPayload($request, partial: true);
        $stub = new RecurringPlan([
            'frequency' => $data['frequency'] ?? 'weekly',
            'days_of_week' => $data['days_of_week'] ?? [1],
            'biweekly_week1_days' => $data['biweekly_week1_days'] ?? null,
            'biweekly_week2_days' => $data['biweekly_week2_days'] ?? null,
            'day_of_month' => $data['day_of_month'] ?? null,
            'days_of_month' => $data['days_of_month'] ?? null,
            'anchor_date' => $data['anchor_date'] ?? now()->toDateString(),
        ]);

        $dates = $this->dates->upcomingDates($stub, now(), (int) ($request->query('limit', 8)));
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $sessionsThisMonth = $this->dates->countOccurrencesBetween($stub, $monthStart, $monthEnd);

        return response()->success([
            'dates' => array_map(fn ($d) => [
                'iso' => $d->toDateString(),
                'label' => $d->format('D M j'),
            ], $dates),
            'sessions_this_month' => $sessionsThisMonth,
        ]);
    }

    public function confirmOccurrence(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()
            ->with('plan')
            ->findOrFail($id);

        if ((int) $occurrence->plan->customer_id !== (int) $request->user()->id) {
            abort(403);
        }

        $permissions = $this->plans->scheduleActionPermissions($occurrence->plan);
        if (! $permissions['can_confirm_occurrence']) {
            abort(422, 'Confirm is not allowed for this month.');
        }

        $bookFlags = app(RecurringOccurrenceWindowService::class)->actionFlags($occurrence, $occurrence->plan);

        if ($bookFlags['is_booked'] ?? false) {
            $occurrence->loadMissing('job');
            $existing = $occurrence->job;
            if ($existing instanceof Job) {
                return response()->success([
                    'job_uuid' => $existing->uuid,
                    'occurrence' => (new RecurringOccurrenceResource($occurrence->fresh(['job', 'plan'])))->resolve($request),
                ]);
            }
        }

        if (! ($bookFlags['can_book_now'] ?? false)) {
            abort(422, 'This visit can only be booked during the active visit window.');
        }

        $job = $this->jobFactory->confirmAndSpawnJob($occurrence, $request->user());

        return response()->success([
            'job_uuid' => $job->uuid,
            'occurrence' => (new RecurringOccurrenceResource($occurrence->fresh(['job'])))->resolve($request),
        ]);
    }

    public function confirmCompleteOccurrence(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->confirmOccurrenceCompleteByCustomer($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence->load(['job', 'plan'])))->resolve($request),
        ]);
    }

    public function reportNotSatisfiedOccurrence(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->reportOccurrenceNotSatisfiedByCustomer($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence->load(['job', 'plan'])))->resolve($request),
        ]);
    }

    public function breakOccurrence(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->breakOccurrence($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence))->resolve($request),
        ]);
    }

    public function skipOccurrence(Request $request, int $id): JsonResponse
    {
        $occurrence = RecurringOccurrence::query()->with('plan')->findOrFail($id);
        $occurrence = $this->plans->skipOccurrence($occurrence, $request->user());

        return response()->success([
            'occurrence' => (new RecurringOccurrenceResource($occurrence))->resolve($request),
        ]);
    }

    private function findOwnedPlan(Request $request, string $uuid, bool $withOccurrences = false): RecurringPlan
    {
        $q = $request->user()->recurringPlans()->where('uuid', $uuid);
        $q->with(['service.category', 'preferredArtisan', 'originalJob.media', 'originalJob.servicePackage', 'originalJob.serviceCategory']);
        if ($withOccurrences) {
            $q->with(['occurrences.job', 'occurrences.plan']);
        }

        return $q->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlanPayload(Request $request, bool $partial = false): array
    {
        $sometimes = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'original_job_uuid' => [$partial ? 'sometimes' : 'required', 'string', 'uuid'],
            'frequency' => [$sometimes, Rule::in(['daily', 'weekly', 'biweekly', 'monthly'])],
            'days_of_week' => ['nullable', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'min:1', 'max:7'],
            'biweekly_week1_days' => ['nullable', 'array'],
            'biweekly_week1_days.*' => ['integer', 'min:1', 'max:7'],
            'biweekly_week2_days' => ['nullable', 'array'],
            'biweekly_week2_days.*' => ['integer', 'min:1', 'max:7'],
            'day_of_month' => ['nullable', 'integer', 'min:1', 'max:28'],
            'days_of_month' => ['nullable', 'array', 'min:1', 'max:10'],
            'days_of_month.*' => ['integer', 'min:1', 'max:28'],
            'preferred_time' => ['nullable', 'date_format:H:i'],
            'agreed_price' => ['nullable', 'numeric', 'min:0'],
            'remind_before_days' => ['nullable', 'integer', 'min:1', 'max:3'],
            'auto_confirm' => ['sometimes', 'boolean'],
            'allow_artisan_replacement' => ['sometimes', 'boolean'],
            'auto_payment' => ['sometimes', 'boolean'],
            'billing_frequency' => ['nullable', Rule::in(['per_occurrence', 'weekly', 'monthly'])],
            'preferred_artisan_id' => ['nullable', 'integer', 'exists:users,id'],
            'anchor_date' => ['nullable', 'date'],
        ]);
    }
}
