<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppSettingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_auth_me_includes_customer_booking_kyc_threshold(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.customer_booking_kyc_job_threshold', 1);

        AppSetting::putInt(AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD, 7);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.customer_booking_kyc_job_threshold', 7);
    }
}
