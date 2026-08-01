<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserType;
use App\Enums\WalletTransactionType;
use App\Models\Admin;
use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminWalletsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_with_payments_view_can_load_wallets_page(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $customer = User::factory()->create(['user_type' => UserType::User]);

        Wallet::query()->create([
            'user_id' => $customer->id,
            'available_kobo' => 10_000,
            'escrow_kobo' => 5_000,
            'service_fee_reserved_kobo' => 0,
            'currency' => 'NGN',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.wallets'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Payments/Wallets')
                ->has('wallets.data', 1)
                ->where('wallets.data.0.user_name', $customer->name)
                ->where('wallets.data.0.available_kobo', 10_000)
                ->where('overview.wallet_count', 1)
            );
    }

    public function test_artisan_wallet_includes_bank_accounts_in_list_and_drawer(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create(['user_id' => $artisanUser->id]);

        $wallet = Wallet::query()->create([
            'user_id' => $artisanUser->id,
            'available_kobo' => 50_000,
            'escrow_kobo' => 0,
            'service_fee_reserved_kobo' => 0,
            'currency' => 'NGN',
            'status' => 'active',
        ]);

        ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'bank_name' => 'GTBank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'account_name' => 'Test Artisan',
            'is_default' => true,
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        WalletTransaction::query()->create([
            'wallet_id' => $wallet->id,
            'type' => WalletTransactionType::TopUp,
            'direction' => 'credit',
            'amount_kobo' => 50_000,
            'available_after_kobo' => 50_000,
            'escrow_after_kobo' => 0,
            'idempotency_key' => 'admin-wallets-test:top-up',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.wallets', ['wallet_id' => $wallet->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Payments/Wallets')
                ->where('selected_wallet_id', $wallet->id)
                ->where('drawer.user_name', $artisanUser->name)
                ->has('drawer.bank_accounts', 1)
                ->where('drawer.bank_accounts.0.bank_name', 'GTBank')
                ->has('drawer_transactions.data', 1)
                ->where('drawer_transactions.data.0.type', 'top_up')
            );
    }

    public function test_guest_cannot_access_wallets_page(): void
    {
        $this->get(route('admin.payments.wallets'))
            ->assertUnauthorized();
    }
}
