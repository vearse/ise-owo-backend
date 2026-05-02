<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobResource;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Services\Jobs\JobBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\JobPublicationStatus;
use App\Services\Jobs\ArtisanRanker;
use App\Services\Jobs\ArtisanPoolBuilder;
use App\Services\Jobs\BroadcastDispatcher;

class ArtisanJobController extends Controller
{
    public function __construct(
        private JobBookingService $bookings,
        private ArtisanRanker $ranker,
        private ArtisanPoolBuilder $poolBuilder,
        private BroadcastDispatcher $broadcaster,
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
            ->where('publication_status', JobPublicationStatus::Published)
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
            ->whereIn('status', [
                JobStatus::Accepted,
                JobStatus::OnTheWay,
                JobStatus::ArtisanArrived,
                JobStatus::InProgress,
            ])
            ->with(['serviceCategory', 'service', 'servicePackage', 'customer', 'media', 'userLocation'])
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
            ->with(['serviceCategory', 'service', 'servicePackage', 'customer', 'media', 'userLocation'])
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
        ];
        if ($job->artisan_id) {
            $with[] = 'artisan.artisanProfile';
        }
        $with[] = 'cancellation';
        $job->load($with);

        return response()->success(new JobResource($job));
    }

    public function accept(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('respondOffer', $job);

        $job = $this->bookings->acceptDispatch($job, $request->user());

        return response()->success(new JobResource($job->load(['events', 'serviceCategory', 'service.tools'])));
    }

    public function decline(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('respondOffer', $job);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->bookings->declineDispatch($job, $request->user(), $data['reason'] ?? null);

        return response()->success(null, 'Offer declined');
    }

    public function start(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('workAsArtisan', $job);

        $job = $this->bookings->markOnTheWay($job, $request->user());

        $job->load(['events', 'serviceCategory', 'service.tools', 'customer', 'media', 'userLocation']);

        return response()->success(new JobResource($job));
    }

    public function arrived(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('markArtisanArrival', $job);

        $job = $this->bookings->recordArtisanArrival($job, $request->user());

        $job->load(['events', 'serviceCategory', 'service.tools', 'customer', 'userLocation', 'artisan.artisanProfile', 'cancellation']);

        return response()->success(new JobResource($job));
    }

    public function complete(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('workAsArtisan', $job);

        $job = $this->bookings->markCompleted($job, $request->user());
        $job->load(['serviceCategory', 'service.tools', 'servicePackage', 'customer', 'media', 'userLocation', 'events']);

        return response()->success(new JobResource($job));
    }
}
