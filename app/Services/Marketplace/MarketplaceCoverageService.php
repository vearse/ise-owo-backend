<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Models\Lga;
use App\Models\State;
use Illuminate\Validation\ValidationException;

final class MarketplaceCoverageService
{
    public function assertStateServiced(?int $stateId): void
    {
        if ($stateId === null) {
            throw ValidationException::withMessages([
                'location' => [trans('A valid state is required.')],
            ]);
        }

        $state = State::query()->find($stateId);
        if ($state === null || ! $state->is_active) {
            throw ValidationException::withMessages([
                'location' => [trans('Selected state is not available.')],
            ]);
        }

        if (! ($state->marketplace_serviced ?? true)) {
            throw ValidationException::withMessages([
                'location' => [trans('The marketplace does not operate in this state yet.')],
            ]);
        }
    }

    public function assertBaseLgaInServicedState(?int $lgaId): void
    {
        if ($lgaId === null) {
            return;
        }

        $lga = Lga::query()->with('state')->find($lgaId);
        if ($lga === null || $lga->state === null) {
            throw ValidationException::withMessages([
                'coverage' => [trans('Invalid base location.')],
            ]);
        }

        $this->assertStateServiced($lga->state_id);
    }
}
