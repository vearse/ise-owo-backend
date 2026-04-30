<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Support\Facades\DB;

class UserLocationService
{
    public function create(User $user, array $data): UserLocation
    {
        return DB::transaction(function () use ($user, $data): UserLocation {
            if (! empty($data['is_default'])) {
                UserLocation::query()->where('user_id', $user->id)->update(['is_default' => false]);
            }

            return UserLocation::query()->create(array_merge($data, ['user_id' => $user->id]));
        });
    }

    public function update(UserLocation $location, array $data): UserLocation
    {
        return DB::transaction(function () use ($location, $data): UserLocation {
            if (! empty($data['is_default'])) {
                UserLocation::query()->where('user_id', $location->user_id)->update(['is_default' => false]);
            }

            $location->update($data);

            return $location->fresh();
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
}
