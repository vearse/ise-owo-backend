<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\ArtisanBankAccount;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Support\PayoutBankSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PayoutBankSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_from_account_includes_selected_bank_details(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);

        $bank = ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'bank_name' => 'GTBank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'account_name' => 'Test Artisan',
            'label' => 'Primary',
            'is_default' => true,
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        $snapshot = PayoutBankSnapshot::fromAccount($bank);

        $this->assertSame($bank->id, $snapshot['bank_account_id']);
        $this->assertSame('GTBank', $snapshot['bank_name']);
        $this->assertSame('Test Artisan', $snapshot['account_name']);
        $this->assertSame('···6789', $snapshot['account_number_masked']);
        $this->assertSame('Primary', $snapshot['label']);
    }
}
