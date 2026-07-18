<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobResource;
use App\Enums\JobDispatchStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Services\Artisan\StrikeService;
use App\Services\Jobs\JobBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\JobPublicationStatus;
use App\Services\Jobs\ArtisanRanker;
use App\Services\Jobs\ArtisanPoolBuilder;
use App\Services\Jobs\BroadcastDispatcher;
use App\Services\Audit\UserActivityLogger;

class ArtisanJobController extends Controller
{
    public function __construct(
        private JobBookingService $bookings,
        private ArtisanRanker $ranker,
        private ArtisanPoolBuilder $poolBuilder,
        private BroadcastDispatcher $broadcaster,
        private UserActivityLogger $activityLog,
        private StrikeService $strikes,
        private ArtisanCashLimitService $cashLimit,
    ) {}

    public function offers(Request $request): JsonResponse
    {
        $user = $request->user();

        $jobIds = JobDispatch::query()
            ->where('artisan_id', $user->id)
            ->where('status', 'sent')
            ->pluck('job_id');

        $jobs = Job::query()
            ->whereIn('id', $jobIds)
            ->whereNull('recurring_plan_id')
            ->where('publication_status', JobPublicationStatus::Published)
            ->where(function ($query) use ($user): void {
                $query->whereNull('artisan_id')
                    ->orWhere('artisan_id', '!=', $user->id);
            })
            ->with(['serviceCategory', 'service', 'servicePackage', 'customer', 'media'])
            ->orderByDesc('id')
            ->get();

        // $job = Job::query()->find(2);
        // $profiles = $this->ranker->rank($this->poolBuilder->eligibleProfiles($job), $job);
        // info('profiles', ['profiles' => $profiles->first()]);
        // $this->broadcaster->dispatchToPool($job, $profiles, $job->customer);

        return response()->success(JobResource::collection($jobs));
    }

    public function active(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Job::class);

        $jobs = Job::query()
            ->where('artisan_id', $request->user()->id)
            ->whereNull('recurring_plan_id')
            ->where(function ($query): void {
                $query->whereIn('status', [
                    JobStatus::Accepted,
                    JobStatus::OnTheWay,
                    JobStatus::ArtisanArrived,
                    JobStatus::InProgress,
                ])->orWhere('status', JobStatus::Dispatching);
            })
            ->with(['serviceCategory', 'service', 'servicePackage', 'customer', 'media', 'userLocation', 'conversation'])
            ->orderByDesc('id')
            ->get();

        return response()->success(JobResource::collection($jobs));
    }

    public function past(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Job::class);

        $jobs = Job::query()
            ->where('artisan_id', $request->user()->id)
            ->whereIn('status', [JobStatus::Completed, JobStatus::Cancelled])
            ->with(['serviceCategory', 'service', 'servicePackage', 'customer', 'media', 'userLocation', 'conversation'])
            ->orderByDesc('completed_at')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();

        return response()->success(JobResource::collection($jobs));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        if ($job->isDraft() && (int) $request->user()->id !== (int) $job->customer_id) {
            abort(404);
        }
        $this->authorize('view', $job);

        $with = [
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'customer',
            'conversation',
            'recurringPlan',
            'recurringOccurrence',
        ];
        if ($job->artisan_id) {
            $with[] = 'artisan.artisanProfile';
        } elseif ($job->recurring_plan_id) {
            $with[] = 'recurringPlan.preferredArtisan.artisanProfile';
        }
        $with[] = 'cancellation';
        $job->load($with);

        if ($job->status === JobStatus::Dispatching) {
            $mine = JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $request->user()->id)
                ->where('status', JobDispatchStatus::Sent)
                ->with('artisan')
                ->first();
            if ($mine) {
                $job->setRelation('dispatches', collect([$mine]));
            }
        }

        return response()->success(new JobResource($job));
    }

    public function accept(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('respondOffer', $job);

        $profile = $request->user()->artisanProfile;
        if ($profile && $this->strikes->isStrikeSuspended($profile)) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended.',
                'suspended_until' => $profile->suspended_until?->toIso8601String(),
            ], 403);
        }

        if ($profile) {
            $this->cashLimit->assertCanAccept($profile);
        }

        $job = $this->bookings->acceptDispatch($job, $request->user());

        $this->activityLog->log($request->user(), 'artisan_job.offer_accepted', $job, null, $request);

        return response()->success(new JobResource($job->load(['events', 'serviceCategory', 'service.tools', 'conversation'])));
    }

    public function decline(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('respondOffer', $job);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->bookings->declineDispatch($job, $request->user(), $data['reason'] ?? null);

        $this->activityLog->log($request->user(), 'artisan_job.offer_declined', $job, [
            'reason' => $data['reason'] ?? null,
        ], $request);

        return response()->success(null, 'Offer declined');
    }

    public function counterOffer(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('counterOffer', $job);

        $data = $request->validate([
            'offered_price' => ['required', 'numeric', 'min:0'],
            'duration_hours' => ['required', 'numeric', 'min:0.25', 'max:72'],
            'negotiation_note' => ['nullable', 'string', 'max:150'],
        ]);

        $job = $this->bookings->submitCounterOffer(
            $job,
            $request->user(),
            (string) $data['offered_price'],
            (string) $data['duration_hours'],
            $data['negotiation_note'] ?? null,
        );

        $job->load([
            'events',
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'customer',
            'media',
            'userLocation',
        ]);

        $this->activityLog->log($request->user(), 'artisan_job.counter_offer_submitted', $job, [
            'offered_price' => (string) $data['offered_price'],
        ], $request);

        return response()->success(new JobResource($job));
    }

    public function respondHandshake(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('respondHandshake', $job);

        $data = $request->validate([
            'accept' => ['required', 'boolean'],
        ]);

        $job = $this->bookings->respondHandshake($job, $request->user(), (bool) $data['accept']);

        $job->load([
            'events',
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'customer',
            'media',
            'userLocation',
            'artisan.artisanProfile',
            'cancellation',
            'dispatches.artisan.artisanProfile',
        ]);

        $this->activityLog->log($request->user(), 'artisan_job.handshake_responded', $job, [
            'accept' => (bool) $data['accept'],
        ], $request);

        return response()->success(new JobResource($job));
    }

    public function start(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('workAsArtisan', $job);

        $job = $this->bookings->markOnTheWay($job, $request->user());

        $job->load(['events', 'serviceCategory', 'service.tools', 'customer', 'media', 'userLocation']);

        $this->activityLog->log($request->user(), 'artisan_job.started', $job, null, $request);

        return response()->success(new JobResource($job));
    }

    public function arrived(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('markArtisanArrival', $job);

        $job = $this->bookings->recordArtisanArrival($job, $request->user());

        $job->load(['events', 'serviceCategory', 'service.tools', 'customer', 'userLocation', 'artisan.artisanProfile', 'cancellation']);

        $this->activityLog->log($request->user(), 'artisan_job.arrived', $job, null, $request);

        return response()->success(new JobResource($job));
    }

    public function complete(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('workAsArtisan', $job);

        $job = $this->bookings->markCompleted($job, $request->user());
        $job->load(['serviceCategory', 'service.tools', 'servicePackage', 'customer', 'media', 'userLocation', 'events']);

        $this->activityLog->log($request->user(), 'artisan_job.completed', $job, null, $request);

        return response()->success(new JobResource($job));
    }
}
