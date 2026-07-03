<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Models\User;
use App\Support\ApiUserFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Conversation */
class ConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $userId = $user instanceof User ? (int) $user->id : 0;

        $counterparty = (int) $this->customer_id === $userId
            ? $this->whenLoaded('artisan', fn () => $this->artisan)
            : $this->whenLoaded('customer', fn () => $this->customer);

        $status = $this->status instanceof ConversationStatus
            ? $this->status
            : ConversationStatus::from((string) $this->status);

        return [
            'uuid' => $this->uuid,
            'status' => $status->value,
            'is_closed' => in_array($status, [ConversationStatus::Closed, ConversationStatus::Archived], true),
            'job_uuid' => $this->whenLoaded('job', fn () => $this->job?->uuid),
            'job_title' => $this->whenLoaded('job', fn () => $this->job?->title),
            'recurring_occurrence_id' => $this->recurring_occurrence_id,
            'is_recurring' => $this->recurring_occurrence_id !== null,
            'recurring_plan_uuid' => $this->whenLoaded('job', fn () => $this->job?->recurringPlan?->uuid),
            'counterparty_name' => $counterparty?->name,
            'counterparty_avatar' => $counterparty instanceof User
                ? ApiUserFormatter::publicAvatarUrl($counterparty->avatar)
                : null,
            'unread_count' => $this->unreadForUser($userId),
            'last_message_at' => $this->last_message_at,
            'closed_at' => $this->closed_at,
        ];
    }
}
