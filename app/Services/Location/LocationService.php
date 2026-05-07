<?php

namespace App\Services\Location;

use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use Illuminate\Support\Facades\Cache;

class LocationService
{
    private const TTL = 86400;

    private function cache()
    {
        try {
            if (config('cache.default') === 'redis') {
                return Cache::store('redis');
            }
        } catch (\Throwable) {
        }

        return Cache::store();
    }

    /**
     * @return list<array{id:int, name:string, code:string, phone_code:string}>
     */
    public function countries(): array
    {
        return $this->cache()->remember('locations:v2:countries', self::TTL, function () {
            return Country::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'code', 'phone_code'])
                ->map(fn (Country $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'code' => $c->code,
                    'phone_code' => $c->phone_code,
                ])
                ->all();
        });
    }

    /**
     * @return list<array{id:int, name:string, is_active:bool}>
     */
    public function states(?int $countryId): array
    {
        $key = 'locations:v2:states:'.($countryId ?? 'all');

        return $this->cache()->remember($key, self::TTL, function () use ($countryId) {
            $q = State::query()->orderByDesc('is_active')->orderBy('name');
            if ($countryId !== null) {
                $q->where('country_id', $countryId);
            }

            return $q->get(['id', 'name', 'is_active'])
                ->map(fn (State $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'is_active' => $s->is_active,
                ])
                ->all();
        });
    }

    /**
     * @return list<array{id:int, name:string, description:null|string, is_active:bool}>
     */
    public function lgas(?int $stateId): array
    {
        if ($stateId === null) {
            return [];
        }

        $key = 'locations:v2:lgas:'.$stateId;

        return $this->cache()->remember($key, self::TTL, function () use ($stateId) {
            return Lga::query()
                ->where('state_id', $stateId)
                ->orderBy('name')
                ->get(['id', 'name', 'description', 'is_active'])
                ->map(fn (Lga $l) => [
                    'id' => $l->id,
                    'name' => $l->name,
                    'description' => $l->description,
                    'is_active' => $l->is_active,
                ])
                ->all();
        });
    }
}
