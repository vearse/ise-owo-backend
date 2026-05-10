<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\UserLocation;
use App\Services\Location\GoogleMapsGeocodingService;
use Illuminate\Support\Facades\DB;

class UserLocationService
{
    public function __construct(
        private GoogleMapsGeocodingService $geocoding,
    ) {}

    /** @var list<string> */
    private const STRIP_FROM_CLIENT = [
        'latitude',
        'longitude',
        'place_id',
        'map_provider',
        'location_accuracy_meters',
    ];

    public function create(User $user, array $data): UserLocation
    {
        return DB::transaction(function () use ($user, $data): UserLocation {
            $data = $this->withoutClientMapFields($data);

            if (! empty($data['is_default'])) {
                UserLocation::query()->where('user_id', $user->id)->update(['is_default' => false]);
            }

            $location = UserLocation::query()->create(array_merge($data, ['user_id' => $user->id]));
            $this->geocoding->enrichIfConfigured($location);

            return $location->fresh(['state', 'lga', 'country']) ?? $location;
        });
    }

    public function update(UserLocation $location, array $data): UserLocation
    {
        return DB::transaction(function () use ($location, $data): UserLocation {
            $data = $this->withoutClientMapFields($data);

            if (! empty($data['is_default'])) {
                UserLocation::query()->where('user_id', $location->user_id)->update(['is_default' => false]);
            }

            $location->update($data);
            $location->refresh();
            $this->geocoding->enrichIfConfigured($location);

            return $location->fresh(['state', 'lga', 'country']) ?? $location;
        });
    }

    public function delete(User $user, UserLocation $location): void
    {
        if ($location->user_id !== $user->id) {
            abort(403);
        }

        $location->delete();
    }

    public function setDefault(User $user, UserLocation $location): void
    {
        if ($location->user_id !== $user->id) {
            abort(403);
        }

        DB::transaction(function () use ($user, $location): void {
            UserLocation::query()->where('user_id', $user->id)->update(['is_default' => false]);
            $location->update(['is_default' => true]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withoutClientMapFields(array $data): array
    {
        foreach (self::STRIP_FROM_CLIENT as $key) {
            unset($data[$key]);
        }

        return $data;
    }
}
