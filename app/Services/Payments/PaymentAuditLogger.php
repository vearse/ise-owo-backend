<?php

namespace App\Services\Payments;

use App\Models\Admin;
use App\Models\PaymentAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PaymentAuditLogger
{
    public function log(
        string $action,
        ?Model $subject = null,
        User|Admin|null $actor = null,
        array $payload = [],
    ): PaymentAuditLog {
        return PaymentAuditLog::query()->create([
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'user_actor_id' => $actor instanceof User ? $actor->id : null,
            'admin_actor_id' => $actor instanceof Admin ? $actor->id : null,
            'payload' => $payload ?: null,
            'payload_hash' => $payload ? hash('sha256', json_encode($payload)) : null,
        ]);
    }
}
