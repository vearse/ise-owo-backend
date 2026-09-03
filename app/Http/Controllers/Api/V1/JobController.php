<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobAssignmentMode;
use App\Enums\JobEscrowStatus;
use App\Enums\JobEventName;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobResource;
use App\Models\ArtisanService;
use App\Models\Job;
use App\Models\JobIssueReport;
use App\Models\JobMedia;
use App\Models\JobReview;
use App\Models\Media;
use App\Models\ShowcaseVideo;
use App\Services\Audit\UserActivityLogger;
use App\Services\Jobs\JobBookingService;
use App\Services\Jobs\JobCancellationOrchestrator;
use App\Services\Jobs\JobEventLogger;
use App\Services\Media\CloudinaryAssetDestroyService;
use App\Services\Notifications\JobLifecycleNotifier;
use App\Support\ApiUserFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class JobController extends Controller
{
    public function __construct(
        private JobBookingService $bookings,
        private JobCancellationOrchestrator $cancellations,
        private JobEventLogger $jobEvents,
        private JobLifecycleNotifier $jobLifecycleNotifications,
        private CloudinaryAssetDestroyService $cloudinaryDestroyer,
        private UserActivityLogger $activityLog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Job::class);

        $q = Job::query()
            ->where('customer_id', $request->user()->id)
            ->whereNull('recurring_plan_id');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        if ($request->filled('publication_status')) {
            $q->where('publication_status', $request->query('publication_status'));
        }

        $paginator = $q->with([
            'serviceCategory',
            'service',
            'servicePackage',
            'userLocation',
            'media',
            'artisan.artisanProfile',
            'review',
            'cancellation',
            'conversation',
        ])
            ->orderByDesc('id')
            ->paginate(20);

        return response()->success(JobResource::collection($paginator));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Job::class);

        $data = $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'service_package_id' => ['nullable', 'integer', 'exists:service_packages,id'],
            'description' => ['nullable', 'string', 'between:20,10000'],
            'user_location_id' => ['nullable', 'integer', 'exists:user_locations,id'],
            // 'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            // 'state_id' => ['nullable', 'integer', 'exists:states,id'],
            // 'lga_id' => ['nullable', 'integer', 'exists:lgas,id'],
            // 'area' => ['nullable', 'string', 'max:191'],
            // 'street_address' => ['nullable', 'string', 'max:2000'],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
            'price_type' => ['nullable', Rule::in(['hourly', 'fixed', 'negotiable'])],
            'offered_price' => ['nullable', 'numeric', 'min:0'],
            'duration_hours' => ['nullable', 'numeric', 'min:0.25', 'max:72'],
            'assignment_mode' => ['nullable', Rule::enum(JobAssignmentMode::class)],
            'target_artisan_id' => ['nullable', 'integer', 'exists:users,id'],
            'attribution_showcase_uuid' => ['nullable', 'uuid', 'exists:showcase_videos,uuid'],
            'title' => ['nullable', 'string', 'max:191'],
            'wants_recurring' => ['nullable', 'boolean'],
        ]);

        if (isset($data['attribution_showcase_uuid'])) {
            $data['attribution_showcase_video_id'] = ShowcaseVideo::query()
                ->where('uuid', $data['attribution_showcase_uuid'])
                ->value('id');
            unset($data['attribution_showcase_uuid']);
        }

        $job = $this->bookings->createDraft($request->user(), $data);

        $this->activityLog->log($request->user(), 'job.draft_created', $job, null, $request);

        return response()->success(new JobResource($job->load(['serviceCategory', 'service.tools', 'servicePackage', 'userLocation', 'media'])), 'Draft created', 201);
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
            'review',
            'customer',
            'cancellation',
            'conversation',
            'recurringPlan',
            'recurringOccurrence',
            'jobPayment',
        ];
        if ($job->artisan_id) {
            $with[] = 'artisan.artisanProfile';
        } elseif ($job->recurring_plan_id) {
            $with[] = 'recurringPlan.preferredArtisan.artisanProfile';
        }
        if ((int) $request->user()->id === (int) $job->customer_id
            && $job->status === JobStatus::Dispatching) {
            $with[] = 'dispatches.artisan.artisanProfile.baseLga';
            $with[] = 'dispatches.artisan.artisanProfile.baseState';
            $with[] = 'dispatches.artisan.artisanProfile.services.packages';
        }
        $job->load($with);

        return response()->success(new JobResource($job));
    }

    public function selectArtisan(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('selectArtisanFromPool', $job);

        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $job = $this->bookings->customerSelectArtisan($job, $request->user(), (int) $data['artisan_user_id']);

        $with = [
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'artisan.artisanProfile',
            'cancellation',
            'dispatches.artisan.artisanProfile.baseLga',
            'dispatches.artisan.artisanProfile.baseState',
            'dispatches.artisan.artisanProfile.services.packages',
        ];
        $job->load($with);

        $this->activityLog->log($request->user(), 'job.artisan_selected', $job, [
            'artisan_user_id' => (int) $data['artisan_user_id'],
        ], $request);

        return response()->success(new JobResource($job));
    }

    public function proposeHandshake(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('proposeHandshake', $job);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'artisan_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $job = $this->bookings->proposeHandshake(
            $job,
            $request->user(),
            (string) $data['amount'],
            isset($data['artisan_user_id']) ? (int) $data['artisan_user_id'] : null,
        );

        $with = [
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'cancellation',
        ];
        if ($job->artisan_id) {
            $with[] = 'artisan.artisanProfile';
        }
        $with[] = 'dispatches.artisan.artisanProfile.baseLga';
        $with[] = 'dispatches.artisan.artisanProfile.baseState';
        $job->load($with);

        $this->activityLog->log($request->user(), 'job.handshake_proposed', $job, [
            'amount' => (string) $data['amount'],
            'artisan_user_id' => $data['artisan_user_id'] ?? null,
        ], $request);

        return response()->success(new JobResource($job));
    }

    public function acceptDispatchOffer(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('acceptDispatchOffer', $job);

        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $job = $this->bookings->acceptDispatchOffer($job, $request->user(), (int) $data['artisan_user_id']);

        $job->load([
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'artisan.artisanProfile',
            'cancellation',
            'dispatches.artisan.artisanProfile.baseLga',
            'dispatches.artisan.artisanProfile.baseState',
        ]);

        return response()->success(new JobResource($job));
    }

    public function dismissDispatchHandshake(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('dismissDispatchHandshake', $job);

        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $job = $this->bookings->dismissDispatchHandshake($job, $request->user(), (int) $data['artisan_user_id']);

        $job->load([
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'artisan.artisanProfile',
            'cancellation',
            'dispatches.artisan.artisanProfile.baseLga',
            'dispatches.artisan.artisanProfile.baseState',
        ]);

        return response()->success(new JobResource($job));
    }

    public function findAnotherArtisan(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('requestRedispatch', $job);

        $job = $this->bookings->customerRequestRedispatch($job, $request->user());

        $with = [
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'cancellation',
            'dispatches.artisan.artisanProfile.baseLga',
            'dispatches.artisan.artisanProfile.baseState',
            'dispatches.artisan.artisanProfile.services.packages',
        ];
        $job->load($with);

        $this->activityLog->log($request->user(), 'job.redispatch_requested', $job, null, $request);

        return response()->success(new JobResource($job), 'Job reopened to artisans.');
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('update', $job);

        $data = $request->validate([
            'service_category_id' => ['sometimes', 'nullable', 'integer', 'exists:service_categories,id'],
            'service_id' => ['sometimes', 'nullable', 'integer', 'exists:services,id'],
            'service_package_id' => ['sometimes', 'nullable', 'integer', 'exists:service_packages,id'],
            'description' => ['sometimes', 'nullable', 'string', 'between:20,10000'],
            'user_location_id' => ['sometimes', 'nullable', 'integer', 'exists:user_locations,id'],
            'country_id' => ['sometimes', 'nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['sometimes', 'nullable', 'integer', 'exists:states,id'],
            'lga_id' => ['sometimes', 'nullable', 'integer', 'exists:lgas,id'],
            'area' => ['sometimes', 'nullable', 'string', 'max:191'],
            'street_address' => ['sometimes', 'nullable', 'string', 'max:200'],
            'scheduled_date' => ['sometimes', 'nullable', 'date'],
            'scheduled_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'price_type' => ['sometimes', 'nullable', Rule::in(['hourly', 'fixed', 'negotiable'])],
            'offered_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'duration_hours' => ['sometimes', 'nullable', 'numeric', 'min:0.25', 'max:72'],
            'assignment_mode' => ['sometimes', 'nullable', Rule::enum(JobAssignmentMode::class)],
            'target_artisan_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'attribution_showcase_uuid' => ['sometimes', 'nullable', 'uuid', 'exists:showcase_videos,uuid'],
            'title' => ['sometimes', 'nullable', 'string', 'max:191'],
            'wants_recurring' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('attribution_showcase_uuid', $data)) {
            $data['attribution_showcase_video_id'] = $data['attribution_showcase_uuid']
                ? ShowcaseVideo::query()->where('uuid', $data['attribution_showcase_uuid'])->value('id')
                : null;
            unset($data['attribution_showcase_uuid']);
        }

        $job = $this->bookings->updateDraft($job, $request->user(), $data);

        if ($data !== []) {
            $this->activityLog->log($request->user(), 'job.updated', $job, ['fields' => array_keys($data)], $request);
        }

        return response()->success(new JobResource($job->load(['serviceCategory', 'service.tools', 'servicePackage', 'userLocation', 'media'])));
    }

    public function publish(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('publish', $job);

        $job = $this->bookings->publish($job, $request->user());

        $this->activityLog->log($request->user(), 'job.published', $job, null, $request);

        return response()->success(new JobResource($job->load(['serviceCategory', 'service.tools', 'servicePackage', 'userLocation', 'media', 'events'])));
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('cancel', $job);

        $data = $request->validate([
            'cancellation_reason_code' => ['required', Rule::enum(CancellationReasonCode::class)],
            'cancellation_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = $this->cancellations->cancel(
            $job,
            $request->user(),
            CancellationReasonCode::from($data['cancellation_reason_code']),
            $data['cancellation_note'] ?? null,
            CancellationParty::Customer,
        );

        $job = $result['job'];

        $this->activityLog->log($request->user(), 'job.cancelled', $job, null, $request);

        return response()->success(new JobResource($job->load(['events', 'cancellation'])));
    }

    public function acknowledgeWorkStarted(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('acknowledgeWorkStarted', $job);

        $job = $this->bookings->acknowledgeWorkStarted($job, $request->user());

        $with = [
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'cancellation',
        ];
        if ($job->artisan_id) {
            $with[] = 'artisan.artisanProfile';
        }
        $job->load($with);

        $this->activityLog->log($request->user(), 'job.work_started_acknowledged', $job, null, $request);

        return response()->success(new JobResource($job));
    }

    public function reschedule(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('reschedule', $job);

        $data = $request->validate([
            'scheduled_date' => ['required', 'date'],
            'scheduled_time' => ['required', 'date_format:H:i'],
        ]);

        $job = $this->bookings->reschedule(
            $job,
            $request->user(),
            $data['scheduled_date'],
            $data['scheduled_time'],
        );

        $with = [
            'serviceCategory',
            'service.tools',
            'servicePackage',
            'userLocation',
            'media',
            'events',
            'review',
            'customer',
            'cancellation',
        ];
        if ($job->artisan_id) {
            $with[] = 'artisan.artisanProfile';
        }
        $job->load($with);

        $this->activityLog->log($request->user(), 'job.rescheduled', $job, [
            'scheduled_date' => $data['scheduled_date'],
            'scheduled_time' => $data['scheduled_time'],
        ], $request);

        return response()->success(new JobResource($job));
    }


    public function confirmComplete(Request $request, string $uuid): JsonResponse
    {
        try {
            Log::info('Starting job completion confirmation.', [
                'job_uuid' => $uuid,
                'user_id' => $request->user()?->id,
            ]);

            $job = Job::query()
                ->where('uuid', $uuid)
                ->with('jobPayment')
                ->firstOrFail();

            $this->authorize('confirmComplete', $job);

            $payment = $job->jobPayment;

            if ($payment && $payment->escrow_status === JobEscrowStatus::DepositHeld) {
                return response()->json([
                    'message' => 'This job has an active payment hold. Use payment capture to complete.',
                    'errors' => [
                        'payment' => [
                            'Use POST /jobs/{uuid}/payment/capture with final price.',
                        ],
                    ],
                ], 422);
            }

            $job = $this->bookings->markCompletedByCustomer($job, $request->user());

            $with = [
                'serviceCategory',
                'service.tools',
                'servicePackage',
                'userLocation',
                'media',
                'events',
                'review',
                'customer',
            ];

            if ($job->artisan_id) {
                $with[] = 'artisan.artisanProfile';
            }

            $job->load($with);

            $this->activityLog->log(
                $request->user(),
                'job.completed_by_customer',
                $job,
                null,
                $request
            );

            Log::info('Job completion confirmed successfully.', [
                'job_uuid' => $job->uuid,
                'job_id' => $job->id,
                'user_id' => $request->user()?->id,
            ]);

            return response()->success(new JobResource($job));
        } catch (Throwable $e) {
            Log::error('Failed to confirm job completion.', [
                'job_uuid' => $uuid,
                'user_id' => $request->user()?->id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e; // Let Laravel's exception handler deal with it
        }
    }

    public function reportIssue(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('view', $job);

        if ((int) $job->customer_id !== (int) $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'resolution' => ['nullable', 'string', 'max:200'],
        ]);

        Log::info('job_issue_report', [
            'job_uuid' => $job->uuid,
            'user_id' => $request->user()->id,
            'payload' => $data,
        ]);

        $report = JobIssueReport::query()->create([
            'job_id' => $job->id,
            'user_id' => $request->user()->id,
            'category' => $data['category'] ?? null,
            'description' => $data['description'],
            'resolution' => $data['resolution'] ?? null,
        ]);

        $this->activityLog->log($request->user(), 'job.issue_reported', $job, [
            'report_id' => $report->id,
            'category' => $data['category'] ?? null,
        ], $request);

        return response()->success(null, 'Report received. We will follow up shortly.', 202);
    }

    public function copyMediaFrom(Request $request, string $uuid, string $sourceUuid): JsonResponse
    {
        $target = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('manageMedia', $target);

        $source = Job::query()
            ->where('uuid', $sourceUuid)
            ->where('customer_id', $request->user()->id)
            ->with('media')
            ->firstOrFail();

        if ((int) $source->customer_id !== (int) $request->user()->id) {
            abort(403);
        }

        $copied = [];
        foreach ($source->media as $media) {
            if ($target->media()->count() >= 4) {
                break;
            }

            $sort = (int) $target->media()->max('sort_order') + 1;
            $clone = JobMedia::query()->create([
                'job_id' => $target->id,
                'disk' => $media->disk,
                'path' => $media->path,
                'mime' => $media->mime,
                'size' => $media->size,
                'sort_order' => $sort,
            ]);

            $copied[] = [
                'id' => $clone->id,
                'url' => $clone->url(),
            ];
        }

        return response()->success(['media' => $copied], 'Media copied', 201);
    }

    public function storeMedia(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('manageMedia', $job);

        $request->validate([
            'file' => ['required', 'file', 'image', 'max:5120'],
        ]);

        if ($job->media()->count() >= 4) {
            return response()->error('Maximum of 4 images allowed.', 422);
        }

        $path = $request->file('file')->store('job-media/'.$job->id, 'public');
        $sort = (int) $job->media()->max('sort_order') + 1;

        $media = JobMedia::query()->create([
            'job_id' => $job->id,
            'disk' => 'public',
            'path' => $path,
            'mime' => $request->file('file')->getMimeType(),
            'size' => $request->file('file')->getSize(),
            'sort_order' => $sort,
        ]);

        $this->activityLog->log($request->user(), 'job.media_uploaded', $job, [
            'media_id' => $media->id,
        ], $request);

        return response()->success([
            'id' => $media->id,
            'url' => ApiUserFormatter::publicJobMediaUrl($path, 'public'),
        ], 'Uploaded', 201);
    }

    public function destroyMedia(Request $request, string $uuid, int $mediaId): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('manageMedia', $job);

        $media = JobMedia::query()->where('job_id', $job->id)->findOrFail($mediaId);

        $cloudRow = Media::query()
            ->where('subject_type', JobMedia::class)
            ->where('subject_id', $media->id)
            ->first();

        if ($cloudRow) {
            $this->cloudinaryDestroyer->destroyMediaRecord($cloudRow);
        } elseif ($media->disk === 'public' && ! preg_match('#^https?://#i', (string) $media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        $this->activityLog->log($request->user(), 'job.media_deleted', $job, [
            'media_id' => $mediaId,
        ], $request);

        return response()->success(null, 'Removed');
    }

    public function storeReview(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('review', $job);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);

        $artisan = $job->artisan;
        // Recurring-occurrence jobs may have been booked without an accept step (broadcast),
        // leaving artisan_id unset even though the recurring plan has an agreed artisan.
        // Fall back to the plan's preferred artisan so the visit can still be reviewed.
        if (! $artisan && $job->recurring_plan_id) {
            $artisan = $job->recurringPlan?->preferredArtisan;
        }
        if (! $artisan) {
            return response()->error('No artisan assigned.', 422);
        }

        $profile = $artisan->artisanProfile;
        if (! $profile) {
            return response()->error('Artisan profile missing.', 422);
        }

        $artisanService = null;
        if ($job->service_id) {
            $artisanService = ArtisanService::query()
                ->where('artisan_profile_id', $profile->id)
                ->where('service_id', $job->service_id)
                ->first();
        }
        if (! $artisanService) {
            $artisanService = ArtisanService::query()
                ->where('artisan_profile_id', $profile->id)
                ->where('service_id', $job->service_id)
                ->first();
        }

        $serviceCategoryId = JobReview::resolveServiceCategoryId($job, $artisanService);

        $review = JobReview::query()->create([
            'job_id' => $job->id,
            'customer_id' => $request->user()->id,
            'artisan_profile_id' => $profile->id,
            'artisan_service_id' => $artisanService?->id,
            'service_id' => $job->service_id,
            'service_category_id' => $serviceCategoryId,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        $this->jobEvents->log($job, JobEventName::ReviewSubmitted, $request->user());

        $this->jobLifecycleNotifications->notifyArtisanReviewSubmitted($job, $review);

        $this->activityLog->log($request->user(), 'job.review_submitted', $job, [
            'review_id' => $review->id,
            'rating' => $review->rating,
        ], $request);

        return response()->success([
            'review' => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
            ],
        ], 'Thank you for your feedback', 201);
    }

    public function updateReview(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('updateReview', $job);

        $review = $job->review;
        if (! $review) {
            return response()->error('No review found.', 404);
        }

        if ($review->created_at->lte(now()->subDays(3))) {
            return response()->error('Reviews can only be edited within 3 days of submission.', 422);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);

        $review->update([
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        $this->activityLog->log($request->user(), 'job.review_updated', $job, [
            'review_id' => $review->id,
            'rating' => $review->rating,
        ], $request);

        return response()->success([
            'review' => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at,
                'can_edit' => $review->created_at->greaterThan(now()->subDays(3)),
            ],
        ], 'Review updated');
    }
}
