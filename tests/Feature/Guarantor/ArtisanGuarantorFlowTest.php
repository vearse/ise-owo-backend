<?php

declare(strict_types=1);

namespace Tests\Feature\Guarantor;

use App\Enums\ArtisanGuarantorStatus;
use App\Enums\UserType;
use App\Jobs\Guarantor\SendGuarantorConfirmRequestJob;
use App\Models\Admin;
use App\Models\ArtisanGuarantor;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Artisan\GuarantorContactService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ArtisanGuarantorFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{artisan: User, profile: ArtisanProfile}
     */
    private function artisanWorld(?string $phone = null): array
    {
        $artisan = User::factory()->create([
            'user_type' => UserType::Artisan,
            'phone' => $phone ?? ('+23480'.fake()->unique()->numerify('########')),
        ]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
        ]);

        return compact('artisan', 'profile');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $phone = '08022222222', string $first = 'John'): array
    {
        return [
            'first_name' => $first,
            'last_name' => 'Adewale',
            'phone' => $phone,
            'email' => 'john@example.test',
            'guarantor_type' => 'colleague',
            'relationship_note' => 'Works with me',
            'consent_confirmed' => true,
        ];
    }

    #[Test]
    public function artisan_can_add_guarantor_and_self_confirm_dispatches_job(): void
    {
        Queue::fake();
        config(['guarantors.self_confirm_enabled' => true]);

        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/guarantors', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.guarantor.status', ArtisanGuarantorStatus::AwaitingGuarantor->value)
            ->assertJsonPath('data.summary.status', 'incomplete');

        Queue::assertPushed(SendGuarantorConfirmRequestJob::class);
        $this->assertDatabaseHas('artisan_guarantors', [
            'artisan_profile_id' => $world['profile']->id,
            'first_name' => 'John',
        ]);
    }

    #[Test]
    public function self_confirm_off_goes_straight_to_pending_review(): void
    {
        Queue::fake();
        config(['guarantors.self_confirm_enabled' => false]);

        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/guarantors', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.guarantor.status', ArtisanGuarantorStatus::PendingReview->value);

        Queue::assertNotPushed(SendGuarantorConfirmRequestJob::class);
    }

    #[Test]
    public function cannot_add_more_than_three_guarantors(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08020000001', 'Ada'))->assertCreated();
        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08020000002', 'Bola'))->assertCreated();
        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08020000003', 'Chidi'))->assertCreated();
        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08020000004', 'Dare'))
            ->assertStatus(422);
    }

    #[Test]
    public function duplicate_phone_is_rejected(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08023334444'))->assertCreated();
        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08023334444', 'Other'))
            ->assertStatus(422);
    }

    #[Test]
    public function cannot_list_self_as_guarantor(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $world = $this->artisanWorld('+2348011111111');
        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/guarantors', $this->payload('08011111111'))
            ->assertStatus(422);
    }

    #[Test]
    public function two_approvals_unlock_reliable_and_public_flag(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $g1 = $this->postJson('/api/v1/artisan/guarantors', $this->payload('08025550001', 'Ada'))
            ->json('data.guarantor.uuid');
        $g2 = $this->postJson('/api/v1/artisan/guarantors', $this->payload('08025550002', 'Bola'))
            ->json('data.guarantor.uuid');

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'guarantor-admin@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $first = ArtisanGuarantor::query()->where('uuid', $g1)->firstOrFail();
        $second = ArtisanGuarantor::query()->where('uuid', $g2)->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.verification.guarantors.approve', $first))
            ->assertRedirect();
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.verification.guarantors.approve', $second))
            ->assertRedirect();

        $world['profile']->refresh();
        $this->assertSame('verified', $world['profile']->guarantor_verification_status);

        Sanctum::actingAs(User::factory()->create(['user_type' => UserType::User]));
        $this->getJson('/api/v1/artisans/'.$world['profile']->id)
            ->assertOk()
            ->assertJsonPath('data.portfolio.is_reliable', true);
    }

    #[Test]
    public function approved_guarantor_cannot_be_edited(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $uuid = $this->postJson('/api/v1/artisan/guarantors', $this->payload('08026660001'))
            ->json('data.guarantor.uuid');
        $guarantor = ArtisanGuarantor::query()->where('uuid', $uuid)->firstOrFail();
        $guarantor->forceFill(['status' => ArtisanGuarantorStatus::Approved])->save();

        $this->patchJson('/api/v1/artisan/guarantors/'.$uuid, [
            'first_name' => 'Changed',
        ])->assertStatus(422);
    }

    #[Test]
    public function rejected_guarantor_can_be_replaced(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $world = $this->artisanWorld();
        Sanctum::actingAs($world['artisan']);

        $uuid = $this->postJson('/api/v1/artisan/guarantors', $this->payload('08027770001'))
            ->json('data.guarantor.uuid');
        ArtisanGuarantor::query()->where('uuid', $uuid)->update([
            'status' => ArtisanGuarantorStatus::Rejected->value,
            'rejection_reason' => 'Invalid information',
        ]);

        $this->postJson('/api/v1/artisan/guarantors/'.$uuid.'/replace', $this->payload('08027770002', 'Mary'))
            ->assertOk()
            ->assertJsonPath('data.guarantor.first_name', 'Mary');

        $this->assertSoftDeleted('artisan_guarantors', ['uuid' => $uuid]);
    }

    #[Test]
    public function guarantor_confirm_token_moves_to_pending_review(): void
    {
        config(['guarantors.self_confirm_enabled' => true]);
        $world = $this->artisanWorld();

        $guarantor = ArtisanGuarantor::query()->create([
            'artisan_profile_id' => $world['profile']->id,
            'first_name' => 'Kin',
            'last_name' => 'Person',
            'phone_e164' => '+2348033333333',
            'guarantor_type' => 'friend',
            'consent_confirmed_at' => now(),
            'status' => ArtisanGuarantorStatus::AwaitingGuarantor,
        ]);

        /** @var GuarantorContactService $contact */
        $contact = app(GuarantorContactService::class);
        $token = $contact->issueToken($guarantor);

        $this->post('/guarantors/confirm/'.$token, [
            'knows_artisan' => true,
            'agrees_to_guarantee' => true,
            'details_correct' => true,
        ])->assertOk();

        $guarantor->refresh();
        $this->assertSame(ArtisanGuarantorStatus::PendingReview, $guarantor->status);
        $this->assertNotNull($guarantor->guarantor_confirmed_at);
        $this->assertNull($guarantor->confirm_token_hash);
    }

    #[Test]
    public function artisan_cannot_manage_another_artisans_guarantor(): void
    {
        config(['guarantors.self_confirm_enabled' => false]);
        $owner = $this->artisanWorld('+2348091110001');
        Sanctum::actingAs($owner['artisan']);
        $uuid = $this->postJson('/api/v1/artisan/guarantors', $this->payload('08028880001'))
            ->json('data.guarantor.uuid');

        $other = $this->artisanWorld('+2348091110002');
        Sanctum::actingAs($other['artisan']);
        $this->deleteJson('/api/v1/artisan/guarantors/'.$uuid)->assertNotFound();
    }

    #[Test]
    public function admin_with_verify_permission_can_open_guarantor_queue(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-guarantor@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.verification.guarantors.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Artisans/GuarantorVerification'));
    }
}
