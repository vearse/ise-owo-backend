<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobResource;
use App\Models\Job;
use App\Services\Artisan\StrikeService;
use App\Services\Audit\UserActivityLogger;
use App\Services\Jobs\JobCancellationOrchestrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArtisanJobCancelController extends Controller
{
    public function __construct(
        private JobCancellationOrchestrator $cancellations,
        private UserActivityLogger $activityLog,
        private StrikeService $strikes,
    ) {}

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('cancelAsArtisan', $job);

        $profile = $request->user()->artisanProfile;
        if ($profile && $this->strikes->isStrikeSuspended($profile)) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended.',
                'suspended_until' => $profile->suspended_until?->toIso8601String(),
            ], 403);
        }

        $data = $request->validate([
            'cancellation_reason_code' => ['required', Rule::enum(CancellationReasonCode::class)],
            'cancellation_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = $this->cancellations->cancel(
            job: $job,
            actor: $request->user(),
            reasonCode: CancellationReasonCode::from($data['cancellation_reason_code']),
            note: $data['cancellation_note'] ?? null,
            party: CancellationParty::Artisan,
        );

        $this->activityLog->log($request->user(), 'artisan_job.cancelled', $result['job'], [
            'refund_rule' => $result['quote']->ruleApplied->value,
        ], $request);

        return response()->success([
            'job' => new JobResource($result['job']->load(['events', 'cancellation'])),
            'refund_quote' => $result['quote']->toArray(),
        ]);
    }
}
