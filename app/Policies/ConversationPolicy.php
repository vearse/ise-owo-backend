<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Models\User;
use App\Support\Chat\ChatAvailability;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->isParticipant((int) $user->id);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        if (! $conversation->isParticipant((int) $user->id)) {
            return false;
        }

        $status = $conversation->status instanceof ConversationStatus
            ? $conversation->status
            : ConversationStatus::from((string) $conversation->status);

        if ($status !== ConversationStatus::Active) {
            return false;
        }

        $job = $conversation->job;
        if ($job === null) {
            return false;
        }

        return ChatAvailability::jobAllowsChat($job);
    }

    public function read(User $user, Conversation $conversation): bool
    {
        return $conversation->isParticipant((int) $user->id);
    }
}
