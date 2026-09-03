<?php

namespace App\Http\Resources;

use App\Enums\JobStatus;
use App\Models\Conversation;
use App\Models\Job;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Artisan\ArtisanProfileOfferResolver;
use App\Services\Jobs\JobArtisanDurationResolver;
use App\Services\Jobs\JobLifecycle;
use App\Support\ApiUserFormatter;
use App\Support\Chat\ChatAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Job */
class JobResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cancellation = $this->resolveCancellationPayload();

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'title' => $this->title,
            'description' => $this->description,
            'publication_status' => $this->publication_status?->value,
            'assignment_mode' => $this->assignment_mode?->value,
            'customer_selects_artisan' => (bool) $this->customer_selects_artisan,
            'wants_recurring' => (bool) $this->wants_recurring,
            'recurring_plan_id' => $this->recurring_plan_id,
            'recurring_plan_uuid' => $this->whenLoaded('recurringPlan', fn () => $this->recurringPlan?->uuid),
            'recurring_occurrence_id' => $this->whenLoaded(
                'recurringOccurrence',
                fn () => $this->recurringOccurrence?->id,
            ),
            'status' => $this->status?->value,
            'suggested_price' => $this->suggested_price,
            'offered_price' => $this->offered_price,
            'agreed_price' => $this->agreed_price,
            'handshake_pending_price' => $this->handshake_pending_price,
            'handshake_status' => $this->handshake_status?->value,
            'handshake_updated_at' => $this->handshake_updated_at,
            'payment' => $this->whenLoaded('jobPayment', function () {
                $p = $this->jobPayment;
                if (! $p) {
                    return null;
                }

                return [
                    'payment_method' => $p->payment_method?->value,
                    'escrow_status' => $p->escrow_status?->value,
                    'deposit_held_kobo' => $p->deposit_held_kobo,
                    'booking_fee_kobo' => $p->booking_fee_kobo,
                    'booking_fee_waived' => (bool) $p->booking_fee_waived,
                ];
            }),
            'duration_hours' => $this->duration_hours,
            'expected_duration_hours' => $this->duration_hours,
            'artisan_duration_seconds' => app(JobArtisanDurationResolver::class)->artisanDurationSeconds($this->resource),
            'price_type' => $this->price_type,
            'scheduled_date' => $this->scheduled_date,
            'scheduled_time' => $this->scheduled_time,
            'scheduled_at' => $this->scheduled_at,
            'rescheduled_at' => $this->rescheduled_at,
            'reschedule_requested_at' => $this->reschedule_requested_at,
            'needs_reschedule_ack' => (bool) $this->needs_reschedule_ack,
            'lifecycle_phase' => JobLifecycle::lifecyclePhase($this->resource)->value,
            'fulfillment_signals' => JobLifecycle::fulfillmentSignals($this->resource),
            'follow_up_at' => $this->follow_up_at,
            'completed_at' => $this->completed_at,
            'cancellation' => $this->when(
                $cancellation !== null,
                $cancellation
            ),
            'service_category' => CatalogCategoryResource::make($this->whenLoaded('serviceCategory')),
            'service' => ServiceResource::make($this->whenLoaded('service')),
            'service_package' => ServicePackageResource::make($this->whenLoaded('servicePackage')),
            'location' => $this->whenLoaded('userLocation', function () {
                $loc = $this->userLocation;
                $loc->loadMissing(['state', 'lga']);

                return [
                    'id' => $loc->id,
                    'label' => $loc->label,
                    'street_address' => $loc->street_address,
                    'area' => $loc->area,
                    'state' => $loc->state ? ['id' => $loc->state->id, 'name' => $loc->state->name] : null,
                    'lga' => $loc->lga ? ['id' => $loc->lga->id, 'name' => $loc->lga->name] : null,
                    'state_id' => $loc->state_id,
                    'lga_id' => $loc->lga_id,
                ];
            }),
            'country_id' => $this->country_id,
            'state_id' => $this->state_id,
            'lga_id' => $this->lga_id,
            'area' => $this->area,
            'street_address' => $this->street_address,
            'user_location_id' => $this->user_location_id,
            'target_artisan_id' => $this->target_artisan_id,
            'customer_id' => $this->customer_id,
            'has_issue_report' => $this->when(
                $request->user() instanceof User && (int) $request->user()->id === (int) $this->customer_id,
                fn () => $this->issueReports()
                    ->where('user_id', $request->user()->id)
                    ->exists(),
            ),
            'customer' => $this->whenLoaded('customer', function () use ($request) {
                $phone = $this->customer->phone;
                $viewer = $request->user();
                if ($viewer instanceof User
                    && $this->artisan_id !== null
                    && (int) $viewer->id === (int) $this->artisan_id
                    && (int) $viewer->id !== (int) $this->customer->id) {
                    $prefs = UserSetting::mergedPreferencesForUser((int) $this->customer->id);
                    if (($prefs['reveal_phone_to_assigned_artisan'] ?? false) === false) {
                        $phone = null;
                    }
                }

                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                    'avatar' => ApiUserFormatter::publicAvatarUrl($this->customer->avatar),
                    'phone' => $phone,
                ];
            }),
            'artisan_id' => $this->artisan_id,
            'artisan' => $this->resolveArtisanPayload(),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->url(),
                'sort_order' => $m->sort_order,
            ])),
            'dispatches' => $this->whenLoaded('dispatches', function () {
                return $this->dispatches
                    ->sortByDesc(fn ($d) => $d->updated_at?->getTimestamp() ?? 0)
                    ->values()
                    ->map(function ($d) {
                    $row = [
                        'id' => $d->id,
                        'artisan_id' => $d->artisan_id,
                        'status' => $d->status->value,
                        'offered_price' => $d->offered_price,
                        'offer_note' => $d->offer_note,
                        'offer_duration_hours' => $d->offer_duration_hours,
                        'offered_at' => $d->offered_at?->toIso8601String(),
                        'updated_at' => $d->updated_at?->toIso8601String(),
                        'handshake_pending_price' => $d->handshake_pending_price,
                        'handshake_status' => $d->handshake_status?->value,
                        'handshake_updated_at' => $d->handshake_updated_at?->toIso8601String(),
                        'price_agreed_at' => $d->price_agreed_at?->toIso8601String(),
                    ];
                    if ($d->relationLoaded('artisan') && $d->artisan) {
                        $profile = $d->artisan->relationLoaded('artisanProfile') ? $d->artisan->artisanProfile : null;
                        $profileOffer = null;
                        if ($profile !== null) {
                            $profileOffer = app(ArtisanProfileOfferResolver::class)->resolveForJob($profile, $this->resource);
                        }
                        $row['artisan'] = [
                            'id' => $d->artisan->id,
                            'username' => $d->artisan->username,
                            'artisan_profile_id' => $profile?->id,
                            'name' => $d->artisan->name,
                            'avatar' => $profile?->displayAvatarUrl()
                                ?? ApiUserFormatter::publicAvatarUrl($d->artisan->avatar),
                            'tier' => $profile?->tier,
                            'average_rating' => $profile?->average_rating,
                            'total_jobs' => $profile?->total_jobs,
                            'total_reviews' => $profile?->total_reviews,
                            'years_experience' => $profile?->years_experience,
                            'profile_offer' => $profileOffer,
                            'base_lga_name' => $profile?->relationLoaded('baseLga') ? $profile->baseLga?->name : null,
                            'base_state_name' => $profile?->relationLoaded('baseState') ? $profile->baseState?->name : null,
                        ];
                    } else {
                        $row['artisan'] = null;
                    }

                    return $row;
                });
            }),
            'timeline' => JobEventResource::collection($this->whenLoaded('events')),
            'review' => $this->whenLoaded('review', fn () => [
                'rating' => $this->review->rating,
                'comment' => $this->review->comment,
                'created_at' => $this->review->created_at,
                'can_edit' => $this->review->created_at->greaterThan(now()->subDays(3)),
            ]),
            ...$this->resolveChatPayload($request),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveArtisanPayload(): ?array
    {
        $artisan = null;
        if ($this->relationLoaded('artisan') && $this->artisan) {
            $artisan = $this->artisan;
        } elseif ($this->recurring_plan_id !== null
            && $this->relationLoaded('recurringPlan')
            && $this->recurringPlan?->relationLoaded('preferredArtisan')
            && $this->recurringPlan->preferredArtisan) {
            $artisan = $this->recurringPlan->preferredArtisan;
        }

        if (! $artisan) {
            return null;
        }

        $profile = $artisan->relationLoaded('artisanProfile')
            ? $artisan->artisanProfile
            : null;

        return [
            'id' => $artisan->id,
            'username' => $artisan->username,
            'name' => $artisan->name,
            'avatar' => $profile?->displayAvatarUrl()
                ?? ApiUserFormatter::publicAvatarUrl($artisan->avatar),
            'phone' => $artisan->phone,
            'whatsapp_number' => $profile?->whatsapp_number,
            'tier' => $profile?->tier,
            'average_rating' => $profile?->average_rating,
            'total_reviews' => $profile?->total_reviews,
        ];
    }

    /**
     * @return array{conversation_uuid: string|null, chat_unread_count: int, chat_available: bool}
     */
    private function resolveChatPayload(Request $request): array
    {
        $chatAvailable = ChatAvailability::jobAllowsChat($this->resource);

        if (! $this->relationLoaded('conversation')) {
            return [
                'conversation_uuid' => null,
                'chat_unread_count' => 0,
                'chat_available' => $chatAvailable,
            ];
        }

        $conversation = $this->conversation;
        if (! $conversation instanceof Conversation) {
            return [
                'conversation_uuid' => null,
                'chat_unread_count' => 0,
                'chat_available' => $chatAvailable,
            ];
        }

        $viewer = $request->user();
        $viewerId = $viewer instanceof User ? (int) $viewer->id : 0;

        return [
            'conversation_uuid' => $conversation->uuid,
            'chat_unread_count' => $conversation->unreadForUser($viewerId),
            'chat_available' => $chatAvailable,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCancellationPayload(): ?array
    {
        if ($this->relationLoaded('cancellation') && $this->cancellation) {
            $c = $this->cancellation;

            return [
                'cancelled_at' => $c->cancelled_at,
                'party' => $c->cancellation_party?->value,
                'reason_code' => $c->cancellation_reason_code?->value,
                'note' => $c->cancellation_note,
            ];
        }

        if ($this->cancelled_at || $this->cancellation_reason_code) {
            return [
                'cancelled_at' => $this->cancelled_at,
                'party' => $this->cancellation_party?->value,
                'reason_code' => $this->cancellation_reason_code?->value,
                'note' => $this->cancellation_note,
            ];
        }

        if ($this->status === JobStatus::Cancelled) {
            return [
                'cancelled_at' => $this->cancelled_at,
                'party' => $this->cancellation_party?->value,
                'reason_code' => $this->cancellation_reason_code?->value,
                'note' => $this->cancellation_note,
            ];
        }

        return null;
    }
}
