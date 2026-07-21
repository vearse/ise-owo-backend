<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\PreBookingInquiryStatus;
use App\Models\PreBookingInquiry;
use App\Models\User;
use App\Support\ApiUserFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PreBookingInquiry */
class PreBookingInquiryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $userId = $user instanceof User ? (int) $user->id : 0;

        $status = $this->status instanceof PreBookingInquiryStatus
            ? $this->status
            : PreBookingInquiryStatus::from((string) $this->status);

        $counterparty = (int) $this->customer_id === $userId
            ? $this->whenLoaded('artisan', fn () => $this->artisan)
            : $this->whenLoaded('customer', fn () => $this->customer);

        $max = (int) config('pre_booking_chat.max_customer_exchanges', 3);
        $remaining = max(0, $max - (int) $this->customer_exchange_count);

        $unread = 0;
        if ($this->relationLoaded('conversation') && $this->conversation) {
            $unread = $this->conversation->unreadForUser($userId);
        }

        return [
            'uuid' => $this->uuid,
            'status' => $status->value,
            'customer_exchange_count' => (int) $this->customer_exchange_count,
            'artisan_reply_count' => (int) $this->artisan_reply_count,
            'max_customer_exchanges' => $max,
            'remaining_customer_exchanges' => $remaining,
            'customer_area' => $this->customer_area,
            'service_id' => $this->service_id,
            'service_name' => $this->whenLoaded('service', fn () => $this->service?->name),
            'service_category_id' => $this->service_category_id,
            'service_category_name' => $this->whenLoaded('serviceCategory', fn () => $this->serviceCategory?->name),
            'conversation_uuid' => $this->whenLoaded('conversation', fn () => $this->conversation?->uuid),
            'converted_job_uuid' => $this->whenLoaded('convertedJob', fn () => $this->convertedJob?->uuid),
            'counterparty_name' => $counterparty?->name,
            'counterparty_username' => $counterparty?->username,
            'counterparty_avatar' => $counterparty instanceof User
                ? ApiUserFormatter::publicAvatarUrl($counterparty->avatar)
                : null,
            'unread_count' => $unread,
            'last_activity_at' => $this->last_activity_at,
            'expires_at' => $this->expires_at,
            'created_at' => $this->created_at,
            'can_customer_send' => $status === PreBookingInquiryStatus::Active && $remaining > 0,
            'book_required' => $status === PreBookingInquiryStatus::Exhausted
                || ($status === PreBookingInquiryStatus::Active && $remaining === 0),
        ];
    }
}
