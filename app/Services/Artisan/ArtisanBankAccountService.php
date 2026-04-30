<?php

namespace App\Services\Artisan;

use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ArtisanBankAccountService
{
    /**
     * @param  array{bank_name: string, bank_code?: ?string, account_number: string, account_name: string}  $data
     */
    public function save(ArtisanProfile $profile, array $data, bool $verifyWithPaystack): ArtisanBankAccount
    {
        $row = ArtisanBankAccount::query()->updateOrCreate(
            ['artisan_profile_id' => $profile->id],
            [
                'bank_name' => $data['bank_name'],
                'bank_code' => $data['bank_code'] ?? null,
                'account_number' => $data['account_number'],
                'account_name' => $data['account_name'],
                'is_verified' => false,
                'verified_at' => null,
            ]
        );

        if ($verifyWithPaystack && config('services.paystack.secret')) {
            $this->verifyWithPaystackApi($row);
        }

        return $row->fresh();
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
