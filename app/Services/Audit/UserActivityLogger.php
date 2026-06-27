<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class UserActivityLogger
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function log(
        User $user,
        string $action,
        ?Model $subject = null,
        ?array $metadata = null,
        ?Request $request = null,
    ): void {
        $this->audit->log(
            action: $action,
            auditable: $subject,
            actor: $user,
            metadata: $metadata,
        );

        if ($request !== null) {
            $request->attributes->set('activity_logged', true);
        }
    }
}
