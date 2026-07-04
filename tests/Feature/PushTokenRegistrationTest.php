<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserPushToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PushTokenRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_standalone_android_device_registers_expo_push_token(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $token = 'ExponentPushToken[abcDEF123456ghiJKL]';

        $this->postJson('/api/v1/push-tokens', [
            'token' => $token,
            'platform' => 'android',
            'device_id' => 'standalone-android-device-1',
            'app_version' => '1.0.4',
        ])->assertCreated();

        $this->assertDatabaseHas('user_push_tokens', [
            'user_id' => $user->id,
            'token' => $token,
            'platform' => 'android',
            'device_id' => 'standalone-android-device-1',
        ]);
    }

    public function test_reregistering_same_token_updates_owner_without_duplicating(): void
    {
        $first = User::factory()->create();
        $token = 'ExponentPushToken[sharedDEVICEtokenXYZ]';

        Sanctum::actingAs($first);
        $this->postJson('/api/v1/push-tokens', [
            'token' => $token,
            'platform' => 'android',
        ])->assertCreated();

        // Same physical device, new account signs in.
        $second = User::factory()->create();
        Sanctum::actingAs($second);
        $this->postJson('/api/v1/push-tokens', [
            'token' => $token,
            'platform' => 'android',
        ])->assertCreated();

        $this->assertSame(1, UserPushToken::query()->where('token', $token)->count());
        $this->assertDatabaseHas('user_push_tokens', [
            'token' => $token,
            'user_id' => $second->id,
        ]);
    }

    public function test_invalid_token_format_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/push-tokens', [
            'token' => 'not-a-real-expo-token',
            'platform' => 'android',
        ])->assertStatus(422);
    }
}
