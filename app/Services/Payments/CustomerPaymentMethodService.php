<?php

namespace App\Services\Payments;

use App\Models\CustomerPaymentMethod;
use App\Models\PaymentGatewayTransaction;
use App\Models\User;
use App\Enums\WalletTransactionType;
use App\Services\Payments\Gateway\PaystackDriver;
use App\Services\Wallet\ArtisanServiceFeeReserveService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerPaymentMethodService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private PaystackDriver $paystack,
        private PaymentAuditLogger $audit,
        private ArtisanServiceFeeReserveService $serviceFeeReserve,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listForUser(User $user): array
    {
        return CustomerPaymentMethod::query()
            ->where('user_id', $user->id)
            ->whereNull('deactivated_at')
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CustomerPaymentMethod $m) => $this->formatMethod($m))
            ->all();
    }

    public function defaultForUser(User $user): ?CustomerPaymentMethod
    {
        return CustomerPaymentMethod::query()
            ->where('user_id', $user->id)
            ->whereNull('deactivated_at')
            ->where('reusable', true)
            ->where('is_default', true)
            ->first()
            ?? CustomerPaymentMethod::query()
                ->where('user_id', $user->id)
                ->whereNull('deactivated_at')
                ->where('reusable', true)
                ->orderByDesc('id')
                ->first();
    }

    /**
     * Initialize a card-only Paystack checkout. Amount is credited to the wallet like a top-up
     * so the customer is not charged without receiving balance.
     *
     * @return array<string, mixed>
     */
    public function initializeSaveCard(User $user, string $idempotencyKey, ?string $callbackUrl = null): array
    {
        $amountKobo = (int) config('payments.min_top_up_kobo', 50000);
        $wallet = $this->wallets->forUser($user);

        $existing = PaymentGatewayTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('idempotency_key', $idempotencyKey)
            ->whereIn('status', ['pending', 'success'])
            ->first();

        if ($existing) {
            return $this->formatGatewayTx($existing);
        }

        $feeKobo = 0;
        $grossKobo = $amountKobo + $feeKobo;
        $reference = 'SC-'.Str::upper(Str::random(16));
        $driver = (string) config('payments.default_driver', 'paystack');
        $resolvedCallback = $this->resolveCallbackUrl($callbackUrl);

        $init = $this->paystack->initializeCardAuthorization(
            email: $this->paystackEmailFor($user),
            amountKobo: $grossKobo,
            reference: $reference,
            metadata: [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'idempotency_key' => $idempotencyKey,
                'purpose' => 'save_card',
                'net_amount_kobo' => $amountKobo,
                'fee_kobo' => $feeKobo,
            ],
            callbackUrl: $resolvedCallback,
        );

        $tx = PaymentGatewayTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'driver' => $driver,
            'purpose' => 'save_card',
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
                'purpose' => 'save_card',
            ],
        ]);

        $this->audit->log('payment_method.save_initialized', $tx, $user, [
            'reference' => $tx->reference,
            'amount_kobo' => $amountKobo,
        ]);

        return $this->formatGatewayTx($tx);
    }

    /**
     * @return array{result: array<string, mixed>, newly_saved: bool, payment_method?: array<string, mixed>|null}
     */
    public function verifySaveCard(string $reference, User $user): array
    {
        $tx = $this->findOwnedTransaction($reference, $user, 'save_card');
        $wasSuccess = $tx->status === 'success';

        $result = $this->verifyAndPersistSaveCard($tx, $user);

        return [
            'result' => $result['gateway'],
            'newly_saved' => ! $wasSuccess && ($result['payment_method'] !== null),
            'payment_method' => $result['payment_method'],
        ];
    }

    /**
     * @return array{gateway: array<string, mixed>, payment_method: array<string, mixed>|null}
     */
    public function verifyAndPersistSaveCard(PaymentGatewayTransaction $tx, ?User $user = null, ?string $payload = null): array
    {
        if ($tx->purpose !== 'save_card') {
            throw ValidationException::withMessages([
                'payment' => ['Not a save-card transaction.'],
            ]);
        }

        $owner = $user ?? $tx->wallet?->user;
        if (! $owner instanceof User) {
            throw ValidationException::withMessages(['payment' => ['Wallet owner not found.']]);
        }

        if ($tx->status === 'failed') {
            throw ValidationException::withMessages([
                'payment' => ['Payment was not completed.'],
            ]);
        }

        $verified = $this->paystack->verify($tx->reference);
        $rawVerify = $verified['raw'] ?? $verified;
        $gatewayStatus = strtolower((string) ($verified['status'] ?? ''));

        if ($gatewayStatus !== 'success') {
            if (in_array($gatewayStatus, ['failed', 'reversed'], true)) {
                $this->markFailed($tx, is_array($rawVerify) ? ($rawVerify['data'] ?? $rawVerify) : [], $payload);
                throw ValidationException::withMessages([
                    'payment' => ['Payment was not completed.'],
                ]);
            }

            $this->persistVerificationState($tx, 'pending', $rawVerify, $payload);

            return [
                'gateway' => $this->formatGatewayTx($tx->fresh()),
                'payment_method' => null,
            ];
        }

        $paidKobo = (int) ($verified['amount_kobo'] ?? 0);
        $metadata = is_array($tx->metadata) ? $tx->metadata : [];
        $grossKobo = (int) ($metadata['gross_amount_kobo'] ?? $tx->amount_kobo);
        if ($paidKobo < $grossKobo) {
            throw ValidationException::withMessages([
                'payment' => ['Paid amount does not match the initialized amount.'],
            ]);
        }

        $authorization = is_array($verified['authorization'] ?? null) ? $verified['authorization'] : null;
        if (! is_array($authorization) || empty($authorization['authorization_code'])) {
            throw ValidationException::withMessages([
                'payment' => ['Card authorization was not returned. Please try another card.'],
            ]);
        }
        if (! ($authorization['reusable'] ?? false)) {
            throw ValidationException::withMessages([
                'payment' => ['This card cannot be saved for recurring payments. Please use a different card.'],
            ]);
        }

        $method = null;

        DB::transaction(function () use ($tx, $payload, $verified, $rawVerify, $owner, $authorization, &$method): void {
            $locked = PaymentGatewayTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'success') {
                $idempotencyKey = 'save_card:credit:'.$locked->reference;
                $this->ledger->creditAvailable(
                    wallet: $locked->wallet,
                    amountKobo: $locked->amount_kobo,
                    type: WalletTransactionType::TopUp,
                    reference: $locked,
                    idempotencyKey: $idempotencyKey,
                    metadata: [
                        'reference' => $locked->reference,
                        'purpose' => 'save_card',
                        'fee_kobo' => (int) (($locked->metadata['fee_kobo'] ?? 0)),
                        'gross_amount_kobo' => (int) (($locked->metadata['gross_amount_kobo'] ?? $locked->amount_kobo)),
                    ],
                );

                $meta = is_array($locked->metadata) ? $locked->metadata : [];
                $meta['raw_verify'] = $this->scrubAuthorizationFromRaw($rawVerify);

                $locked->status = 'success';
                $locked->external_reference = $verified['reference'] ?? $locked->reference;
                $locked->payload_hash = $payload ? hash('sha256', $payload) : $locked->payload_hash;
                $locked->metadata = $meta;
                $locked->paid_at = isset($verified['paid_at']) ? Carbon::parse($verified['paid_at']) : now();
                $locked->save();
            }

            $method = $this->persistAuthorization($owner, $authorization, $locked->reference, $locked->driver);
        });

        $wallet = $tx->fresh(['wallet.user.artisanProfile'])?->wallet;
        if ($wallet?->user) {
            $this->serviceFeeReserve->syncForUser($wallet->user);
        }

        $this->audit->log('payment_method.saved', $method, $owner, [
            'last4' => $method?->last4,
            'brand' => $method?->brand,
            'reference' => $tx->reference,
        ]);

        return [
            'gateway' => $this->formatGatewayTx($tx->fresh()),
            'payment_method' => $method ? $this->formatMethod($method) : null,
        ];
    }

    public function deactivate(User $user, string $uuid): void
    {
        $method = CustomerPaymentMethod::query()
            ->where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->whereNull('deactivated_at')
            ->firstOrFail();

        $wasDefault = $method->is_default;
        $method->update([
            'deactivated_at' => now(),
            'is_default' => false,
        ]);

        if ($wasDefault) {
            $next = CustomerPaymentMethod::query()
                ->where('user_id', $user->id)
                ->whereNull('deactivated_at')
                ->where('reusable', true)
                ->orderByDesc('id')
                ->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        $this->audit->log('payment_method.deactivated', $method, $user, [
            'last4' => $method->last4,
            'brand' => $method->brand,
        ]);
    }

    /**
     * Charge a saved card and credit the customer's wallet (idempotent).
     *
     * @return array{credited: bool, reference: string, amount_kobo: int}
     */
    public function chargeAuthorizationToWallet(
        User $user,
        CustomerPaymentMethod $method,
        int $amountKobo,
        string $idempotencyKey,
        array $metadata = [],
    ): array {
        if ((int) $method->user_id !== (int) $user->id || ! $method->isActive()) {
            throw ValidationException::withMessages([
                'payment_method' => ['Saved card is not available.'],
            ]);
        }

        if ($amountKobo <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['Amount must be positive.'],
            ]);
        }

        $wallet = $this->wallets->forUser($user);

        $existing = PaymentGatewayTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('idempotency_key', $idempotencyKey)
            ->whereIn('status', ['pending', 'success'])
            ->first();

        if ($existing && $existing->status === 'success') {
            return [
                'credited' => true,
                'reference' => (string) $existing->reference,
                'amount_kobo' => (int) $existing->amount_kobo,
            ];
        }

        $reference = $existing?->reference ?? ('RB-'.Str::upper(Str::random(16)));
        $tx = $existing ?? PaymentGatewayTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'driver' => $method->driver,
            'purpose' => 'recurring_billing',
            'idempotency_key' => $idempotencyKey,
            'reference' => $reference,
            'amount_kobo' => $amountKobo,
            'status' => 'pending',
            'authorization_url' => null,
            'metadata' => array_merge($metadata, [
                'payment_method_uuid' => $method->uuid,
                'purpose' => 'recurring_billing',
                'gross_amount_kobo' => $amountKobo,
                'fee_kobo' => 0,
            ]),
        ]);

        try {
            $charged = $this->paystack->chargeAuthorization(
                authorizationCode: $method->authorization_code,
                email: $this->paystackEmailFor($user),
                amountKobo: $amountKobo,
                reference: (string) $tx->reference,
                metadata: array_merge($metadata, [
                    'user_id' => $user->id,
                    'purpose' => 'recurring_billing',
                ]),
            );
        } catch (\Throwable $e) {
            $this->markFailed($tx, ['message' => $e->getMessage()]);
            throw $e;
        }

        $status = strtolower((string) ($charged['status'] ?? ''));
        if ($status !== 'success') {
            $this->markFailed($tx, is_array($charged['raw'] ?? null) ? ($charged['raw']['data'] ?? $charged['raw']) : $charged);
            throw ValidationException::withMessages([
                'payment' => ['Card charge failed. Please update your card or top up your wallet.'],
            ]);
        }

        DB::transaction(function () use ($tx, $charged, $amountKobo): void {
            $locked = PaymentGatewayTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'success') {
                return;
            }

            $this->ledger->creditAvailable(
                wallet: $locked->wallet,
                amountKobo: $amountKobo,
                type: WalletTransactionType::TopUp,
                reference: $locked,
                idempotencyKey: 'recurring_billing:credit:'.$locked->reference,
                metadata: [
                    'reference' => $locked->reference,
                    'purpose' => 'recurring_billing',
                ],
            );

            $meta = is_array($locked->metadata) ? $locked->metadata : [];
            $meta['raw_charge'] = $this->scrubAuthorizationFromRaw($charged['raw'] ?? $charged);

            $locked->status = 'success';
            $locked->external_reference = $charged['reference'] ?? $locked->reference;
            $locked->metadata = $meta;
            $locked->paid_at = isset($charged['paid_at']) ? Carbon::parse($charged['paid_at']) : now();
            $locked->save();
        });

        $this->audit->log('payment_method.charged', $method, $user, [
            'amount_kobo' => $amountKobo,
            'reference' => $tx->reference,
            'last4' => $method->last4,
        ]);

        return [
            'credited' => true,
            'reference' => (string) $tx->fresh()->reference,
            'amount_kobo' => $amountKobo,
        ];
    }

    public function handleWebhookTransaction(PaymentGatewayTransaction $tx, ?string $payload = null): void
    {
        if ($tx->purpose === 'save_card' && $tx->status !== 'success') {
            $user = $tx->wallet?->user;
            if ($user instanceof User) {
                $this->verifyAndPersistSaveCard($tx, $user, $payload);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $authorization
     */
    private function persistAuthorization(
        User $user,
        array $authorization,
        string $gatewayReference,
        string $driver,
    ): CustomerPaymentMethod {
        $signature = isset($authorization['signature']) ? (string) $authorization['signature'] : null;
        $code = (string) $authorization['authorization_code'];

        $existing = null;
        if ($signature) {
            $existing = CustomerPaymentMethod::query()
                ->where('user_id', $user->id)
                ->where('signature', $signature)
                ->whereNull('deactivated_at')
                ->first();
        }

        if ($existing) {
            $existing->update([
                'authorization_code' => $code,
                'last4' => (string) ($authorization['last4'] ?? $existing->last4),
                'brand' => isset($authorization['brand']) ? (string) $authorization['brand'] : $existing->brand,
                'bank' => isset($authorization['bank']) ? (string) $authorization['bank'] : $existing->bank,
                'exp_month' => isset($authorization['exp_month']) ? (int) $authorization['exp_month'] : $existing->exp_month,
                'exp_year' => isset($authorization['exp_year']) ? (int) $authorization['exp_year'] : $existing->exp_year,
                'reusable' => (bool) ($authorization['reusable'] ?? true),
                'is_default' => true,
                'driver' => $driver,
            ]);
            CustomerPaymentMethod::query()
                ->where('user_id', $user->id)
                ->where('id', '!=', $existing->id)
                ->whereNull('deactivated_at')
                ->update(['is_default' => false]);

            return $existing->fresh();
        }

        CustomerPaymentMethod::query()
            ->where('user_id', $user->id)
            ->whereNull('deactivated_at')
            ->update(['is_default' => false]);

        return CustomerPaymentMethod::query()->create([
            'user_id' => $user->id,
            'driver' => $driver,
            'authorization_code' => $code,
            'signature' => $signature,
            'last4' => (string) ($authorization['last4'] ?? '0000'),
            'brand' => isset($authorization['brand']) ? (string) $authorization['brand'] : null,
            'bank' => isset($authorization['bank']) ? (string) $authorization['bank'] : null,
            'exp_month' => isset($authorization['exp_month']) ? (int) $authorization['exp_month'] : null,
            'exp_year' => isset($authorization['exp_year']) ? (int) $authorization['exp_year'] : null,
            'reusable' => (bool) ($authorization['reusable'] ?? true),
            'is_default' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMethod(CustomerPaymentMethod $method): array
    {
        return [
            'uuid' => $method->uuid,
            'brand' => $method->brand,
            'last4' => $method->last4,
            'bank' => $method->bank,
            'exp_month' => $method->exp_month,
            'exp_year' => $method->exp_year,
            'is_default' => (bool) $method->is_default,
            'reusable' => (bool) $method->reusable,
            'created_at' => optional($method->created_at)?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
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
            'status' => $tx->status,
            'driver' => $tx->driver,
            'purpose' => $tx->purpose,
            'paid_at' => optional($tx->paid_at)?->toIso8601String(),
        ];
    }

    private function findOwnedTransaction(string $reference, User $user, string $purpose): PaymentGatewayTransaction
    {
        return PaymentGatewayTransaction::query()
            ->where('reference', $reference)
            ->where('purpose', $purpose)
            ->whereHas('wallet', fn ($q) => $q->where('user_id', $user->id))
            ->firstOrFail();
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
        $metadata['raw_verify'] = $this->scrubAuthorizationFromRaw($rawVerify);

        $tx->update([
            'status' => $status,
            'metadata' => $metadata,
            'payload_hash' => $payload ? hash('sha256', $payload) : $tx->payload_hash,
        ]);
    }

    private function scrubAuthorizationFromRaw(mixed $raw): mixed
    {
        if (! is_array($raw)) {
            return $raw;
        }

        $copy = $raw;
        if (isset($copy['data']['authorization']['authorization_code'])) {
            $copy['data']['authorization']['authorization_code'] = '[redacted]';
        }
        if (isset($copy['authorization']['authorization_code'])) {
            $copy['authorization']['authorization_code'] = '[redacted]';
        }

        return $copy;
    }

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
