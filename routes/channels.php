<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{uuid}', function (User $user, string $uuid): bool {
    $conversation = Conversation::query()->where('uuid', $uuid)->first();

    return $conversation instanceof Conversation
        && $conversation->isParticipant((int) $user->id);
}, ['guards' => ['api']]);
