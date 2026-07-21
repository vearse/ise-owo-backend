<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ArtisanBankAccount;
use App\Models\PayoutRequest;

final class PayoutBankSnapshot
{
    /**
     * @return array{
     *     bank_account_id?: int,
     *     bank_code?: string|null,
     *     bank_name: string,
     *     account_name?: string|null,
     *     account_number_masked?: string|null,
     *     label?: string|null,
     * }
     */
    public static function fromAccount(ArtisanBankAccount $bank): array
    {
        $bankName = trim((string) $bank->bank_name);
        if ($bankName === '') {
            $bankName = 'Bank account';
        }

        $accountNumber = (string) $bank->account_number;
        $masked = strlen($accountNumber) >= 4
            ? '···'.substr($accountNumber, -4)
            : $accountNumber;

        return [
            'bank_account_id' => (int) $bank->id,
            'bank_code' => $bank->bank_code,
            'bank_name' => $bankName,
            'account_name' => $bank->account_name,
            'account_number_masked' => $masked,
            'label' => $bank->label,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function forAdmin(PayoutRequest $payout): ?array
    {
        $snapshot = self::normalizeStored($payout->bank_snapshot);
        if (self::hasDisplayableBank($snapshot)) {
            return $snapshot;
        }

        $profile = $payout->artisanProfile;
        if ($profile === null) {
            return $snapshot;
        }

        $accountId = isset($snapshot['bank_account_id']) ? (int) $snapshot['bank_account_id'] : null;
        $account = null;

        if ($accountId !== null && $profile->relationLoaded('bankAccounts')) {
            $account = $profile->bankAccounts->firstWhere('id', $accountId);
        }

        if (! $account instanceof ArtisanBankAccount) {
            if ($profile->relationLoaded('bankAccounts')) {
                $account = $profile->bankAccounts->firstWhere('is_default', true)
                    ?? $profile->bankAccounts->sortByDesc('id')->first();
            } else {
                $account = ArtisanBankAccount::query()
                    ->where('artisan_profile_id', $profile->id)
                    ->orderByDesc('is_default')
                    ->orderByDesc('id')
                    ->first();
            }
        }

        if (! $account instanceof ArtisanBankAccount) {
            return $snapshot;
        }

        return self::fromAccount($account);
    }

    /**
     * @param  mixed  $raw
     * @return array<string, mixed>|null
     */
    public static function normalizeStored(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        }

        return is_array($raw) ? $raw : null;
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private static function hasDisplayableBank(?array $snapshot): bool
    {
        if ($snapshot === null) {
            return false;
        }

        $bankName = trim((string) ($snapshot['bank_name'] ?? ''));

        return $bankName !== '';
    }
}
