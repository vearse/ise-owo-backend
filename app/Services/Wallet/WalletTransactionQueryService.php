<?php

namespace App\Services\Wallet;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WalletTransactionQueryService
{
    public function list(Wallet $wallet, ?string $type = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->orderByDesc('created_at');

        if ($type) {
            $query->where('type', $type);
        }

        return $query->paginate($perPage);
    }

    public function formatRow(WalletTransaction $tx): array
    {
        return [
            'id' => $tx->id,
            'type' => $tx->type instanceof \BackedEnum ? $tx->type->value : (string) $tx->type,
            'direction' => $tx->direction,
            'amount_kobo' => $tx->amount_kobo,
            'amount_ngn' => \App\Support\Money::koboToNgn($tx->amount_kobo),
            'available_after_kobo' => $tx->available_after_kobo,
            'escrow_after_kobo' => $tx->escrow_after_kobo,
            'metadata' => $tx->metadata,
            'created_at' => $tx->created_at?->toIso8601String(),
        ];
    }
}
