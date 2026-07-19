<?php

namespace App\Services\Artisan;

use App\Enums\WalletTransactionType;
use App\Models\ArtisanCashFeeSettlement;
use App\Models\ArtisanProfile;
use App\Models\JobPayment;
use App\Models\User;
use App\Services\Wallet\ArtisanServiceFeeReserveService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtisanCashFeeSettlementService
{
    public function __construct(
        private ArtisanCashLimitService $cashLimit,
        private WalletProvisioner $walletProvisioner,
        private WalletLedgerService $ledger,
        private ArtisanServiceFeeReserveService $serviceFeeReserve,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function settleFromWallet(
        ArtisanProfile $profile,
        User $actor,
        ?string $idempotencyKey = null,
    ): array {
        if ((int) $profile->user_id !== (int) $actor->id) {
            abort(403);
        }

        if ($idempotencyKey) {
            $existing = ArtisanCashFeeSettlement::query()
                ->where('idempotency_key', $idempotencyKey)
                ->where('artisan_profile_id', $profile->id)
                ->where('status', 'completed')
                ->first();
            if ($existing) {
                return $this->formatResult($existing, $profile);
            }
        }

        return DB::transaction(function () use ($profile, $actor, $idempotencyKey): array {
            $lockedProfile = ArtisanProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();
            $jobs = $this->cashLimit->unsettledJobs($lockedProfile);

            if ($jobs->isEmpty()) {
                throw ValidationException::withMessages([
                    'settlement' => ['No outstanding service fees to settle.'],
                ]);
            }

            $grossKobo = $jobs->sum(fn ($job) => (int) ($job->jobPayment?->platform_fee_kobo ?? 0));
            $quote = $this->cashLimit->quoteSettlementForProfile($lockedProfile, $grossKobo);
            $payableKobo = $quote['payable_kobo'];

            if ($payableKobo <= 0) {
                throw ValidationException::withMessages([
                    'settlement' => ['Nothing to pay.'],
                ]);
            }

            $wallet = $this->walletProvisioner->forUser($actor);
            $this->serviceFeeReserve->releaseAllForSettlement($wallet, $lockedProfile);
            $lockedWallet = $wallet->fresh();
            abort_if($lockedWallet === null, 500, 'Wallet unavailable.');
            if ($lockedWallet->available_kobo < $payableKobo) {
                throw ValidationException::withMessages([
                    'wallet' => ['Insufficient wallet balance. Top up and try again.'],
                    'payable_kobo' => [$payableKobo],
                    'available_kobo' => [$lockedWallet->available_kobo],
                ]);
            }

            $settlement = ArtisanCashFeeSettlement::query()->create([
                'artisan_profile_id' => $lockedProfile->id,
                'job_count' => $jobs->count(),
                'gross_service_fee_kobo' => $grossKobo,
                'discount_percent' => $quote['discount_percent'],
                'discount_kobo' => $quote['discount_kobo'],
                'payable_kobo' => $payableKobo,
                'payment_source' => 'wallet',
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($jobs as $job) {
                $settlement->items()->create([
                    'job_id' => $job->id,
                    'service_fee_kobo' => (int) ($job->jobPayment?->platform_fee_kobo ?? 0),
                ]);
            }

            $txn = $this->ledger->debitAvailable(
                $wallet,
                $payableKobo,
                WalletTransactionType::CashServiceFeeSettlement,
                $settlement,
                $idempotencyKey ? "cash-fee-settle:{$idempotencyKey}" : null,
                [
                    'job_count' => $jobs->count(),
                    'gross_service_fee_kobo' => $grossKobo,
                    'discount_kobo' => $quote['discount_kobo'],
                ],
            );

            $settlement->update([
                'wallet_transaction_id' => $txn->id,
                'status' => 'completed',
            ]);

            $now = now();
            JobPayment::query()
                ->whereIn('job_id', $jobs->pluck('id'))
                ->whereNull('cash_service_fee_settled_at')
                ->update([
                    'cash_service_fee_settled_at' => $now,
                    'cash_service_fee_settlement_id' => $settlement->id,
                ]);

            return $this->formatResult($settlement->fresh(['items']), $lockedProfile);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatResult(ArtisanCashFeeSettlement $settlement, ArtisanProfile $profile): array
    {
        return [
            'settlement' => [
                'uuid' => $settlement->uuid,
                'job_count' => $settlement->job_count,
                'gross_service_fee_kobo' => $settlement->gross_service_fee_kobo,
                'discount_percent' => (float) $settlement->discount_percent,
                'discount_kobo' => $settlement->discount_kobo,
                'payable_kobo' => $settlement->payable_kobo,
                'payment_source' => $settlement->payment_source,
                'status' => $settlement->status,
                'created_at' => $settlement->created_at?->toIso8601String(),
            ],
            'cash_limit' => $this->cashLimit->status($profile),
        ];
    }
}
