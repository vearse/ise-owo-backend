<?php

namespace App\Services\Identity\Dojah;

use App\Contracts\Identity\IdentityVerificationDriverInterface;
use App\DTOs\Artisan\NinVerificationDTO;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\UserKyc;
use App\Services\Audit\AuditService;
use App\Support\Identity\NinGenderExtractor;
use App\Support\Identity\NinNameMatch;
use App\Support\Identity\NinVerificationUserMessage;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class DojahIdentityDriver implements IdentityVerificationDriverInterface
{
    public function __construct(
        private DojahHttp $http,
        private AuditService $audit,
    ) {}

    public function verifyNin(User $user, ArtisanProfile $profile, string $nin): NinVerificationDTO
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        $appId = (string) config('services.dojah.app_id', '');
        $secret = (string) config('services.dojah.secret', '');

        if ($appId === '' || $secret === '') {
            Log::warning('Dojah AppId/secret not configured; NIN left pending.');

            $kyc->forceFill([
                'nin' => $nin,
                'nin_status' => 'pending',
                'nin_failure_reason' => 'Dojah is not configured on the server.',
            ])->save();

            return new NinVerificationDTO(
                success: false,
                ninVerificationStatus: 'pending',
                message: NinVerificationUserMessage::pendingUnavailable(),
                rawResponse: null,
            );
        }

        $response = $this->http->client()->get('/api/v1/kyc/nin', [
            'nin' => $nin,
        ]);

        $json = $response->json();
        if (! is_array($json)) {
            $json = [];
        }

        if (! $response->successful()) {
            $providerMsg = (string) (Arr::get($json, 'message', $response->body() ?: 'Dojah request failed'));
            $msg = NinVerificationUserMessage::failure($json, $providerMsg);

            $kyc->forceFill([
                'nin' => $nin,
                'nin_status' => 'failed',
                'nin_failure_reason' => $providerMsg,
                'identity_provider_response' => $json !== [] ? $json : null,
            ])->save();

            return new NinVerificationDTO(
                success: false,
                ninVerificationStatus: 'failed',
                message: $msg,
                rawResponse: $json !== [] ? $json : null,
            );
        }

        return $this->applyEntity($user, $kyc, $profile, $nin, $json);
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function applyEntity(User $user, UserKyc $kyc, ArtisanProfile $profile, string $nin, array $json): NinVerificationDTO
    {
        $entity = $json['entity'] ?? $json;
        if (! is_array($entity)) {
            $entity = [];
        }

        $first = (string) ($entity['first_name'] ?? $entity['firstname'] ?? '');
        $last = (string) ($entity['last_name'] ?? $entity['surname'] ?? $entity['lastname'] ?? '');
        $dobRaw = $entity['date_of_birth'] ?? $entity['birthdate'] ?? null;
        $dob = null;
        if (is_string($dobRaw) && $dobRaw !== '') {
            try {
                $dob = Carbon::parse($dobRaw)->format('Y-m-d');
            } catch (\Throwable) {
                $dob = null;
            }
        }

        $photo = $entity['photo'] ?? null;
        $photoUrl = null;
        if (is_string($photo) && str_starts_with($photo, 'http')) {
            $photoUrl = $photo;
        }
        $gender = NinGenderExtractor::fromEntity($entity);
        // Base64 photos are kept only inside identity_provider_response to avoid huge columns.

        $match = NinNameMatch::matchesProfile($user, $first, $last);
        $verified = $match['verified'];
        $status = $verified ? 'verified' : 'failed';

        $kyc->forceFill([
            'nin' => $nin,
            'nin_status' => $status,
            'nin_verified' => $verified,
            'nin_first_name' => $first !== '' ? $first : null,
            'nin_last_name' => $last !== '' ? $last : null,
            'nin_date_of_birth' => $dob,
            'nin_gender' => $gender,
            'nin_photo_url' => $photoUrl,
            'nin_verified_at' => $verified ? now() : null,
            'nin_failure_reason' => $verified ? null : 'Name mismatch with NIN record',
            'identity_provider_response' => $json !== [] ? $json : null,
        ])->save();

        $this->audit->log(
            action: 'nin_verification_attempt',
            auditable: $profile,
            actor: $user,
            metadata: ['nin' => $nin, 'match_percent' => $match['percent'], 'driver' => 'dojah'],
        );

        return new NinVerificationDTO(
            success: $verified,
            ninVerificationStatus: $status,
            message: $verified ? NinVerificationUserMessage::verified() : NinVerificationUserMessage::nameMismatch(),
            rawResponse: $json !== [] ? $json : null,
        );
    }
}
