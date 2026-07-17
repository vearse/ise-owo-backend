<?php

namespace App\Services\Identity;

use App\Contracts\Identity\IdentityVerificationDriverInterface;
use App\DTOs\Artisan\NinVerificationDTO;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\UserKyc;
use App\Services\Audit\AuditService;
use App\Support\Identity\NinGenderExtractor;
use App\Support\Identity\NinNameMatch;
use App\Support\Identity\NinVerificationUserMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QoreIdIdentityDriver implements IdentityVerificationDriverInterface
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function verifyNin(User $user, ArtisanProfile $profile, string $nin): NinVerificationDTO
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        $token = config('services.qoreid.token');
        $base = rtrim((string) config('services.qoreid.base_url', 'https://api.qoreid.com'), '/');

        if (! is_string($token) || $token === '') {
            Log::warning('Qore ID token not configured; NIN left pending.');

            $kyc->forceFill([
                'nin' => $nin,
                'nin_status' => 'pending',
                'nin_failure_reason' => 'Qore ID is not configured on the server.',
            ])->save();

            return new NinVerificationDTO(
                success: false,
                ninVerificationStatus: 'pending',
                message: NinVerificationUserMessage::pendingUnavailable(),
                rawResponse: null,
            );
        }

        $url = $base.'/v1/ng/identities/nin/'.$nin;
        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(30)
            ->get($url);

        $json = $response->json();
        if (! is_array($json)) {
            $json = [];
        }

        if (! $response->successful()) {
            $providerMsg = (string) ($json['message'] ?? 'Qore ID request failed');
            $msg = NinVerificationUserMessage::failure($json, $providerMsg);

            $kyc->forceFill([
                'nin' => $nin,
                'nin_status' => 'failed',
                'nin_failure_reason' => $providerMsg,
                'qoreid_response' => $json,
                'identity_provider_response' => $json,
            ])->save();

            return new NinVerificationDTO(
                success: false,
                ninVerificationStatus: 'failed',
                message: $msg,
                rawResponse: $json,
            );
        }

        return $this->applyMatch($user, $kyc, $profile, $nin, $json);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyMatch(User $user, UserKyc $kyc, ArtisanProfile $profile, string $nin, array $payload): NinVerificationDTO
    {
        $first = isset($payload['firstname']) ? (string) $payload['firstname'] : (string) ($payload['firstName'] ?? '');
        $last = isset($payload['lastname']) ? (string) $payload['lastname'] : (string) ($payload['lastName'] ?? '');
        $gender = NinGenderExtractor::fromEntity($payload);
        $match = NinNameMatch::matchesProfile($user, $first, $last);
        $verified = $match['verified'];
        $pct = $match['percent'];

        $status = $verified ? 'verified' : 'failed';
        $kyc->forceFill([
            'nin' => $nin,
            'nin_status' => $status,
            'nin_verified' => $verified,
            'nin_first_name' => $first !== '' ? $first : null,
            'nin_last_name' => $last !== '' ? $last : null,
            'nin_gender' => $gender,
            'nin_verified_at' => $verified ? now() : null,
            'nin_failure_reason' => $verified ? null : 'Name mismatch with NIN record',
            'qoreid_response' => $payload !== [] ? $payload : null,
            'identity_provider_response' => $payload !== [] ? $payload : null,
        ])->save();

        $this->audit->log(
            action: 'nin_verification_attempt',
            auditable: $profile,
            actor: $user,
            metadata: ['nin' => $nin, 'match_percent' => $pct, 'driver' => 'qoreid'],
        );

        return new NinVerificationDTO(
            success: $verified,
            ninVerificationStatus: $status,
            message: $verified ? NinVerificationUserMessage::verified() : NinVerificationUserMessage::nameMismatch(),
            rawResponse: $payload !== [] ? $payload : null,
        );
    }
}
