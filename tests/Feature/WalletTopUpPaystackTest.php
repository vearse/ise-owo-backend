<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PaymentGatewayTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WebhookEvent;
use App\Services\Payments\TopUpService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WalletTopUpPaystackTest extends TestCase
{
    use RefreshDatabase;

    private const PAYSTACK_SECRET = 'sk_test_wallet_topup';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.paystack.secret' => self::PAYSTACK_SECRET,
      'payments.top_up_callback_url' => 'https://iseowoapp.com/wallet/top-up/callback',
        ]);
    }

    public function test_initialize_requires_idempotency_key(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['idempotency_key']);
    }

    public function test_initialize_accepts_minimum_top_up_amount(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-MIN500TEST01',
                    'authorization_url' => 'https://checkout.paystack.com/min',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 50_000,
            'idempotency_key' => 'min-500-key',
        ])->assertCreated()
            ->assertJsonPath('data.amount_kobo', 50_000);
    }

    public function test_initialize_charges_top_up_fee_on_paystack_amount(): void
    {
        config(['payments.top_up_fee_percent' => 1.5]);

        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-FEETEST123456',
                    'authorization_url' => 'https://checkout.paystack.com/fee',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'top-up-fee-key',
        ])->assertCreated()
            ->assertJsonPath('data.amount_kobo', 100_000)
            ->assertJsonPath('data.fee_kobo', 1_500)
            ->assertJsonPath('data.gross_amount_kobo', 101_500)
            ->assertJsonPath('data.top_up_fee_percent', 1.5);

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'transaction/initialize')) {
                return false;
            }
            $body = $request->data();

            return (int) ($body['amount'] ?? 0) === 101_500;
        });
    }

    public function test_initialize_rejects_below_minimum_top_up(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 49_999,
            'idempotency_key' => 'below-min-key',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['amount_kobo']);
    }

    public function test_initialize_is_idempotent_for_same_key(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-TESTREF1234567',
                    'authorization_url' => 'https://checkout.paystack.com/test',
                ],
            ], 200),
        ]);

        $payload = [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'client-key-001',
        ];

        $first = $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', $payload)
            ->assertCreated()
            ->json('data');

        $second = $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', $payload)
            ->assertCreated()
            ->json('data');

        $this->assertSame($first['reference'], $second['reference']);
        $this->assertSame(1, PaymentGatewayTransaction::query()->count());
        Http::assertSentCount(1);
    }

    public function test_initialize_sends_callback_url_to_paystack(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-CALLBACKTEST01',
                    'authorization_url' => 'https://checkout.paystack.com/cb',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'cb-key-1',
        ])->assertCreated();

        Http::assertSent(function ($request): bool {
            $body = $request->data();

            return str_contains((string) ($body['callback_url'] ?? ''), 'https://iseowoapp.com/wallet/top-up/callback')
                && str_contains((string) ($body['callback_url'] ?? ''), 'reference=');
        });
    }

    public function test_initialize_accepts_mobile_deeplink_callback_url(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-MOBILECBTEST1',
                    'authorization_url' => 'https://checkout.paystack.com/mobile',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'mobile-cb-key',
            'callback_url' => 'iseowomobile://wallet/top-up/callback',
        ])->assertCreated();

        Http::assertSent(function ($request): bool {
            $body = $request->data();

            return str_starts_with((string) ($body['callback_url'] ?? ''), 'iseowomobile://wallet/top-up/callback?reference=');
        });
    }

    public function test_initialize_rejects_untrusted_callback_url(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'bad-cb-key',
            'callback_url' => 'https://evil.example/wallet/top-up/callback',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['callback_url']);
    }

    public function test_initialize_rejects_expo_dev_callback_url(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'exp-cb-key',
            'callback_url' => 'exp://127.0.0.1:8081/--/wallet/top-up/callback',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['callback_url']);
    }

    public function test_initialize_accepts_staging_https_callback_url(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-STAGINGCBTEST',
                    'authorization_url' => 'https://checkout.paystack.com/staging',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'staging-cb-key',
            'callback_url' => 'https://test.iseowoapp.com/wallet/top-up/callback',
        ])->assertCreated();
    }

    public function test_initialize_accepts_beta_deeplink_callback_url(): void
    {
        $user = User::factory()->create(['pin_hash' => '123456']);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'TU-BETACBTEST01',
                    'authorization_url' => 'https://checkout.paystack.com/beta',
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 100_000,
            'idempotency_key' => 'beta-cb-key',
            'callback_url' => 'iseowomobile-beta://wallet/top-up/callback',
        ])->assertCreated();
    }

    public function test_verify_success_credits_wallet_once(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                    'paid_at' => now()->toIso8601String(),
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson("/api/v1/wallet/top-up/{$tx->reference}/verify")
            ->assertCreated()
            ->assertJsonPath('data.status', 'success');

        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($tx->amount_kobo, $wallet->fresh()->available_kobo);

        $this->actingAs($user)->postJson("/api/v1/wallet/top-up/{$tx->reference}/verify")
            ->assertOk()
            ->assertJsonPath('data.status', 'success');

        $this->assertSame($tx->amount_kobo, $wallet->fresh()->available_kobo);
        $this->assertSame(1, $wallet->transactions()->count());
    }

    public function test_verify_failure_marks_transaction_failed_without_credit(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'failed',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson("/api/v1/wallet/top-up/{$tx->reference}/verify")
            ->assertStatus(422);

        $tx->refresh();
        $this->assertSame('failed', $tx->status);

        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(0, $wallet->available_kobo);
    }

    public function test_verify_rejects_amount_mismatch(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo - 1000,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson("/api/v1/wallet/top-up/{$tx->reference}/verify")
            ->assertStatus(422);

        $this->assertSame('pending', $tx->fresh()->status);
    }

    public function test_status_is_read_only(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake();

        $this->actingAs($user)->getJson("/api/v1/wallet/top-up/{$tx->reference}")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        Http::assertNothingSent();

        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(0, $wallet->available_kobo);
    }

    public function test_webhook_charge_success_credits_wallet(): void
    {
        [, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                    'paid_at' => now()->toIso8601String(),
                ],
            ], 200),
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'id' => 9001,
            'data' => ['reference' => $tx->reference],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, self::PAYSTACK_SECRET),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $tx->refresh();
        $this->assertSame('success', $tx->status);
        $this->assertSame(1, WebhookEvent::query()->count());

        $wallet = $tx->wallet->fresh();
        $this->assertSame($tx->amount_kobo, $wallet->available_kobo);
    }

    public function test_webhook_dedup_prevents_double_credit(): void
    {
        [, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'id' => 9002,
            'data' => ['reference' => $tx->reference],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha512', $payload, self::PAYSTACK_SECRET);

        $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame(1, WebhookEvent::query()->count());
        $this->assertSame(1, $tx->wallet->transactions()->count());
    }

    public function test_webhook_charge_failed_marks_transaction_failed(): void
    {
        [, $tx] = $this->seedPendingTopUp();

        $payload = json_encode([
            'event' => 'charge.failed',
            'id' => 9003,
            'data' => [
                'reference' => $tx->reference,
                'status' => 'failed',
                'gateway_response' => 'Declined',
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $payload, self::PAYSTACK_SECRET),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame('failed', $tx->fresh()->status);
    }

    public function test_reconcile_pending_uses_shared_verify_path(): void
    {
        [, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $this->assertTrue(app(TopUpService::class)->reconcilePending($tx));
        $this->assertSame('success', $tx->fresh()->status);
        $this->assertSame($tx->amount_kobo, $tx->wallet->fresh()->available_kobo);
    }

    public function test_verify_abandoned_keeps_pending_without_credit(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'abandoned',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson("/api/v1/wallet/top-up/{$tx->reference}/verify")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame('pending', $tx->fresh()->status);
        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(0, $wallet->available_kobo);
    }

    public function test_reconcile_pending_endpoint_credits_user_top_ups(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/reconcile-pending')
            ->assertOk()
            ->assertJsonPath('data.reconciled', 1)
            ->assertJsonPath('data.references.0', $tx->reference);

        $this->assertSame('success', $tx->fresh()->status);
    }

    public function test_reconcile_pending_with_reference_only_reconciles_that_tx(): void
    {
        [$user, $tx] = $this->seedPendingTopUp();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => $tx->amount_kobo,
                    'reference' => $tx->reference,
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/reconcile-pending', [
            'reference' => $tx->reference,
        ])
            ->assertOk()
            ->assertJsonPath('data.reconciled', 1)
            ->assertJsonPath('data.references.0', $tx->reference);
    }

    /**
     * @return array{0: User, 1: PaymentGatewayTransaction}
     */
    private function seedPendingTopUp(): array
    {
        $user = User::factory()->create();
        $wallet = app(WalletProvisioner::class)->forUser($user);

        $tx = PaymentGatewayTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'driver' => 'paystack',
            'purpose' => 'top_up',
            'idempotency_key' => 'seed-'.uniqid('', true),
            'reference' => 'TU-'.strtoupper(substr(uniqid('', true), -16)),
            'amount_kobo' => 100_000,
            'status' => 'pending',
            'authorization_url' => 'https://checkout.paystack.com/test',
        ]);

        return [$user, $tx];
    }
}
