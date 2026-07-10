<?php

namespace App\Services\Payments;

use App\Enums\WalletTransactionType;
use App\Models\PaymentGatewayTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WebhookEvent;
use App\Services\Payments\Gateway\PaymentGatewayManager;
use App\Services\Payments\Gateway\PaystackDriver;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TopUpService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private PaymentGatewayManager $gateways,
        private WalletLedgerService $ledger,
    ) {}

    public function initialize(User $user, int $amountKobo, string $idempotencyKey): array
    {
        $min = (int) config('payments.min_top_up_kobo', 10000);
        $max = (int) config('payments.max_top_up_kobo', 500000000);

        if ($amountKobo < $min || $amountKobo > $max) {
            throw ValidationException::withMessages([
                'amount_kobo' => ["Top-up amount must be between {$min} and {$max} kobo."],
            ]);
        }

        $wallet = $this->wallets->forUser($user);
        $reference = 'TU-'.Str::upper(Str::random(16));

        $existing = PaymentGatewayTransaction::query()
            ->where('reference', $reference)
            ->first();

        if ($existing) {
            return $this->formatGatewayTx($existing);
        }

        $driver = (string) config('payments.default_driver', 'paystack');
        $init = $this->gateways->driver($driver)->initializeTopUp(
            email: (string) ($user->email ?? ''),
            amountKobo: $amountKobo,
            reference: $reference,
            metadata: [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'idempotency_key' => $idempotencyKey,
            ],
        );

        $tx = PaymentGatewayTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'driver' => $driver,
            'purpose' => 'top_up',
            'reference' => $init['reference'],
            'amount_kobo' => $amountKobo,
            'status' => 'pending',
            'authorization_url' => $init['authorization_url'],
            'metadata' => ['idempotency_key' => $idempotencyKey],
        ]);

        return $this->formatGatewayTx($tx);
    }

    public function status(string $reference, User $user): array
    {
        $tx = PaymentGatewayTransaction::query()
            ->where('reference', $reference)
            ->whereHas('wallet', fn ($q) => $q->where('user_id', $user->id))
            ->firstOrFail();

        if ($tx->status === 'pending') {
            try {
                $this->verifyAndCredit($tx);
                $tx->refresh();
            } catch (\Throwable) {
                // Polling fallback — webhook may arrive later.
            }
        }

        return $this->formatGatewayTx($tx);
    }

    public function handleWebhook(string $payload, ?string $signature): void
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

        WebhookEvent::query()->create([
            'driver' => 'paystack',
            'event_id' => $eventId,
            'event_name' => $eventName,
            'payload_hash' => $payloadHash,
            'processed_at' => now(),
        ]);

        if ($eventName !== 'charge.success') {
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

        $this->verifyAndCredit($tx, $payload);
    }

    private function verifyAndCredit(PaymentGatewayTransaction $tx, ?string $payload = null): void
    {
        if ($tx->status === 'success') {
            return;
        }

        DB::transaction(function () use ($tx, $payload): void {
            $locked = PaymentGatewayTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'success') {
                return;
            }

            $driver = $this->gateways->driver($locked->driver);
            $verified = $driver->verify($locked->reference);

            if (($verified['status'] ?? '') !== 'success') {
                $locked->status = 'failed';
                $locked->save();

                return;
            }

            if ((int) $verified['amount_kobo'] !== (int) $locked->amount_kobo) {
                throw ValidationException::withMessages([
                    'amount' => ['Verified amount does not match initialized amount.'],
                ]);
            }

            $idempotencyKey = 'topup:'.$locked->reference;
            $this->ledger->creditAvailable(
                wallet: $locked->wallet,
                amountKobo: $locked->amount_kobo,
                type: WalletTransactionType::TopUp,
                reference: $locked,
                idempotencyKey: $idempotencyKey,
                metadata: ['reference' => $locked->reference],
            );

            $locked->status = 'success';
            $locked->external_reference = $verified['reference'] ?? $locked->reference;
            $locked->payload_hash = $payload ? hash('sha256', $payload) : $locked->payload_hash;
            $locked->paid_at = now();
            $locked->save();
        });
    }

    private function formatGatewayTx(PaymentGatewayTransaction $tx): array
    {
        return [
            'reference' => $tx->reference,
            'authorization_url' => $tx->authorization_url,
            'amount_kobo' => $tx->amount_kobo,
            'status' => $tx->status,
            'driver' => $tx->driver,
            'purpose' => $tx->purpose,
            'paid_at' => $tx->paid_at?->toIso8601String(),
        ];
    }
}
