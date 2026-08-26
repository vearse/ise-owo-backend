<?php

namespace App\Services\Jobs;

use App\Enums\JobEventName;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobEvent;
use App\Models\User;
use Illuminate\Http\Request;

class JobEventLogger
{
    private const META_ALLOW = [
        'assignment_mode',
        'dispatch_id',
        'artisan_id',
        'pool_size',
        'reason_code',
        'admin_id',
        'previous_offered_price',
        'offered_price',
        'previous_duration_hours',
        'duration_hours',
        'negotiation_note',
    ];

    public function log(
        Job $job,
        JobEventName $name,
        ?User $actor,
        ?JobStatus $fromStatus = null,
        ?JobStatus $toStatus = null,
        array $metadata = [],
        ?Request $request = null,
    ): JobEvent {
        $request ??= request();

        return JobEvent::query()->create([
            'job_id' => $job->id,
            'event' => $name->value,
            'from_status' => $fromStatus?->value,
            'to_status' => $toStatus?->value,
            'actor_id' => $actor?->id,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 512) : null,
            'metadata' => $this->filterMetadata($metadata),
        ]);
    }

    private function filterMetadata(array $metadata): array
    {
        return array_intersect_key($metadata, array_flip(self::META_ALLOW));
    }
}
