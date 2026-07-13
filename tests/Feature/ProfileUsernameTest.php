<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileUsernameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_user_can_check_username_availability(): void
    {
        User::factory()->create([
            'username' => 'taken_name',
        ]);

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'username' => 'my_user',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/profile/username/check?username=free_name')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.username', 'free_name');

        $this->getJson('/api/v1/profile/username/check?username=taken_name')
            ->assertOk()
            ->assertJsonPath('data.available', false);
    }

    public function test_user_can_update_username_once_per_three_days(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'username' => 'old_name',
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/profile', ['username' => 'new_name'])
            ->assertOk()
            ->assertJsonPath('data.username', 'new_name');

        $user->refresh();
        $this->assertNotNull($user->username_updated_at);

        Carbon::setTestNow(now()->addDay());

        $this->putJson('/api/v1/profile', ['username' => 'another_name'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username']);

        Carbon::setTestNow(now()->addDays(3));

        $this->putJson('/api/v1/profile', ['username' => 'another_name'])
            ->assertOk()
            ->assertJsonPath('data.username', 'another_name');

        Carbon::setTestNow();
    }

    public function test_username_rejects_invalid_format(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'username' => 'valid_user',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/profile/username/check?username=ab')
            ->assertOk()
            ->assertJsonPath('data.available', false);

        $this->putJson('/api/v1/profile', ['username' => '.invalid'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }
}
