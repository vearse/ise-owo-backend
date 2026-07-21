<?php

namespace App\Services\Payments;

use App\Enums\PayoutRequestStatus;
use App\Enums\PayoutSpeed;
use App\Enums\WalletTransactionType;
use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Notifications\Payments\PayoutFailedNotification;
use App\Notifications\Payments\PayoutQueuedNotification;
use App\Support\PayoutBankSnapshot;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Payments\PromotionalBenefitService;
use App\Services\Wallet\ArtisanServiceFeeReserveService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayoutRequestService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private PaymentAuditLogger $audit,
        private FraudDetectionService $fraud,
        private PromotionalBenefitService $promotions,
        private ArtisanCashLimitService $cashLimit,
        private ArtisanServiceFeeReserveService $serviceFeeReserve,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function request(
        User $user,
        ArtisanProfile $profile,
        int $amountKobo,
        PayoutSpeed $speed,
        string $idempotencyKey,
        ?int $bankAccountId = null,
    ): array {
        $min = (int) config('payments.payout_min_kobo', 100000);
        if ($amountKobo < $min) {
            throw ValidationException::withMessages([
                'amount_kobo' => ["Minimum payout is {$min} kobo."],
            ]);
        }

        $existing = PayoutRequest::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
        if ($existing) {
            return $this->formatPayout($existing);
        }

        $bank = $this->resolvePayoutBank($profile, $bankAccountId);

        if (! $bank->is_verified) {
            throw ValidationException::withMessages([
                'bank' => ['Your bank account must be verified before withdrawal.'],
            ]);
        }

        $this->serviceFeeReserve->syncForUser($user);
        $wallet = $this->wallets->forUser($user)->fresh();
        abort_if($wallet === null, 500, 'Wallet unavailable.');

        $feeQuote = $this->cashLimit->quoteSettlementForProfile($profile);
        $payableKobo = (int) ($feeQuote['payable_kobo'] ?? 0);
        if ($payableKobo > 0) {
            throw ValidationException::withMessages([
                'settlement' => ['Pay outstanding platform service fees before withdrawing from your wallet.'],
                'settlement_payable_kobo' => [$payableKobo],
            ]);
        }

        if ($wallet->available_kobo < $amountKobo) {
            throw ValidationException::withMessages([
                'wallet' => ['Insufficient available balance.'],
            ]);
        }

        $feeKobo = $this->feeKobo($amountKobo, $speed, $user);
        $netKobo = max(0, $amountKobo - $feeKobo);
        $scheduledFor = $speed === PayoutSpeed::Standard
            ? now()->addDays((int) config('payments.payout_standard_delay_days', 4))
            : null;

        $requiresReview = $this->fraud->shouldReviewPayout($user, $amountKobo);

        return DB::transaction(function () use (
            $user,
            $profile,
            $wallet,
            $bank,
            $amountKobo,
            $feeKobo,
            $netKobo,
            $speed,
            $scheduledFor,
            $idempotencyKey,
            $requiresReview,
        ): array {
            if ($feeKobo === 0 && $this->promotions->hasFreeWithdrawal($user)) {
                $this->promotions->consumeFreeWithdrawal($user);
            }

            $this->ledger->debitAvailable(
                wallet: $wallet,
                amountKobo: $amountKobo,
                type: WalletTransactionType::Payout,
                idempotencyKey: 'payout:debit:'.$idempotencyKey,
                metadata: ['speed' => $speed->value],
            );

            $payout = PayoutRequest::query()->create([
                'artisan_profile_id' => $profile->id,
                'wallet_id' => $wallet->id,
                'amount_kobo' => $amountKobo,
                'fee_kobo' => $feeKobo,
                'net_kobo' => $netKobo,
                'speed' => $speed,
                'scheduled_for' => $scheduledFor,
                'status' => PayoutRequestStatus::Queued,
                'bank_snapshot' => PayoutBankSnapshot::fromAccount($bank),
                'idempotency_key' => $idempotencyKey,
                'requires_review' => $requiresReview,
            ]);

            $this->audit->log('payout.requested', $payout, $user->id, [
                'amount_kobo' => $amountKobo,
                'fee_kobo' => $feeKobo,
                'speed' => $speed->value,
            ]);

            PersistInboxThenPushNotifier::send($user, new PayoutQueuedNotification($payout));

            return $this->formatPayout($payout);
        });
    }

    public function feeKobo(int $amountKobo, PayoutSpeed $speed, ?User $user = null): int
    {
        if ($user && $this->promotions->hasFreeWithdrawal($user)) {
            return 0;
        }

        $pct = $speed === PayoutSpeed::Instant
            ? (float) config('payments.payout_instant_fee_percent', 4.5)
            : (float) config('payments.payout_standard_fee_percent', 5.5);

        return (int) round($amountKobo * ($pct / 100));
    }

    /**
     * @return array<string, mixed>
     */
    public function formatPayout(PayoutRequest $payout): array
    {
        return [
            'uuid' => $payout->uuid,
            'status' => $payout->status?->value ?? (string) $payout->status,
            'speed' => $payout->speed?->value ?? (string) $payout->speed,
            'amount_kobo' => $payout->amount_kobo,
            'fee_kobo' => $payout->fee_kobo,
            'net_kobo' => $payout->net_kobo,
            'scheduled_for' => $payout->scheduled_for?->toIso8601String(),
            'failure_reason' => $payout->failure_reason,
            'bank' => PayoutBankSnapshot::normalizeStored($payout->bank_snapshot),
            'requires_review' => (bool) $payout->requires_review,
            'processed_at' => $payout->processed_at?->toIso8601String(),
            'created_at' => $payout->created_at?->toIso8601String(),
        ];
    }

    public function listForProfile(ArtisanProfile $profile, int $perPage = 15)
    {
        return PayoutRequest::query()
            ->where('artisan_profile_id', $profile->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function findForProfile(ArtisanProfile $profile, string $uuid): ?PayoutRequest
    {
        return PayoutRequest::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('uuid', $uuid)
            ->first();
    }

    public function retry(User $user, ArtisanProfile $profile, PayoutRequest $failed): array
    {
        if ($failed->status !== PayoutRequestStatus::Failed) {
            throw ValidationException::withMessages(['payout' => ['Only failed payouts can be retried.']]);
        }

        return $this->request(
            user: $user,
            profile: $profile,
            amountKobo: $failed->amount_kobo,
            speed: $failed->speed ?? PayoutSpeed::Instant,
            idempotencyKey: 'retry:'.$failed->uuid.':'.now()->timestamp,
            bankAccountId: is_array($failed->bank_snapshot)
                ? (isset($failed->bank_snapshot['bank_account_id']) ? (int) $failed->bank_snapshot['bank_account_id'] : null)
                : null,
        );
    }

    private function resolvePayoutBank(ArtisanProfile $profile, ?int $bankAccountId): ArtisanBankAccount
    {
        if ($bankAccountId !== null) {
            $selected = ArtisanBankAccount::query()
                ->where('artisan_profile_id', $profile->id)
                ->where('id', $bankAccountId)
                ->first();

            if (! $selected instanceof ArtisanBankAccount) {
                throw ValidationException::withMessages([
                    'bank_account_id' => ['Selected payout bank account was not found.'],
                ]);
            }

            return $selected;
        }

        $bank = ArtisanBankAccount::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('is_default', true)
            ->first()
            ?? ArtisanBankAccount::query()
                ->where('artisan_profile_id', $profile->id)
                ->orderByDesc('id')
                ->first();

        if (! $bank instanceof ArtisanBankAccount) {
            throw ValidationException::withMessages([
                'bank' => ['Add a payout bank account before requesting withdrawal.'],
            ]);
        }

        return $bank;
    }
}
