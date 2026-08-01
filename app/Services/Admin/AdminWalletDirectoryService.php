<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\UserType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class AdminWalletDirectoryService
{
    public function wallets(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = Wallet::query()
            ->with([
                'user:id,name,phone,email,user_type',
                'user.artisanProfile.bankAccounts',
            ])
            ->orderByDesc('updated_at');

        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{
     *     wallet_count: int,
     *     total_available_kobo: int,
     *     total_escrow_kobo: int,
     *     artisans_with_banks: int
     * }
     */
    public function overview(array $filters = []): array
    {
        $query = Wallet::query();

        $this->applyFilters($query, $filters);

        $walletCount = (clone $query)->count();
        $totals = (clone $query)
            ->selectRaw('COALESCE(SUM(available_kobo), 0) as total_available_kobo')
            ->selectRaw('COALESCE(SUM(escrow_kobo), 0) as total_escrow_kobo')
            ->first();

        $artisansWithBanks = (clone $query)
            ->whereHas('user.artisanProfile.bankAccounts')
            ->count();

        return [
            'wallet_count' => $walletCount,
            'total_available_kobo' => (int) ($totals?->total_available_kobo ?? 0),
            'total_escrow_kobo' => (int) ($totals?->total_escrow_kobo ?? 0),
            'artisans_with_banks' => $artisansWithBanks,
        ];
    }

    public function findWallet(int $walletId): ?Wallet
    {
        return Wallet::query()
            ->with([
                'user:id,name,phone,email,user_type',
                'user.artisanProfile.bankAccounts',
            ])
            ->find($walletId);
    }

    public function transactionsForWallet(int $walletId, int $perPage = 20): LengthAwarePaginator
    {
        return WalletTransaction::query()
            ->where('wallet_id', $walletId)
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'tx_page')
            ->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public function formatWalletRow(Wallet $wallet): array
    {
        $user = $wallet->user;
        $banks = $user?->artisanProfile?->bankAccounts ?? collect();

        return [
            'wallet_id' => $wallet->id,
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_phone' => $user?->phone,
            'user_email' => $user?->email,
            'user_type' => $user?->user_type instanceof UserType ? $user->user_type->value : (string) $user?->user_type,
            'available_kobo' => (int) $wallet->available_kobo,
            'escrow_kobo' => (int) $wallet->escrow_kobo,
            'service_fee_reserved_kobo' => (int) ($wallet->service_fee_reserved_kobo ?? 0),
            'currency' => $wallet->currency,
            'status' => $wallet->status,
            'bank_accounts' => $banks->map(fn ($account) => $this->formatBankAccount($account))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatTransactionRow(WalletTransaction $tx): array
    {
        return [
            'id' => $tx->id,
            'type' => $tx->type instanceof \BackedEnum ? $tx->type->value : (string) $tx->type,
            'direction' => $tx->direction,
            'amount_kobo' => (int) $tx->amount_kobo,
            'available_after_kobo' => $tx->available_after_kobo,
            'escrow_after_kobo' => $tx->escrow_after_kobo,
            'reference_type' => $tx->reference_type,
            'reference_id' => $tx->reference_id,
            'idempotency_key' => $tx->idempotency_key,
            'metadata' => $tx->metadata,
            'created_at' => $tx->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBankAccount(object $account): array
    {
        $number = (string) ($account->account_number ?? '');

        return [
            'id' => $account->id,
            'label' => $account->label,
            'bank_name' => $account->bank_name,
            'account_number' => $number,
            'account_number_masked' => strlen($number) >= 4 ? '···'.substr($number, -4) : $number,
            'account_name' => $account->account_name,
            'is_default' => (bool) $account->is_default,
            'is_verified' => (bool) $account->is_verified,
        ];
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->whereHas('user', function (Builder $userQuery) use ($search): void {
                $userQuery->where('name', 'like', $search)
                    ->orWhere('phone', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        if (! empty($filters['user_type'])) {
            $query->whereHas('user', fn (Builder $userQuery) => $userQuery->where('user_type', $filters['user_type']));
        }

        if (! empty($filters['has_balance']) && $filters['has_balance'] === '1') {
            $query->where(function (Builder $balanceQuery): void {
                $balanceQuery->where('available_kobo', '>', 0)
                    ->orWhere('escrow_kobo', '>', 0)
                    ->orWhere('service_fee_reserved_kobo', '>', 0);
            });
        }

        if (! empty($filters['has_banks']) && $filters['has_banks'] === '1') {
            $query->whereHas('user.artisanProfile.bankAccounts');
        }
    }
}
