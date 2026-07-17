<?php

namespace App\Services\Identity\Prembbly;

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

class PrembblyIdentityDriver implements IdentityVerificationDriverInterface
{
    public function __construct(
        private PrembblyHttp $http,
        private AuditService $audit,
    ) {}

    public function verifyNin(User $user, ArtisanProfile $profile, string $nin): NinVerificationDTO
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        $apiKey = (string) config('services.prembbly.api_key', '');

        if ($apiKey === '') {
            Log::warning('Prembbly API key not configured; NIN left pending.');

            $kyc->forceFill([
                'nin' => $nin,
                'nin_status' => 'pending',
                'nin_failure_reason' => 'Prembbly is not configured on the server.',
            ])->save();

            return new NinVerificationDTO(
                success: false,
                ninVerificationStatus: 'pending',
                message: NinVerificationUserMessage::pendingUnavailable(),
                rawResponse: null,
            );
        }

        $response = $this->http->verifyNinBasic($nin);

        $json = $response->json();
        if (! is_array($json)) {
            $json = [];
        }

        if (! $response->successful() || ! $this->isPrembblySuccess($json)) {
            $providerMsg = $this->failureMessage($json, $response);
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
    private function isPrembblySuccess(array $json): bool
    {
        if (($json['status'] ?? false) === true) {
            return true;
        }

        $responseCode = (string) ($json['response_code'] ?? '');

        return $responseCode === '00';
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function failureMessage(array $json, \Illuminate\Http\Client\Response $response): string
    {
        foreach (['detail', 'message'] as $key) {
            $value = Arr::get($json, $key);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        $body = trim($response->body());

        return $body !== '' ? $body : 'Prembbly request failed';
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function applyEntity(User $user, UserKyc $kyc, ArtisanProfile $profile, string $nin, array $json): NinVerificationDTO
    {
        $entity = $json['nin_data'] ?? $json['data'] ?? $json['entity'] ?? $json;
        if (! is_array($entity)) {
            $entity = [];
        }

        $first = (string) ($entity['first_name'] ?? $entity['firstName'] ?? $entity['firstname'] ?? '');
        $last = (string) ($entity['last_name'] ?? $entity['lastName'] ?? $entity['surname'] ?? $entity['lastname'] ?? '');

        $dobRaw = $entity['date_of_birth'] ?? $entity['dob'] ?? $entity['dateOfBirth'] ?? $entity['birthdate'] ?? null;
        $dob = null;
        if (is_string($dobRaw) && $dobRaw !== '') {
            try {
                $dob = Carbon::parse($dobRaw)->format('Y-m-d');
            } catch (\Throwable) {
                $dob = null;
            }
        }

        $photo = $entity['photo'] ?? $entity['photo_url'] ?? $entity['photoUrl'] ?? null;
        $photoUrl = null;
        if (is_string($photo) && str_starts_with($photo, 'http')) {
            $photoUrl = $photo;
        }
        $gender = NinGenderExtractor::fromEntity($entity);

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
            metadata: ['nin' => $nin, 'match_percent' => $match['percent'], 'driver' => 'prembbly'],
        );

        return new NinVerificationDTO(
            success: $verified,
            ninVerificationStatus: $status,
            message: $verified ? NinVerificationUserMessage::verified() : NinVerificationUserMessage::nameMismatch(),
            rawResponse: $json !== [] ? $json : null,
        );
    }
}
