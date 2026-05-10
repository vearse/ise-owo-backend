<?php

namespace App\Services\Identity\Dojah;

use App\Contracts\Identity\AddressVerificationDriverInterface;
use App\DTOs\Identity\AddressVerificationFetchDTO;
use App\DTOs\Identity\AddressVerificationSubmitDTO;
use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Support\Arr;

class DojahAddressVerificationDriver implements AddressVerificationDriverInterface
{
    public function __construct(
        private DojahHttp $http,
    ) {}

    public function submit(User $user, UserLocation $location): AddressVerificationSubmitDTO
    {
        $location->loadMissing(['state', 'lga']);

        $appId = (string) config('services.dojah.app_id', '');
        $secret = (string) config('services.dojah.secret', '');
        if ($appId === '' || $secret === '') {
            throw new \RuntimeException('Dojah is not configured for address verification.');
        }

        [$firstName, $lastName] = $this->splitName($user->name);
        $mobile = $this->normalizeNgPhone((string) $user->phone);

        $payload = array_filter([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'mobile' => $mobile,
            'street' => (string) $location->street_address,
            'landmark' => (string) ($location->area ?? ''),
            'lga' => (string) ($location->lga?->name ?? ''),
            'state' => (string) ($location->state?->name ?? ''),
        ], fn ($v) => $v !== '' && $v !== null);

        $kyc = $user->kyc;
        if ($kyc && $kyc->nin_date_of_birth) {
            $payload['dob'] = $kyc->nin_date_of_birth->format('Y-m-d');
        }

        $response = $this->http->client()->post('/api/v1/kyc/address', $payload);
        $json = $response->json();
        if (! is_array($json)) {
            $json = [];
        }

        if (! $response->successful()) {
            $msg = (string) (Arr::get($json, 'message', 'Dojah address request failed'));

            throw new \RuntimeException($msg);
        }

        $entity = $json['entity'] ?? [];
        if (! is_array($entity)) {
            $entity = [];
        }

        $referenceId = (string) ($entity['reference_id'] ?? '');
        $status = (string) ($entity['status'] ?? 'pending');

        if ($referenceId === '') {
            throw new \RuntimeException('Dojah address response missing reference_id.');
        }

        return new AddressVerificationSubmitDTO(
            referenceId: $referenceId,
            status: $status,
            rawResponse: $json !== [] ? $json : null,
        );
    }

    public function fetch(string $referenceId): AddressVerificationFetchDTO
    {
        $response = $this->http->client()->get('/api/v1/kyc/address', [
            'reference_id' => $referenceId,
        ]);

        $json = $response->json();
        if (! is_array($json)) {
            $json = [];
        }

        if (! $response->successful()) {
            return new AddressVerificationFetchDTO(
                status: 'failed',
                verified: false,
                rawResponse: $json !== [] ? $json : null,
            );
        }

        $entity = $json['entity'] ?? [];
        if (! is_array($entity)) {
            $entity = [];
        }

        $status = strtolower((string) ($entity['status'] ?? 'pending'));
        $verified = $status === 'completed';

        return new AddressVerificationFetchDTO(
            status: $status,
            verified: $verified,
            rawResponse: $json !== [] ? $json : null,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if ($parts === false || $parts === []) {
            return ['User', 'User'];
        }

        $first = (string) $parts[0];
        $last = count($parts) > 1 ? (string) end($parts) : $first;

        return [$first, $last];
    }

    private function normalizeNgPhone(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($d, '234') && strlen($d) >= 12) {
            return '0'.substr($d, 3);
        }

        return $phone;
    }
}
