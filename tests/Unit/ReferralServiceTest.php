<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Referral\ReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReferralServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_apply_referral_sets_referred_by_and_increments_count(): void
    {
        $referrer = User::factory()->create();
        $code = $referrer->referral_code;
        $this->assertNotEmpty($code);

        $newUser = User::factory()->create();

        DB::transaction(function () use ($newUser, $code): void {
            app(ReferralService::class)->applyReferralToNewUser($newUser, $code);
        });

        $this->assertSame($referrer->id, $newUser->fresh()->referred_by_user_id);
        $this->assertSame(1, $referrer->fresh()->referral_signup_count);
    }

    public function test_invalid_referral_code_is_ignored_without_error(): void
    {
        $newUser = User::factory()->create();

        app(ReferralService::class)->applyReferralToNewUser($newUser, 'NOTREAL1');

        $this->assertNull($newUser->fresh()->referred_by_user_id);
    }
}
