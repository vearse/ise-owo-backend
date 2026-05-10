<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\UserLocation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class AdminAddressVerificationService
{
    /** All saved user locations where address is not verified yet. */
    private function unverifiedAddressesQuery(): Builder
    {
        return UserLocation::query()->where('address_verified', false);
    }

    public function totalUnverifiedAddressesCount(): int
    {
        return (clone $this->unverifiedAddressesQuery())->count();
    }

    /**
     * @return LengthAwarePaginator<int, UserLocation>
     */
    public function paginatePending(int $perPage = 25): LengthAwarePaginator
    {
        $perPage = max(5, min(100, $perPage));

        return $this->unverifiedAddressesQuery()
            ->with([
                'user:id,name,phone,email,user_type',
                'state:id,name',
                'lga:id,name',
                'country:id,name',
            ])
            ->orderByDesc('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function verifyManual(UserLocation $location, Admin $admin, string $note): UserLocation
    {
        if ($location->address_verified) {
            return $location;
        }

        return DB::transaction(function () use ($location, $admin, $note): UserLocation {
            $location->forceFill([
                'address_verified' => true,
                'address_verified_at' => now(),
                'address_verification_status' => 'verified',
                'address_manual_verified_at' => now(),
                'address_manual_verified_by_admin_id' => $admin->id,
                'address_manual_verification_note' => $note,
            ])->save();

            activity()
                ->causedBy($admin)
                ->performedOn($location)
                ->withProperties([
                    'user_id' => $location->user_id,
                    'user_location_id' => $location->id,
                    'note' => $note,
                ])
                ->log('user_location.address_verified_manual');

            return $location->fresh() ?? $location;
        });
    }
}
