<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobSosAlert;
use App\Models\JobSosLocation;
use App\Services\Audit\AuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class JobSosController extends Controller
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function store(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('raiseSos', $job);

        $user = $request->user();
        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $existing = JobSosAlert::query()
            ->where('job_id', $job->id)
            ->where('raised_by_user_id', $user->id)
            ->whereNull('ended_at')
            ->first();

        if ($existing) {
            return response()->success($this->alertPayload($existing), 'SOS session already open');
        }

        $role = (int) $job->customer_id === (int) $user->id ? 'customer' : 'artisan';

        $alert = JobSosAlert::query()->create([
            'uuid' => (string) Str::uuid(),
            'job_id' => $job->id,
            'raised_by_user_id' => $user->id,
            'role' => $role,
            'started_at' => now(),
            'last_latitude' => $data['latitude'] ?? null,
            'last_longitude' => $data['longitude'] ?? null,
            'last_accuracy' => $data['accuracy'] ?? null,
        ]);

        if (($data['latitude'] ?? null) !== null && ($data['longitude'] ?? null) !== null) {
            JobSosLocation::query()->create([
                'job_sos_alert_id' => $alert->id,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'accuracy' => $data['accuracy'] ?? null,
                'recorded_at' => now(),
            ]);
        }

        Log::critical('job_sos_started', [
            'job_uuid' => $job->uuid,
            'alert_uuid' => $alert->uuid,
            'user_id' => $user->id,
            'role' => $role,
            'has_coordinates' => ($data['latitude'] ?? null) !== null,
        ]);

        $this->audit->log(
            action: 'job.sos_started',
            auditable: $alert,
            actor: $user,
            metadata: ['job_id' => $job->id, 'role' => $role],
        );

        return response()->success($this->alertPayload($alert), 'SOS alert created', 201);
    }

    public function ping(Request $request, string $uuid, string $alertUuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $alert = JobSosAlert::query()
            ->where('uuid', $alertUuid)
            ->where('job_id', $job->id)
            ->firstOrFail();

        $this->authorize('view', $job);
        $this->ensureCanManageAlert($request, $alert);

        if ($alert->ended_at !== null) {
            return response()->error('This SOS session has ended.', 422);
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $recordedAt = isset($data['recorded_at'])
            ? Carbon::parse($data['recorded_at'])
            : now();

        JobSosLocation::query()->create([
            'job_sos_alert_id' => $alert->id,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy' => $data['accuracy'] ?? null,
            'recorded_at' => $recordedAt,
        ]);

        $alert->update([
            'last_latitude' => $data['latitude'],
            'last_longitude' => $data['longitude'],
            'last_accuracy' => $data['accuracy'] ?? null,
        ]);

        return response()->success(['received' => true]);
    }

    public function end(Request $request, string $uuid, string $alertUuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $alert = JobSosAlert::query()
            ->where('uuid', $alertUuid)
            ->where('job_id', $job->id)
            ->firstOrFail();

        $this->authorize('view', $job);
        $this->ensureCanManageAlert($request, $alert);

        if ($alert->ended_at !== null) {
            return response()->success(null, 'Already ended');
        }

        $alert->update(['ended_at' => now()]);

        Log::critical('job_sos_ended', [
            'job_uuid' => $job->uuid,
            'alert_uuid' => $alert->uuid,
            'user_id' => $request->user()->id,
        ]);

        $this->audit->log(
            action: 'job.sos_ended',
            auditable: $alert,
            actor: $request->user(),
            metadata: ['job_id' => $job->id],
        );

        return response()->success(null, 'SOS session ended');
    }

    /**
     * @return array<string, mixed>
     */
    private function alertPayload(JobSosAlert $alert): array
    {
        return [
            'alert' => [
                'id' => $alert->id,
                'uuid' => $alert->uuid,
                'started_at' => $alert->started_at?->toIso8601String(),
                'ended_at' => $alert->ended_at?->toIso8601String(),
            ],
        ];
    }

    private function ensureCanManageAlert(Request $request, JobSosAlert $alert): void
    {
        if ((int) $alert->raised_by_user_id !== (int) $request->user()->id) {
            abort(403);
        }
    }
}
