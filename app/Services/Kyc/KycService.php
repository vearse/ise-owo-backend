<?php

namespace App\Services\Kyc;

use App\Contracts\Identity\AddressVerificationDriverInterface;
use App\Contracts\Identity\IdentityVerificationDriverInterface;
use App\DTOs\Artisan\NinVerificationDTO;
use App\Models\User;
use App\Models\UserKyc;
use App\Models\UserLocation;
use App\Services\Artisan\CloudinaryUploadService;
use Illuminate\Http\UploadedFile;

class KycService
{
    public function __construct(
        private IdentityVerificationDriverInterface $identity,
        private AddressVerificationDriverInterface $address,
        private CloudinaryUploadService $cloudinary,
    ) {}

    public function status(User $user): array
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        return [
            'nin_status' => $kyc->nin_status,
            'nin_verified' => $kyc->nin_verified,
            'kyc_status' => $kyc->kyc_status,
            'face_verified' => $kyc->face_verified,
            'alt_id_verified' => $kyc->alt_id_verified,
            'identity_driver' => config('identity.driver'),
            'address_verification_driver' => config('identity.address_driver'),
        ];
    }

    public function verifyNin(User $user, string $nin): NinVerificationDTO
    {
        $profile = $user->artisanProfile ?? $user->artisanProfile()->create(['profile_status' => 'incomplete']);

        return $this->identity->verifyNin($user, $profile, $nin);
    }

    /** Store NIN for review without calling an external provider (stub / MVP). */
    public function saveNinStub(User $user, string $nin): UserKyc
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        $kyc->forceFill([
            'nin' => $nin,
            'nin_status' => 'pending',
            'nin_verified' => false,
        ])->save();

        return $kyc->fresh();
    }

    /**
     * @return array{reference_id: string, status: string, user_location: UserLocation}
     */
    public function submitAddressVerification(User $user, int $userLocationId): array
    {
        $location = UserLocation::query()
            ->where('user_id', $user->id)
            ->with(['state', 'lga'])
            ->findOrFail($userLocationId);

        $dto = $this->address->submit($user, $location);

        $location->forceFill([
            'address_verification_reference_id' => $dto->referenceId,
            'address_verification_status' => $dto->status,
            'address_verified' => false,
            'address_verified_at' => null,
            'address_verification_payload' => $dto->rawResponse,
        ])->save();

        return [
            'reference_id' => $dto->referenceId,
            'status' => $dto->status,
            'user_location' => $location->fresh(['state', 'lga', 'country']),
        ];
    }

    public function syncAddressVerification(User $user, int $userLocationId): UserLocation
    {
        $location = UserLocation::query()
            ->where('user_id', $user->id)
            ->findOrFail($userLocationId);

        $ref = $location->address_verification_reference_id;
        if ($ref === null || $ref === '') {
            throw new \InvalidArgumentException('No address verification request for this location.');
        }

        $fetch = $this->address->fetch($ref);

        $location->forceFill([
            'address_verification_status' => $fetch->status,
            'address_verified' => $fetch->verified,
            'address_verified_at' => $fetch->verified ? now() : $location->address_verified_at,
            'address_verification_payload' => $fetch->rawResponse,
        ])->save();

        return $location->fresh(['state', 'lga', 'country']);
    }

    /**
     * @param  array{alt_id_type: string, alt_id_number: string}  $data
     */
    public function uploadAltId(User $user, UploadedFile $file, array $data): UserKyc
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);
        $upload = $this->cloudinary->uploadCertification($file);

        $kyc->forceFill([
            'alt_id_type' => $data['alt_id_type'],
            'alt_id_number' => $data['alt_id_number'],
            'alt_id_photo' => $upload['url'],
            'alt_id_verified' => false,
        ])->save();

        return $kyc->fresh();
    }

    public function uploadFacePhoto(User $user, UploadedFile $file): UserKyc
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);
        $upload = $this->cloudinary->uploadCertification($file);

        $kyc->forceFill([
            'face_photo' => $upload['url'],
            'face_verified' => false,
        ])->save();

        return $kyc->fresh();
    }
}
