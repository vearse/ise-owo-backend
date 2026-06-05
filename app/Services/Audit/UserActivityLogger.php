<?php

namespace App\Services\Audit;

use App\Enums\UserType;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class UserActivityLogger
{
    public function log(
        User $user,
        string $action,
        ?Model $subject = null,
        ?array $metadata = null,
        ?Request $request = null,
    ): void {
        $actorType = match ($user->user_type) {
            UserType::Artisan => 'artisan',
            UserType::User => 'customer',
            default => 'user',
        };

        UserActivityLog::query()->create([
            'user_id' => $user->id,
            'actor_type' => $actorType,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);

        if ($request !== null) {
            $request->attributes->set('activity_logged', true);
        }
    }
}
