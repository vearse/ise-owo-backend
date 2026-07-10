<?php

namespace App\Services\Payments;

use App\Models\PaymentAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class PaymentAuditLogger
{
    public function log(string $action, ?Model $subject = null, ?int $actorId = null, array $payload = []): PaymentAuditLog
    {
        return PaymentAuditLog::query()->create([
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'actor_id' => $actorId,
            'payload' => $payload ?: null,
            'payload_hash' => $payload ? hash('sha256', json_encode($payload)) : null,
        ]);
    }
}
