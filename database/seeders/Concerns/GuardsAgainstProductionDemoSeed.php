<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

trait GuardsAgainstProductionDemoSeed
{
    protected function abortIfProductionDemoSeedDisabled(): bool
    {
        if (! app()->environment('production')) {
            return false;
        }

        if (filter_var(env('ALLOW_DEMO_SEEDERS', false), FILTER_VALIDATE_BOOL)) {
            return false;
        }

        if ($this->command !== null) {
            $this->command->error(static::class.' is disabled in production. Set ALLOW_DEMO_SEEDERS=true to override intentionally.');
        }

        return true;
    }
}
