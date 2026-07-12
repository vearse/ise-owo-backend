<?php

namespace App\Services\Artisan;

use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ArtisanBankAccountService
{
    public const MAX_ACCOUNTS = 6;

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
     * @param  array{bank_name: string, bank_code?: ?string, account_number: string, account_name: string, label?: ?string}  $data
     */
    public function create(ArtisanProfile $profile, array $data, bool $verifyWithPaystack): ArtisanBankAccount
    {
        $count = ArtisanBankAccount::query()->where('artisan_profile_id', $profile->id)->count();
        if ($count >= self::MAX_ACCOUNTS) {
            throw ValidationException::withMessages([
                'bank' => ['You can save up to '.self::MAX_ACCOUNTS.' bank accounts.'],
            ]);
        }

        $isFirst = $count === 0;

        $row = ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'label' => $data['label'] ?? null,
            'is_default' => $isFirst,
            'bank_name' => $data['bank_name'],
            'bank_code' => $data['bank_code'] ?? null,
            'account_number' => $data['account_number'],
            'account_name' => $data['account_name'],
            'is_verified' => false,
            'verified_at' => null,
        ]);

        if ($verifyWithPaystack && config('services.paystack.secret')) {
            $this->verifyWithPaystackApi($row);
        }

        return $row->fresh();
    }

    /**
     * @param  array{bank_name?: string, bank_code?: ?string, account_number?: string, account_name?: string, label?: ?string}  $data
     */
    public function update(ArtisanBankAccount $account, array $data, bool $verifyWithPaystack): ArtisanBankAccount
    {
        $account->fill(array_filter([
            'label' => $data['label'] ?? $account->label,
            'bank_name' => $data['bank_name'] ?? $account->bank_name,
            'bank_code' => array_key_exists('bank_code', $data) ? $data['bank_code'] : $account->bank_code,
            'account_number' => $data['account_number'] ?? $account->account_number,
            'account_name' => $data['account_name'] ?? $account->account_name,
        ], fn ($v) => $v !== null));

        if ($verifyWithPaystack) {
            $account->is_verified = false;
            $account->verified_at = null;
        }

        $account->save();

        if ($verifyWithPaystack && config('services.paystack.secret')) {
            $this->verifyWithPaystackApi($account);
        }

        return $account->fresh();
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
     * @param  array{bank_name: string, bank_code?: ?string, account_number: string, account_name: string}  $data
     */
    public function save(ArtisanProfile $profile, array $data, bool $verifyWithPaystack): ArtisanBankAccount
    {
        $existing = $this->defaultForProfile($profile);
        if ($existing) {
            return $this->update($existing, $data, $verifyWithPaystack);
        }

        return $this->create($profile, $data, $verifyWithPaystack);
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

    private function verifyWithPaystackApi(ArtisanBankAccount $account): void
    {
        $secret = config('services.paystack.secret');
        if (! is_string($secret) || $secret === '') {
            return;
        }

        $code = $account->bank_code;
        if (! $code) {
            throw ValidationException::withMessages(['bank_code' => ['Bank code required for verification.']]);
        }

        $res = Http::withToken($secret)
            ->acceptJson()
            ->get('https://api.paystack.co/bank/resolve', [
                'account_number' => $account->account_number,
                'bank_code' => $code,
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages(['account' => ['Could not verify account with Paystack.']]);
        }

        $body = $res->json('data');
        $name = is_array($body) ? ($body['account_name'] ?? null) : null;
        if (! is_string($name) || $name === '') {
            throw ValidationException::withMessages(['account' => ['Invalid Paystack response.']]);
        }

        $account->forceFill([
            'account_name' => $name,
            'is_verified' => true,
            'verified_at' => now(),
        ])->save();
    }
}
