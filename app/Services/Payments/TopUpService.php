<?php

namespace App\Services\Payments;

use App\Enums\WalletTransactionType;
use App\Models\PaymentGatewayTransaction;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\Payments\Gateway\PaymentGatewayManager;
use App\Services\Payments\Gateway\PaystackDriver;
use App\Services\Wallet\ArtisanServiceFeeReserveService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TopUpService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private PaymentGatewayManager $gateways,
        private WalletLedgerService $ledger,
        private ArtisanServiceFeeReserveService $serviceFeeReserve,
    ) {}

    public function initialize(User $user, int $amountKobo, string $idempotencyKey, ?string $callbackUrl = null): array
    {
        $min = (int) config('payments.min_top_up_kobo', 50000);
        $max = (int) config('payments.max_top_up_kobo', 500000000);

        if ($amountKobo < $min || $amountKobo > $max) {
            $minNgn = number_format($min / 100);
            $maxNgn = number_format($max / 100);
            throw ValidationException::withMessages([
                'amount_kobo' => ["Top-up amount must be between ₦{$minNgn} and ₦{$maxNgn}."],
            ]);
        }

        $wallet = $this->wallets->forUser($user);

        $existing = PaymentGatewayTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('idempotency_key', $idempotencyKey)
            ->whereIn('status', ['pending', 'success'])
            ->first();

        if ($existing) {
            return $this->formatGatewayTx($existing);
        }

        $feeKobo = $this->topUpFeeKobo($amountKobo);
        $grossKobo = $amountKobo + $feeKobo;

        $reference = 'TU-'.Str::upper(Str::random(16));
        $driver = (string) config('payments.default_driver', 'paystack');
        $resolvedCallback = $this->resolveCallbackUrl($callbackUrl);
        $init = $this->gateways->driver($driver)->initializeTopUp(
            email: $this->paystackEmailFor($user),
            amountKobo: $grossKobo,
            reference: $reference,
            metadata: [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'idempotency_key' => $idempotencyKey,
                'net_amount_kobo' => $amountKobo,
                'fee_kobo' => $feeKobo,
            ],
            callbackUrl: $resolvedCallback,
        );

        $tx = PaymentGatewayTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'driver' => $driver,
            'purpose' => 'top_up',
            'idempotency_key' => $idempotencyKey,
            'reference' => $init['reference'],
            'amount_kobo' => $amountKobo,
            'status' => 'pending',
            'authorization_url' => $init['authorization_url'],
            'metadata' => [
                'idempotency_key' => $idempotencyKey,
                'net_amount_kobo' => $amountKobo,
                'fee_kobo' => $feeKobo,
                'gross_amount_kobo' => $grossKobo,
            ],
        ]);

        return $this->formatGatewayTx($tx);
    }

    public function status(string $reference, User $user): array
    {
        $tx = $this->findOwnedTransaction($reference, $user);

        return $this->formatGatewayTx($tx);
    }

    /**
     * Verify a pending top-up with Paystack and credit the wallet when successful.
     *
     * @return array{result: array<string, mixed>, newly_credited: bool}
     */
    public function verify(string $reference, User $user): array
    {
        $tx = $this->findOwnedTransaction($reference, $user);
        $wasSettled = $tx->status === 'success';

        $result = $this->verifyAndCredit($tx);

        return [
            'result' => $result,
            'newly_credited' => ! $wasSettled && $result['status'] === 'success',
        ];
    }

    public function handleWebhook(string $payload, ?string $signature, ?CustomerPaymentMethodService $paymentMethods = null): void
    {
        if (! PaystackDriver::verifyWebhookSignature($payload, $signature)) {
            abort(401, 'Invalid webhook signature');
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return;
        }

        $eventName = (string) ($event['event'] ?? '');
        $eventId = (string) ($event['id'] ?? hash('sha256', $payload));
        $payloadHash = hash('sha256', $payload);

        if (WebhookEvent::query()->where('driver', 'paystack')->where('event_id', $eventId)->exists()) {
            return;
        }

        $data = $event['data'] ?? [];
        $reference = (string) ($data['reference'] ?? '');

        if ($reference === '') {
            return;
        }

        $tx = PaymentGatewayTransaction::query()->where('reference', $reference)->first();
        if (! $tx) {
            return;
        }

        if ($eventName === 'charge.success') {
            if ($tx->purpose === 'save_card' && $paymentMethods instanceof CustomerPaymentMethodService) {
                $paymentMethods->handleWebhookTransaction($tx, $payload);
            } elseif ($tx->purpose === 'top_up') {
                $this->verifyAndCredit($tx, $payload);
            }
            // recurring_billing is settled synchronously via charge_authorization.
        } elseif ($eventName === 'charge.failed') {
            $this->markFailed($tx, $data, $payload);
        } else {
            return;
        }

        WebhookEvent::query()->create([
            'driver' => 'paystack',
            'event_id' => $eventId,
            'event_name' => $eventName,
            'payload_hash' => $payloadHash,
            'processed_at' => now(),
        ]);
    }

    /**
     * Reconcile a stale pending transaction by verifying with Paystack.
     */
    public function reconcilePending(PaymentGatewayTransaction $tx): bool
    {
        if ($tx->status !== 'pending') {
            return false;
        }

        try {
            $result = $this->verifyAndCredit($tx);

            return $result['status'] === 'success';
        } catch (\Throwable $e) {
            Log::warning('Payment reconciliation failed', [
                'reference' => $tx->reference,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Reconcile recent pending top-ups for a user (wallet open / backstop).
     *
     * @return array{reconciled: int, references: list<string>}
     */
    public function reconcilePendingForUser(User $user, ?string $reference = null): array
    {
        if ($reference !== null && $reference !== '') {
            try {
                $tx = $this->findOwnedTransaction($reference, $user);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
                return ['reconciled' => 0, 'references' => []];
            }

            if ($this->reconcilePending($tx)) {
                return ['reconciled' => 1, 'references' => [(string) $tx->fresh()->reference]];
            }

            return ['reconciled' => 0, 'references' => []];
        }

        $wallet = $this->wallets->forUser($user);
        $lookbackHours = max(1, (int) config('payments.reconciliation_lookback_hours', 48));

        $pending = PaymentGatewayTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('purpose', 'top_up')
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subHours($lookbackHours))
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $references = [];
        if ($pending->isEmpty()) {
            return [
                'reconciled' => 0,
                'references' => $references,
            ];
        }

        foreach ($pending as $tx) {
            if ($this->reconcilePending($tx)) {
                $references[] = (string) $tx->fresh()->reference;
            }
        }

        return [
            'reconciled' => count($references),
            'references' => $references,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyAndCredit(PaymentGatewayTransaction $tx, ?string $payload = null): array
    {
        if ($tx->status === 'success') {
            return $this->formatGatewayTx($tx);
        }

        if ($tx->status === 'failed') {
            throw ValidationException::withMessages([
                'payment' => ['Payment was not completed.'],
            ]);
        }

        $driver = $this->gateways->driver($tx->driver);
        $verified = $driver->verify($tx->reference);
        $rawVerify = $verified['raw'] ?? $verified;
        $gatewayStatus = strtolower((string) ($verified['status'] ?? ''));

        if ($gatewayStatus !== 'success') {
            if ($this->isDefinitiveGatewayFailure($gatewayStatus)) {
                $this->persistVerificationState($tx, 'failed', $rawVerify, $payload);

                throw ValidationException::withMessages([
                    'payment' => [$this->paymentFailureReason($verified)],
                ]);
            }

            // Abandoned / ongoing / processing — keep pending so the client can retry.
            $this->persistVerificationState($tx, 'pending', $rawVerify, $payload);

            return $this->formatGatewayTx($tx->fresh());
        }

        $paidKobo = (int) ($verified['amount_kobo'] ?? 0);
        $metadata = is_array($tx->metadata) ? $tx->metadata : [];
        $grossKobo = (int) ($metadata['gross_amount_kobo'] ?? $tx->amount_kobo);
        if ($paidKobo < $grossKobo) {
            throw ValidationException::withMessages([
                'payment' => ['Paid amount does not match the initialized amount.'],
            ]);
        }

        DB::transaction(function () use ($tx, $payload, $verified, $rawVerify): void {
            $locked = PaymentGatewayTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'success') {
                return;
            }

            if ($locked->status === 'failed') {
                throw ValidationException::withMessages([
                    'payment' => ['Payment was not completed.'],
                ]);
            }

            $idempotencyKey = 'topup:'.$locked->reference;
            $this->ledger->creditAvailable(
                wallet: $locked->wallet,
                amountKobo: $locked->amount_kobo,
                type: WalletTransactionType::TopUp,
                reference: $locked,
                idempotencyKey: $idempotencyKey,
                metadata: [
                    'reference' => $locked->reference,
                    'fee_kobo' => (int) (($locked->metadata['fee_kobo'] ?? 0)),
                    'gross_amount_kobo' => (int) (($locked->metadata['gross_amount_kobo'] ?? $locked->amount_kobo)),
                ],
            );

            $metadata = is_array($locked->metadata) ? $locked->metadata : [];
            $metadata['raw_verify'] = $rawVerify;

            $locked->status = 'success';
            $locked->external_reference = $verified['reference'] ?? $locked->reference;
            $locked->payload_hash = $payload ? hash('sha256', $payload) : $locked->payload_hash;
            $locked->metadata = $metadata;
            $locked->paid_at = isset($verified['paid_at']) ? Carbon::parse($verified['paid_at']) : now();
            $locked->save();
        });

        $wallet = $tx->fresh(['wallet.user.artisanProfile'])?->wallet;
        if ($wallet?->user) {
            $this->serviceFeeReserve->syncForUser($wallet->user);
        }

        return $this->formatGatewayTx($tx->fresh());
    }

    private function isDefinitiveGatewayFailure(string $gatewayStatus): bool
    {
        return in_array($gatewayStatus, ['failed', 'reversed'], true);
    }

    private function markFailed(PaymentGatewayTransaction $tx, array $data, ?string $payload = null): void
    {
        DB::transaction(function () use ($tx, $data, $payload): void {
            $locked = PaymentGatewayTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'success') {
                return;
            }

            $metadata = is_array($locked->metadata) ? $locked->metadata : [];
            $metadata['failure'] = [
                'gateway_message' => $data['gateway_response'] ?? $data['message'] ?? null,
                'status' => $data['status'] ?? 'failed',
            ];

            $locked->status = 'failed';
            $locked->metadata = $metadata;
            $locked->payload_hash = $payload ? hash('sha256', $payload) : $locked->payload_hash;
            $locked->save();
        });
    }

    private function persistVerificationState(PaymentGatewayTransaction $tx, string $status, mixed $rawVerify, ?string $payload): void
    {
        $metadata = is_array($tx->metadata) ? $tx->metadata : [];
        $metadata['raw_verify'] = $rawVerify;

        $tx->update([
            'status' => $status,
            'metadata' => $metadata,
            'payload_hash' => $payload ? hash('sha256', $payload) : $tx->payload_hash,
        ]);
    }

    private function paymentFailureReason(array $verification): string
    {
        $raw = $verification['raw'] ?? [];
        if (is_array($raw)) {
            $message = $raw['message'] ?? $raw['data']['gateway_response'] ?? null;
            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return 'Payment was not completed.';
    }

    private function findOwnedTransaction(string $reference, User $user): PaymentGatewayTransaction
    {
        return PaymentGatewayTransaction::query()
            ->where('reference', $reference)
            ->whereHas('wallet', fn ($q) => $q->where('user_id', $user->id))
            ->firstOrFail();
    }

    private function formatGatewayTx(PaymentGatewayTransaction $tx): array
    {
        $metadata = is_array($tx->metadata) ? $tx->metadata : [];
        $feeKobo = (int) ($metadata['fee_kobo'] ?? 0);
        $grossKobo = (int) ($metadata['gross_amount_kobo'] ?? ($tx->amount_kobo + $feeKobo));

        return [
            'reference' => $tx->reference,
            'authorization_url' => $tx->authorization_url,
            'amount_kobo' => $tx->amount_kobo,
            'fee_kobo' => $feeKobo,
            'gross_amount_kobo' => $grossKobo,
            'top_up_fee_percent' => (float) config('payments.top_up_fee_percent', 0),
            'status' => $tx->status,
            'driver' => $tx->driver,
            'purpose' => $tx->purpose,
            'paid_at' => $tx->paid_at?->toIso8601String(),
        ];
    }

    private function topUpFeeKobo(int $netAmountKobo): int
    {
        $percent = (float) config('payments.top_up_fee_percent', 0);
        if ($percent <= 0 || $netAmountKobo <= 0) {
            return 0;
        }

        return (int) round($netAmountKobo * $percent / 100);
    }

    /** Paystack rejects missing or malformed emails — use a stable synthetic address when needed. */
    private function paystackEmailFor(User $user): string
    {
        $email = trim((string) ($user->email ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return 'wallet.'.$user->id.'@iseowoapp.com';
    }

    private function resolveCallbackUrl(?string $callbackUrl): ?string
    {
        if ($callbackUrl === null || trim($callbackUrl) === '') {
            return null;
        }

        $trimmed = trim($callbackUrl);
        if (! $this->isAllowedCallbackUrl($trimmed)) {
            throw ValidationException::withMessages([
                'callback_url' => ['Invalid payment callback URL.'],
            ]);
        }

        return $trimmed;
    }

    private function isAllowedCallbackUrl(string $url): bool
    {
        if (preg_match('#^iseowomobile(?:-beta)?://wallet/(?:top-up|payment-methods)/callback(?:\?|$|/)#i', $url)) {
            return true;
        }

        foreach ($this->allowedHttpsCallbackHosts() as $host) {
            $quoted = preg_quote($host, '#');
            if (preg_match('#^https://'.$quoted.'/wallet/(?:top-up|payment-methods)/callback(?:\?|$|/)#i', $url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function allowedHttpsCallbackHosts(): array
    {
        $fromConfig = array_map(
            static fn ($host): string => strtolower(trim((string) $host)),
            (array) config('deeplink.hosts', []),
        );

        $fromDefaultCallback = parse_url((string) config('payments.top_up_callback_url', ''), PHP_URL_HOST);
        $defaults = [
            'iseowoapp.com',
            'www.iseowoapp.com',
            'test.iseowoapp.com',
            is_string($fromDefaultCallback) ? strtolower($fromDefaultCallback) : '',
        ];

        return array_values(array_unique(array_filter([...$fromConfig, ...$defaults])));
    }
}
