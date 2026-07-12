<?php

namespace App\Services\Artisan;

use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ArtisanBankAccountService
{
    public const MAX_ACCOUNTS = 6;

    public const DEFAULT_LABEL = 'General';

    /**
     * @return Collection<int, ArtisanBankAccount>
     */
    public function listForProfile(ArtisanProfile $profile): Collection
    {
        return ArtisanBankAccount::query()
            ->where('artisan_profile_id', $profile->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }

    public function defaultForProfile(ArtisanProfile $profile): ?ArtisanBankAccount
    {
        return ArtisanBankAccount::query()
            ->where('artisan_profile_id', $profile->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();
    }

    public function findForProfile(ArtisanProfile $profile, int $id): ?ArtisanBankAccount
    {
        return ArtisanBankAccount::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereKey($id)
            ->first();
    }

    /**
     * @param  array{bank_name: string, bank_code?: ?string, account_number: string, account_name?: ?string, label?: ?string}  $data
     */
    public function create(ArtisanProfile $profile, array $data, bool $verifyAccount): ArtisanBankAccount
    {
        $count = ArtisanBankAccount::query()->where('artisan_profile_id', $profile->id)->count();
        if ($count >= self::MAX_ACCOUNTS) {
            throw ValidationException::withMessages([
                'bank' => ['You can save up to '.self::MAX_ACCOUNTS.' bank accounts.'],
            ]);
        }

        return DB::transaction(function () use ($profile, $data, $verifyAccount, $count) {
            $isFirst = $count === 0;
            $label = $this->normalizeLabel($data['label'] ?? null);

            $row = ArtisanBankAccount::query()->create([
                'artisan_profile_id' => $profile->id,
                'label' => $label,
                'is_default' => $isFirst,
                'bank_name' => $data['bank_name'],
                'bank_code' => $data['bank_code'] ?? null,
                'account_number' => $data['account_number'],
                'account_name' => trim((string) ($data['account_name'] ?? '')),
                'is_verified' => false,
                'verified_at' => null,
            ]);

            if ($verifyAccount) {
                $this->verifyAccount($row);
            }

            return $row->fresh();
        });
    }

    /**
     * @param  array{bank_name?: string, bank_code?: ?string, account_number?: string, account_name?: ?string, label?: ?string}  $data
     */
    public function update(ArtisanBankAccount $account, array $data, bool $verifyAccount): ArtisanBankAccount
    {
        return DB::transaction(function () use ($account, $data, $verifyAccount) {
            $account->fill(array_filter([
                'label' => array_key_exists('label', $data) ? $this->normalizeLabel($data['label']) : $account->label,
                'bank_name' => $data['bank_name'] ?? $account->bank_name,
                'bank_code' => array_key_exists('bank_code', $data) ? $data['bank_code'] : $account->bank_code,
                'account_number' => $data['account_number'] ?? $account->account_number,
                'account_name' => $data['account_name'] ?? $account->account_name,
            ], fn ($v) => $v !== null));

            if ($verifyAccount) {
                $account->is_verified = false;
                $account->verified_at = null;
            }

            $account->save();

            if ($verifyAccount) {
                $this->verifyAccount($account);
            }

            return $account->fresh();
        });
    }

    public function delete(ArtisanBankAccount $account): void
    {
        $profileId = $account->artisan_profile_id;
        $wasDefault = $account->is_default;
        $account->delete();

        if ($wasDefault) {
            $next = ArtisanBankAccount::query()
                ->where('artisan_profile_id', $profileId)
                ->orderByDesc('id')
                ->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }
    }

    public function setDefault(ArtisanProfile $profile, ArtisanBankAccount $account): ArtisanBankAccount
    {
        if ((int) $account->artisan_profile_id !== (int) $profile->id) {
            abort(404);
        }

        ArtisanBankAccount::query()
            ->where('artisan_profile_id', $profile->id)
            ->update(['is_default' => false]);

        $account->update(['is_default' => true]);

        return $account->fresh();
    }

    /**
     * @param  array{bank_name: string, bank_code?: ?string, account_number: string, account_name?: ?string, label?: ?string}  $data
     */
    public function save(ArtisanProfile $profile, array $data, bool $verifyAccount): ArtisanBankAccount
    {
        $existing = $this->defaultForProfile($profile);
        if ($existing) {
            return $this->update($existing, $data, $verifyAccount);
        }

        return $this->create($profile, $data, $verifyAccount);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatAccount(ArtisanBankAccount $account): array
    {
        return [
            'id' => $account->id,
            'label' => $account->label,
            'is_default' => (bool) $account->is_default,
            'bank_name' => $account->bank_name,
            'bank_code' => $account->bank_code,
            'account_number' => $account->account_number,
            'account_number_masked' => '···'.substr($account->account_number, -4),
            'account_name' => $account->account_name,
            'is_verified' => (bool) $account->is_verified,
            'verified_at' => $account->verified_at?->toIso8601String(),
            'created_at' => $account->created_at?->toIso8601String(),
            'updated_at' => $account->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{account_number: string, bank_code: string, account_name: string, verified: bool, verification_skipped?: bool}
     */
    public function resolveAccountName(string $accountNumber, string $bankCode): array
    {
        $accountNumber = trim($accountNumber);
        $bankCode = trim($bankCode);

        if (strlen($accountNumber) !== 10 || ! ctype_digit($accountNumber)) {
            throw ValidationException::withMessages([
                'account_number' => ['Enter a valid 10-digit account number.'],
            ]);
        }

        if ($bankCode === '') {
            throw ValidationException::withMessages([
                'bank_code' => ['Select a valid bank so we can verify your account.'],
            ]);
        }

        $secret = (string) config('services.paystack.secret', '');
        if ($secret === '') {
            return [
                'account_number' => $accountNumber,
                'bank_code' => $bankCode,
                'account_name' => '',
                'verified' => false,
                'verification_skipped' => true,
            ];
        }

        $name = $this->fetchPaystackAccountName($accountNumber, $bankCode, $secret);

        return [
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
            'account_name' => $name,
            'verified' => true,
        ];
    }

    private function normalizeLabel(?string $label): string
    {
        $trimmed = trim((string) $label);

        return $trimmed !== '' ? $trimmed : self::DEFAULT_LABEL;
    }

    private function verifyAccount(ArtisanBankAccount $account): void
    {
        $secret = (string) config('services.paystack.secret', '');
        if ($secret === '') {
            return;
        }

        $code = $account->bank_code;
        if (! is_string($code) || $code === '') {
            throw ValidationException::withMessages([
                'bank_code' => ['Select a valid bank so we can verify your account.'],
            ]);
        }

        $name = $this->fetchPaystackAccountName($account->account_number, $code, $secret);

        $account->forceFill([
            'account_name' => $name,
            'is_verified' => true,
            'verified_at' => now(),
        ])->save();
    }

    private function fetchPaystackAccountName(string $accountNumber, string $bankCode, string $secret): string
    {
        try {
            $response = Http::withToken($secret)
                ->acceptJson()
                ->timeout(20)
                ->get('https://api.paystack.co/bank/resolve', [
                    'account_number' => $accountNumber,
                    'bank_code' => $bankCode,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Paystack bank resolve connection failed', [
                'account_number' => $accountNumber,
                'bank_code' => $bankCode,
                'message' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'account' => ['Bank verification is temporarily unavailable. Please try again shortly.'],
            ]);
        }

        $json = $response->json();
        if (! is_array($json)) {
            $json = [];
        }

        if (! $response->successful() || ($json['status'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'account' => [$this->paystackFailureMessage($json, $response->status())],
            ]);
        }

        $body = $json['data'] ?? null;
        $name = is_array($body) ? ($body['account_name'] ?? null) : null;
        if (! is_string($name) || trim($name) === '') {
            throw ValidationException::withMessages([
                'account' => ['Could not resolve the account name. Check the account number and bank, then try again.'],
            ]);
        }

        return trim($name);
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function paystackFailureMessage(array $json, int $httpStatus): string
    {
        $raw = Arr::get($json, 'message');
        $message = is_string($raw) ? trim($raw) : '';

        if ($message !== '') {
            $lower = strtolower($message);

            if (str_contains($lower, 'resolve account name') || str_contains($lower, 'could not resolve') || str_contains($lower, 'cannot resolve account')) {
                return 'We could not find that account. Check the account number and bank, then try again.';
            }

            if (
                str_contains($lower, 'invalid bank code')
                || str_contains($lower, 'bank_code is required')
                || str_contains($lower, 'bank code is required')
            ) {
                return 'The selected bank could not be verified. Choose the bank again and retry.';
            }

            if (str_contains($lower, 'invalid key') || str_contains($lower, 'authorization')) {
                Log::error('Paystack bank resolve rejected request — check secret key configuration.');

                return 'Bank verification is temporarily unavailable. Please try again later.';
            }

            return $message;
        }

        if ($httpStatus === 429) {
            return 'Too many verification attempts. Please wait a moment and try again.';
        }

        if ($httpStatus >= 500) {
            return 'Bank verification is temporarily unavailable. Please try again shortly.';
        }

        return 'We could not verify that bank account. Check the details and try again.';
    }
}
