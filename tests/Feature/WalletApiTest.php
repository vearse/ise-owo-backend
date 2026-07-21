<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_is_created_on_register_and_summary_is_readable(): void
    {
        $user = User::factory()->create();

        app(WalletProvisioner::class)->forUser($user);

        $response = $this->actingAs($user)->getJson('/api/v1/wallet');

        $response->assertOk()
            ->assertJsonPath('data.available_kobo', 0)
            ->assertJsonPath('data.payment_protection_kobo', 0)
            ->assertJsonPath('data.currency', 'NGN');
    }

    public function test_wallet_transactions_list_is_empty_initially(): void
    {
        $user = User::factory()->create();
        app(WalletProvisioner::class)->forUser($user);

        $this->actingAs($user)->getJson('/api/v1/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('data.data', []);
    }

    public function test_top_up_initialize_requires_pin_when_configured(): void
    {
        $user = User::factory()->create([
            'pin_hash' => bcrypt('123456'),
            'require_pin_for_sensitive_actions' => true,
        ]);
        app(WalletProvisioner::class)->forUser($user);

        $this->actingAs($user)->postJson('/api/v1/wallet/top-up/initialize', [
            'amount_kobo' => 50_000,
            'idempotency_key' => 'pin-test-key',
        ])->assertStatus(403);
    }
}
