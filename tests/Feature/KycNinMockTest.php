<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KycNinMockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_nin_verify_with_mocked_qoreid(): void
    {
        Config::set('identity.driver', 'qoreid');
        Config::set('services.qoreid.token', 'test-token');
        Config::set('services.qoreid.base_url', 'https://api.qoreid.test');

        Http::fake([
            'https://api.qoreid.test/*' => Http::response([
                'firstname' => 'John',
                'lastname' => 'Doe',
                'gender' => 'Male',
            ], 200),
        ]);

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'name' => 'John Doe',
        ]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/kyc/verify-nin', [
            'nin' => '12345678901',
        ])->assertOk()
            ->assertJsonPath('data.success', true);

        $this->assertTrue($user->fresh()->kyc->nin_verified);
        $this->assertSame('Male', $user->fresh()->kyc->nin_gender);
    }

    public function test_nin_verify_with_mocked_prembbly(): void
    {
        Config::set('identity.driver', 'prembbly');
        Config::set('services.prembbly.api_key', 'test-prembbly-key');
        Config::set('services.prembbly.base_url', 'https://api.prembly.test');

        Http::fake([
            'https://api.prembly.test/verification/vnin-basic' => function ($request) {
                $this->assertSame('test-prembbly-key', $request->header('x-api-key')[0] ?? null);
                $this->assertSame('12345678901', $request->data()['number'] ?? null);

                return Http::response([
                    'status' => true,
                    'response_code' => '00',
                    'detail' => 'NIN Verification Successful',
                    'data' => [
                        'firstname' => 'Grace',
                        'surname' => 'Amanda',
                        'birthdate' => '23-05-1999',
                        'gender' => 'Female',
                    ],
                ], 200);
            },
        ]);

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'first_name' => 'Grace',
            'last_name' => 'Amanda',
            'name' => 'Grace Amanda',
        ]);
        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/kyc/verify-nin', [
            'nin' => '12345678901',
        ])->assertOk()
            ->assertJsonPath('data.success', true);

        $this->assertTrue($user->fresh()->kyc->nin_verified);
        $this->assertSame('Female', $user->fresh()->kyc->nin_gender);
    }

    public function test_save_nin_calls_real_identity_verification(): void
    {
        Config::set('identity.driver', 'qoreid');
        Config::set('services.qoreid.token', 'test-token');
        Config::set('services.qoreid.base_url', 'https://api.qoreid.test');

        Http::fake([
            'https://api.qoreid.test/*' => Http::response([
                'firstname' => 'John',
                'lastname' => 'Doe',
                'gender' => 'Male',
            ], 200),
        ]);

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'name' => 'John Doe',
        ]);

        $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/kyc/save-nin', [
            'nin' => '10987654321',
        ])->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.nin_verification_status', 'verified')
            ->assertJsonPath('data.kyc.nin', '10987654321')
            ->assertJsonPath('data.kyc.nin_status', 'verified')
            ->assertJsonPath('data.kyc.nin_verified', true);

        $this->assertTrue($user->fresh()->kyc->nin_verified);
    }
}
