<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\V1\Admin\AdminMarketplaceCoverageController;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MarketplaceCoverageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/MarketplaceCoverage/Index', ['payload' => $this->buildPayload()]);
    }

    /** @see AdminMarketplaceCoverageController::update */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'states' => ['required', 'array'],
            'states.*.id' => ['required', 'integer', 'exists:states,id'],
            'states.*.is_active' => ['required', 'boolean'],
        ]);

        foreach ($data['states'] as $row) {
            State::query()->whereKey($row['id'])->update([
                'is_active' => (bool) $row['is_active'],
            ]);
        }

        return redirect()->back()->with('success', 'Marketplace coverage updated.');
    }

    /** @return array{country?: array{id:int,name:string,code:string,is_active:bool}|null, states: array<int, array{id:int,name:string,code:string,is_active:bool}>, missingCountry:bool} */
    private function buildPayload(): array
    {
        $country = Country::query()->where('is_active', true)->orderBy('sort_order')->first();

        if (! $country) {
            return [
                'country' => null,
                'states' => [],
                'missingCountry' => true,
            ];
        }

        $states = State::query()
            ->where('country_id', $country->id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);

        return [
            'missingCountry' => false,
            'country' => [
                'id' => $country->id,
                'name' => $country->name,
                'code' => $country->code,
                'is_active' => (bool) $country->is_active,
            ],
            'states' => $states->map(fn (State $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code,
                'is_active' => (bool) $s->is_active,
            ])->values()->all(),
        ];
    }
}
