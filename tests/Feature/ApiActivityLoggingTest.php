<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

final class ApiActivityLoggingTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_get_requests_do_not_create_activity_logs_but_mutations_do(): void
    {
        $customer = User::factory()->create(['user_type' => \App\Enums\UserType::User]);

        $country = Country::query()->create([
            'name' => 'Nigeria',
            'code' => 'NG',
            'phone_code' => '+234',
            'currency_code' => 'NGN',
            'currency_symbol' => 'N',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'name' => 'Lagos',
            'code' => 'LA',
            'is_active' => true,
        ]);
        $lga = Lga::query()->create([
            'state_id' => $state->id,
            'name' => 'Ikeja',
            'is_active' => true,
        ]);

        Sanctum::actingAs($customer);

        AuditLog::query()->delete();
        $this->assertSame(0, AuditLog::query()->count());

        $this->getJson('/api/v1/user/locations')->assertOk();
        $this->assertSame(0, AuditLog::query()->count(), 'GET should not create activity log rows.');

        $this->postJson('/api/v1/user/locations', [
            'label' => 'Home',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '10 Allen Ave',
            'is_default' => true,
        ])->assertCreated();

        $this->assertSame(1, AuditLog::query()->count());

        $log = AuditLog::query()->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('location.created', $log->action);
    }

    public function test_conversation_endpoints_are_not_activity_logged(): void
    {
        $data = $this->seedAcceptedJobWithConversation();
        Sanctum::actingAs($data['customer']);

        AuditLog::query()->delete();

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/read")->assertOk();
        $this->assertSame(0, AuditLog::query()->count(), 'Conversation read should not create activity log rows.');

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'text',
            'body' => 'Hello from test',
        ])->assertCreated();
        $this->assertSame(0, AuditLog::query()->count(), 'Conversation messages should not create activity log rows.');
    }

    public function test_push_token_endpoints_are_not_activity_logged(): void
    {
        $user = User::factory()->create(['user_type' => \App\Enums\UserType::User]);
        Sanctum::actingAs($user);

        AuditLog::query()->delete();

        $this->postJson('/api/v1/push-tokens', [
            'token' => 'ExponentPushToken[test-token]',
            'platform' => 'android',
        ])->assertCreated();

        $this->assertSame(0, AuditLog::query()->count(), 'Push token registration should not create activity log rows.');

        $this->deleteJson('/api/v1/push-tokens', [
            'token' => 'ExponentPushToken[test-token]',
        ])->assertOk();

        $this->assertSame(0, AuditLog::query()->count(), 'Push token revocation should not create activity log rows.');
    }
}
