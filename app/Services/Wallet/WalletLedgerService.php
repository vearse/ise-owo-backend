<?php

namespace App\Services\Wallet;

use App\Enums\WalletTransactionType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletLedgerService
{
    public function creditAvailable(
        Wallet $wallet,
        int $amountKobo,
        WalletTransactionType $type,
        ?Model $reference = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
    ): WalletTransaction {
        if ($amountKobo <= 0) {
            throw ValidationException::withMessages(['amount' => ['Amount must be positive.']]);
        }

        if ($idempotencyKey) {
            $existing = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($wallet, $amountKobo, $type, $reference, $idempotencyKey, $metadata): WalletTransaction {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $locked->available_kobo += $amountKobo;
            $locked->save();

            return $this->record($locked, $type, 'credit', $amountKobo, $reference, $idempotencyKey, $metadata);
        });
    }

    public function debitAvailable(
        Wallet $wallet,
        int $amountKobo,
        WalletTransactionType $type,
        ?Model $reference = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
    ): WalletTransaction {
        if ($amountKobo <= 0) {
            throw ValidationException::withMessages(['amount' => ['Amount must be positive.']]);
        }

        if ($idempotencyKey) {
            $existing = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($wallet, $amountKobo, $type, $reference, $idempotencyKey, $metadata): WalletTransaction {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            if ($locked->available_kobo < $amountKobo) {
                throw ValidationException::withMessages([
                    'wallet' => ['Insufficient wallet balance.'],
                ]);
            }
            $locked->available_kobo -= $amountKobo;
            $locked->save();

            return $this->record($locked, $type, 'debit', $amountKobo, $reference, $idempotencyKey, $metadata);
        });
    }

    public function moveToEscrow(
        Wallet $wallet,
        int $amountKobo,
        WalletTransactionType $type,
        ?Model $reference = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
    ): WalletTransaction {
        if ($amountKobo <= 0) {
            throw ValidationException::withMessages(['amount' => ['Amount must be positive.']]);
        }

        if ($idempotencyKey) {
            $existing = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($wallet, $amountKobo, $type, $reference, $idempotencyKey, $metadata): WalletTransaction {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            if ($locked->available_kobo < $amountKobo) {
                throw ValidationException::withMessages([
                    'wallet' => ['Insufficient wallet balance for payment protection hold.'],
                ]);
            }
            $locked->available_kobo -= $amountKobo;
            $locked->escrow_kobo += $amountKobo;
            $locked->save();

            return $this->record($locked, $type, 'debit', $amountKobo, $reference, $idempotencyKey, array_merge($metadata, [
                'escrow_move' => true,
            ]));
        });
    }

    public function releaseFromEscrow(
        Wallet $wallet,
        int $amountKobo,
        WalletTransactionType $type,
        ?Model $reference = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
    ): WalletTransaction {
        if ($amountKobo <= 0) {
            throw ValidationException::withMessages(['amount' => ['Amount must be positive.']]);
        }

        if ($idempotencyKey) {
            $existing = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($wallet, $amountKobo, $type, $reference, $idempotencyKey, $metadata): WalletTransaction {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            if ($locked->escrow_kobo < $amountKobo) {
                throw ValidationException::withMessages([
                    'escrow' => ['Insufficient payment protection balance.'],
                ]);
            }
            $locked->escrow_kobo -= $amountKobo;
            $locked->save();

            return $this->record($locked, $type, 'debit', $amountKobo, $reference, $idempotencyKey, array_merge($metadata, [
                'escrow_release' => true,
            ]));
        });
    }

    public function refundEscrowToAvailable(
        Wallet $wallet,
        int $amountKobo,
        WalletTransactionType $type,
        ?Model $reference = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
    ): WalletTransaction {
        if ($amountKobo <= 0) {
            throw ValidationException::withMessages(['amount' => ['Amount must be positive.']]);
        }

        if ($idempotencyKey) {
            $existing = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($wallet, $amountKobo, $type, $reference, $idempotencyKey, $metadata): WalletTransaction {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            if ($locked->escrow_kobo < $amountKobo) {
                throw ValidationException::withMessages([
                    'escrow' => ['Insufficient payment protection balance.'],
                ]);
            }
            $locked->escrow_kobo -= $amountKobo;
            $locked->available_kobo += $amountKobo;
            $locked->save();

            return $this->record($locked, $type, 'credit', $amountKobo, $reference, $idempotencyKey, array_merge($metadata, [
                'escrow_refund' => true,
            ]));
        });
    }

    private function record(
        Wallet $wallet,
        WalletTransactionType $type,
        string $direction,
        int $amountKobo,
        ?Model $reference,
        ?string $idempotencyKey,
        array $metadata,
    ): WalletTransaction {
        $tx = new WalletTransaction([
            'wallet_id' => $wallet->id,
            'type' => $type,
            'direction' => $direction,
            'amount_kobo' => $amountKobo,
            'available_after_kobo' => $wallet->available_kobo,
            'escrow_after_kobo' => $wallet->escrow_kobo,
            'idempotency_key' => $idempotencyKey,
            'metadata' => $metadata ?: null,
        ]);

        if ($reference) {
            $tx->reference()->associate($reference);
        }

        $tx->save();

        return $tx;
    }
}
