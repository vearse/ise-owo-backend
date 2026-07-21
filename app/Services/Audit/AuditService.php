<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Support\Auth\DeviceRequestParser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class AuditService
{
    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>|null  $metadata
     */
    public function log(
        string $action,
        ?Model $auditable = null,
        ?Authenticatable $actor = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
    ): AuditLog {
        $actor ??= $this->request->user();

        return AuditLog::query()->create([
            'actor_type' => $actor ? $actor::class : null,
            'actor_id' => $actor?->getAuthIdentifier(),
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => AuditRedactor::redact($oldValues),
            'new_values' => AuditRedactor::redact($newValues),
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'metadata' => $this->mergeClientMetadata($metadata),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function logAuth(
        string $action,
        Authenticatable&Model $actor,
        ?array $metadata = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_type' => $actor::class,
            'actor_id' => $actor->getKey(),
            'action' => $action,
            'auditable_type' => $actor::class,
            'auditable_id' => $actor->getKey(),
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'metadata' => $this->mergeClientMetadata($metadata),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function logSystem(
        string $action,
        ?Model $auditable = null,
        ?array $metadata = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'metadata' => $this->mergeClientMetadata($metadata),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, mixed>|null
     */
    private function mergeClientMetadata(?array $metadata): ?array
    {
        $client = DeviceRequestParser::auditMetadataFromRequest($this->request);
        if ($client === [] && ($metadata === null || $metadata === [])) {
            return $metadata;
        }

        return array_merge($client, $metadata ?? []);
    }
}
