<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\JobReview;
use App\Models\SupportTicket;
use App\Models\UserLocation;
use App\Models\UserSetting;
use App\Notifications\Support\CustomerAddressUpdateRequestedNotification;
use App\Services\Audit\UserActivityLogger;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArtisanReviewController extends Controller
{
    public function __construct(
        private readonly UserActivityLogger $activityLog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $q = JobReview::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('is_published', true)
            ->with(['customer:id,name,avatar', 'serviceCategory:id,name']);

        if ($request->filled('service_category_id')) {
            $q->inServiceCategory((int) $request->query('service_category_id'));
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        return response()->success($q->orderByDesc('id')->paginate($perPage));
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'address_correct' => ['required', 'boolean'],
        ]);

        $review = JobReview::query()
            ->where('artisan_profile_id', $profile->id)
            ->with(['job.customer', 'job.userLocation'])
            ->findOrFail($id);

        $artisan = $request->user();
        $job = $review->job;

        DB::transaction(function () use ($review, $data, $job, $artisan, $request): void {
            $review->forceFill([
                'artisan_response' => $data['message'],
                'artisan_responded_at' => now(),
            ])->save();

            if (! $job || ! $job->customer) {
                return;
            }

            if ((bool) $data['address_correct']) {
                /** @var UserLocation|null $location */
                $location = $job->userLocation;
                if ($location) {
                    $location->forceFill([
                        'address_verified' => true,
                        'address_verified_at' => now(),
                        'address_verification_status' => 'verified',
                    ])->save();
                }

                $this->activityLog->log($artisan, 'reviews.reply.address_marked_correct', $review, [
                    'job_id' => $job->id,
                    'user_location_id' => $job->user_location_id,
                    'address_correct' => true,
                ], $request);

                return;
            }

            $ticket = SupportTicket::query()->create([
                'user_id' => $job->customer_id,
                'category' => 'address_verification',
                'subject' => 'Address update requested by artisan',
                'body' => trim(implode("\n\n", array_filter([
                    'Your artisan reported that the saved address for this job is not correct.',
                    'Please open Saved Address and update it before the next visit.',
                    'Job ref: #'.$job->id,
                    'Artisan note: '.$data['message'],
                ]))),
            ]);

            NotificationTopicGate::notify(
                $job->customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new CustomerAddressUpdateRequestedNotification($job, $ticket)
            );

            $this->activityLog->log($artisan, 'reviews.reply.address_marked_incorrect', $review, [
                'job_id' => $job->id,
                'support_ticket_uuid' => $ticket->uuid,
                'address_correct' => false,
            ], $request);
        });

        return response()->success($review->fresh(), 'Reply saved.');
    }
}
