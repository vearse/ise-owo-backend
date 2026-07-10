<?php

namespace App\Services\Admin;

use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PaymentLedgerService
{
    public function transactions(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = WalletTransaction::query()
            ->with(['wallet.user:id,name,phone,email'])
            ->orderByDesc('created_at');

        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function exportRows(array $filters = [], int $limit = 5000): array
    {
        $query = WalletTransaction::query()
            ->with(['wallet.user:id,name,phone,email'])
            ->orderByDesc('created_at')
            ->limit($limit);

        $this->applyFilters($query, $filters);

        return $query->get()->map(fn (WalletTransaction $tx) => [
            'id' => $tx->id,
            'type' => $tx->type instanceof \BackedEnum ? $tx->type->value : (string) $tx->type,
            'direction' => $tx->direction,
            'amount_kobo' => $tx->amount_kobo,
            'user_name' => $tx->wallet?->user?->name,
            'user_phone' => $tx->wallet?->user?->phone,
            'user_email' => $tx->wallet?->user?->email,
            'idempotency_key' => $tx->idempotency_key,
            'metadata' => $tx->metadata,
            'created_at' => $tx->created_at?->toIso8601String(),
        ])->all();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('idempotency_key', 'like', $search)
                    ->orWhereHas('wallet.user', fn (Builder $uq) => $uq
                        ->where('name', 'like', $search)
                        ->orWhere('phone', 'like', $search)
                        ->orWhere('email', 'like', $search));
            });
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['amount_min'])) {
            $query->where('amount_kobo', '>=', (int) $filters['amount_min']);
        }

        if (! empty($filters['amount_max'])) {
            $query->where('amount_kobo', '<=', (int) $filters['amount_max']);
        }
    }
}
