<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Service;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminMarketplaceCoverageController extends Controller
{
    public function show(): JsonResponse
    {
        $country = Country::query()->where('is_active', true)->orderBy('sort_order')->first();
        if (! $country) {
            return response()->notFound('No active marketplace country.');
        }

        $states = State::query()
            ->where('country_id', $country->id)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active', 'marketplace_serviced']);

        return response()->success([
            'country' => [
                'id' => $country->id,
                'name' => $country->name,
                'code' => $country->code,
                'is_active' => $country->is_active,
            ],
            'states' => $states,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'states' => ['required', 'array'],
            'states.*.id' => ['required', 'integer', 'exists:states,id'],
            'states.*.marketplace_serviced' => ['required', 'boolean'],
        ]);

        foreach ($data['states'] as $row) {
            State::query()->whereKey($row['id'])->update([
                'marketplace_serviced' => (bool) $row['marketplace_serviced'],
            ]);
        }

        return $this->show();
    }
}
