<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\UserLocation;
use App\Notifications\AddressVerificationNeedsReviewNotification;
use App\Services\Audit\AuditService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class AdminAddressVerificationService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /** All saved user locations where address is not verified yet. */
    private function unverifiedAddressesQuery(): Builder
    {
        return UserLocation::query()
            ->where('address_verified', false)
            ->where(function (Builder $query): void {
                $query->whereNull('address_verification_status')
                    ->orWhere('address_verification_status', '!=', 'need_review');
            });
    }

    private function needReviewAddressesQuery(): Builder
    {
        return UserLocation::query()
            ->where('address_verified', false)
            ->where('address_verification_status', 'need_review');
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

    /**
     * @return LengthAwarePaginator<int, UserLocation>
     */
    public function paginateNeedReview(int $perPage = 25): LengthAwarePaginator
    {
        $perPage = max(5, min(100, $perPage));

        return $this->needReviewAddressesQuery()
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

    public function paginateVerified(int $perPage = 25): LengthAwarePaginator
    {
        $perPage = max(5, min(100, $perPage));

        return UserLocation::query()
            ->where('address_verified', true)
            ->with([
                'user:id,name,phone,email,user_type',
                'state:id,name',
                'lga:id,name',
                'country:id,name',
                'addressManualVerifiedByAdmin:id,name',
            ])
            ->orderByDesc('address_verified_at')
            ->orderByDesc('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function applyManualDecision(UserLocation $location, Admin $admin, bool $decision, ?string $note = null): UserLocation
    {
        if ($decision && $location->address_verified) {
            return $location;
        }

        return DB::transaction(function () use ($location, $admin, $decision, $note): UserLocation {
            $baseNote = trim((string) $note);
            $autoNote = sprintf(
                '[%s] %s by %s',
                now()->toDateTimeString(),
                $decision ? 'Address marked correct (YES)' : 'Address marked incorrect (NO)',
                $admin->name ?? ('Admin #'.$admin->id),
            );
            $finalNote = $baseNote !== '' ? ($autoNote.' | '.$baseNote) : $autoNote;

            if ($decision) {
                $location->forceFill([
                    'address_verified' => true,
                    'address_verified_at' => now(),
                    'address_verification_status' => 'verified',
                    'address_manual_verified_at' => now(),
                    'address_manual_verified_by_admin_id' => $admin->id,
                    'address_manual_verification_note' => $finalNote,
                ])->save();
            } else {
                $location->forceFill([
                    'address_verified' => false,
                    'address_verified_at' => null,
                    'address_verification_status' => 'need_review',
                    'address_manual_verified_at' => now(),
                    'address_manual_verified_by_admin_id' => $admin->id,
                    'address_manual_verification_note' => $finalNote,
                ])->save();
            }

            $this->audit->log(
                action: $decision ? 'user_location.address_verified_manual' : 'user_location.address_rejected_manual',
                auditable: $location,
                actor: $admin,
                metadata: [
                    'user_id' => $location->user_id,
                    'user_location_id' => $location->id,
                    'decision' => $decision ? 'yes' : 'no',
                    'note' => $finalNote,
                ],
            );

            if (! $decision) {
                $user = $location->user()->first();
                if ($user !== null) {
                    PersistInboxThenPushNotifier::send(
                        $user,
                        new AddressVerificationNeedsReviewNotification(
                            'Your saved address needs a review. Please update it so we can continue verification.'
                        ),
                    );
                }
            }

            return $location->fresh() ?? $location;
        });
    }
}
