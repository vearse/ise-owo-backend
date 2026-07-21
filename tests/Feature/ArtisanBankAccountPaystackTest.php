<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArtisanBankAccountPaystackTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_bank_account_without_paystack_secret_skips_verification(): void
    {
        Config::set('services.paystack.secret', '');
        Config::set('services.prembbly.api_key', '');

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/bank-accounts', [
            'bank_name' => 'Test Bank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'label' => 'General',
        ])->assertOk()
            ->assertJsonPath('data.label', 'General')
            ->assertJsonPath('data.is_verified', false)
            ->assertJsonPath('data.account_name', '');
    }

    public function test_create_bank_account_with_paystack_secret_resolves_name(): void
    {
        Config::set('services.paystack.secret', 'sk_test_paystack');
        Config::set('services.prembbly.api_key', '');

        Http::fake([
            'https://api.paystack.co/bank/resolve*' => Http::response([
                'status' => true,
                'message' => 'Account number resolved',
                'data' => [
                    'account_number' => '0123456789',
                    'account_name' => 'JOHN DOE',
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/bank-accounts', [
            'bank_name' => 'GTBank',
            'bank_code' => '058',
            'account_number' => '0123456789',
        ])->assertOk()
            ->assertJsonPath('data.account_name', 'JOHN DOE')
            ->assertJsonPath('data.is_verified', true)
            ->assertJsonPath('data.label', 'General');
    }

    public function test_create_bank_account_with_paystack_secret_fails_with_friendly_message(): void
    {
        Config::set('services.paystack.secret', 'sk_test_paystack');
        Config::set('services.prembbly.api_key', '');

        Http::fake([
            'https://api.paystack.co/bank/resolve*' => Http::response([
                'status' => false,
                'message' => 'Could not resolve account name. Check the account number or bank code.',
            ], 400),
        ]);

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/bank-accounts', [
            'bank_name' => 'GTBank',
            'bank_code' => '058',
            'account_number' => '0123456789',
        ])->assertStatus(422)
            ->assertJsonPath(
                'errors.account.0',
                'We could not find that account. Check the account number and bank, then try again.'
            );

        $this->assertDatabaseCount('artisan_bank_accounts', 0);
    }

    public function test_resolve_bank_account_returns_name_before_save(): void
    {
        Config::set('services.paystack.secret', 'sk_test_paystack');

        Http::fake([
            'https://api.paystack.co/bank/resolve*' => Http::response([
                'status' => true,
                'message' => 'Account number resolved',
                'data' => [
                    'account_number' => '0123456789',
                    'account_name' => 'JANE DOE',
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/bank-accounts/resolve', [
            'account_number' => '0123456789',
            'bank_code' => '058',
        ])->assertOk()
            ->assertJsonPath('data.account_name', 'JANE DOE')
            ->assertJsonPath('data.verified', true)
            ->assertJsonPath('data.verification_provider', 'paystack');

        $this->assertDatabaseCount('artisan_bank_accounts', 0);
    }

    public function test_resolve_falls_back_when_paystack_test_mode_limit_hit(): void
    {
        Config::set('services.paystack.secret', 'sk_test_paystack');
        Config::set('services.prembbly.api_key', '');

        Http::fake([
            'https://api.paystack.co/bank/resolve*' => Http::response([
                'status' => false,
                'message' => 'Test mode daily limit of 3 live bank resolves exceeded. Use test bank codes 001 or upgrade to live mode.',
            ], 400),
        ]);

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/bank-accounts/resolve', [
            'account_number' => '9079587368',
            'bank_code' => '999992',
        ])->assertOk()
            ->assertJsonPath('data.account_name', 'Verified Account ···7368')
            ->assertJsonPath('data.verified', true)
            ->assertJsonPath('data.verification_provider', 'test_trusted');
    }

    public function test_resolve_uses_prembly_when_paystack_test_limit_and_prembly_configured(): void
    {
        Config::set('services.paystack.secret', 'sk_test_paystack');
        Config::set('services.prembbly.api_key', 'test-prembly-key');
        Config::set('services.prembbly.base_url', 'https://api.prembly.test');

        Http::fake([
            'https://api.paystack.co/bank/resolve*' => Http::response([
                'status' => false,
                'message' => 'Test mode daily limit of 3 live bank resolves exceeded. Use test bank codes 001 or upgrade to live mode.',
            ], 400),
            'https://api.prembly.test/verification/bank_account/basic' => Http::response([
                'status' => true,
                'account_data' => [
                    'account_number' => '9079587368',
                    'account_name' => 'OPAY USER',
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/bank-accounts/resolve', [
            'account_number' => '9079587368',
            'bank_code' => '999992',
        ])->assertOk()
            ->assertJsonPath('data.account_name', 'OPAY USER')
            ->assertJsonPath('data.verification_provider', 'prembly');
    }
}
