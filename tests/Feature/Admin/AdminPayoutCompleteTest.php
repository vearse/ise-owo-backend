<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\PayoutRequestStatus;
use App\Enums\PayoutSpeed;
use App\Enums\WalletTransactionType;
use App\Models\Admin;
use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Services\Payments\AdminPayoutService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminPayoutCompleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function superAdmin(): Admin
    {
        return Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    #[Test]
    public function admin_can_mark_queued_payout_as_sent(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $wallet = app(WalletProvisioner::class)->forUser($user);

        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 500000,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup',
        );

        ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'bank_name' => 'Test Bank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'account_name' => 'Test Artisan',
            'is_default' => true,
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        $payout = PayoutRequest::query()->create([
            'artisan_profile_id' => $profile->id,
            'wallet_id' => $wallet->id,
            'amount_kobo' => 200000,
            'fee_kobo' => 0,
            'net_kobo' => 200000,
            'speed' => PayoutSpeed::Instant,
            'status' => PayoutRequestStatus::Queued,
            'bank_snapshot' => ['bank_name' => 'Test Bank'],
            'idempotency_key' => 'payout:test:admin',
        ]);

        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.payments.payouts.complete', $payout->uuid))
            ->assertRedirect();

        $payout->refresh();
        $this->assertSame(PayoutRequestStatus::Completed, $payout->status);
        $this->assertSame($admin->id, $payout->admin_actor_id);
        $this->assertNotNull($payout->processed_at);
    }

    #[Test]
    public function service_marks_payout_completed_with_admin_actor(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $wallet = app(WalletProvisioner::class)->forUser($user);

        $payout = PayoutRequest::query()->create([
            'artisan_profile_id' => $profile->id,
            'wallet_id' => $wallet->id,
            'amount_kobo' => 100000,
            'fee_kobo' => 0,
            'net_kobo' => 100000,
            'speed' => PayoutSpeed::Standard,
            'scheduled_for' => now()->addDays(4),
            'status' => PayoutRequestStatus::Queued,
            'bank_snapshot' => ['bank_name' => 'Test Bank'],
            'idempotency_key' => 'payout:test:service',
        ]);

        $admin = $this->superAdmin();

        app(AdminPayoutService::class)->approveAndComplete($payout, $admin);

        $payout->refresh();
        $this->assertSame(PayoutRequestStatus::Completed, $payout->status);
        $this->assertSame($admin->id, $payout->admin_actor_id);
    }
}
