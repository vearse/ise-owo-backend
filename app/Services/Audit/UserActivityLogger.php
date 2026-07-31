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
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        if ($oldValues === null && $newValues === null && $metadata !== null && $this->isCreateLikeAction($action)) {
            $newValues = $metadata;
            $metadata = null;
        }

        $this->audit->log(
            action: $action,
            auditable: $subject,
            actor: $user,
            oldValues: $oldValues,
            newValues: $newValues,
            metadata: $metadata,
        );

        if ($request !== null) {
            $request->attributes->set('activity_logged', true);
        }
    }

    private function isCreateLikeAction(string $action): bool
    {
        return (bool) preg_match(
            '/\.(created|published|registered|submitted|uploaded|started|sent|approved|verified|posted|booked)$/',
            $action,
        );
    }
}
