<?php

namespace App\Services\Kyc;

use App\Models\User;
use App\Models\UserKyc;
use App\Services\Artisan\QoreIdService;
use App\Services\Artisan\CloudinaryUploadService;

class KycService
{
    public function __construct(
        private QoreIdService $qoreId,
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
        ];
    }

    public function verifyNin(User $user, string $nin): \App\DTOs\Artisan\NinVerificationDTO
    {
        $profile = $user->artisanProfile ?? $user->artisanProfile()->create(['profile_status' => 'incomplete']);

        return $this->qoreId->verifyNin($user, $profile, $nin);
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
     * @param  array{alt_id_type: string, alt_id_number: string}  $data
     */
    public function uploadAltId(User $user, \Illuminate\Http\UploadedFile $file, array $data): UserKyc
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

    public function uploadFacePhoto(User $user, \Illuminate\Http\UploadedFile $file): UserKyc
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
