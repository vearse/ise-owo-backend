<?php

declare(strict_types=1);

namespace App\Services\Audit;

use Illuminate\Database\Eloquent\Model;

final class AuditDiff
{
    /**
     * @return array{old: array<string, mixed>, new: array<string, mixed>}
     */
    public static function fromModel(Model $model): array
    {
        $changes = $model->getChanges();
        unset($changes['updated_at']);

        if ($changes === []) {
            return ['old' => [], 'new' => []];
        }

        $old = [];
        $new = [];

        foreach ($changes as $key => $value) {
            $old[$key] = $model->getOriginal($key);
            $new[$key] = $value;
        }

        return ['old' => $old, 'new' => $new];
    }
}
