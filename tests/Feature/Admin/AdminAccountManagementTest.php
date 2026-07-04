<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminAccountManagementTest extends TestCase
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
    public function operations_admin_cannot_open_admins_section(): void
    {
        $ops = Admin::query()->create([
            'name' => 'Ops User',
            'email' => 'ops-panel@test.example',
            'password' => Hash::make('Secret123'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $ops->syncRoles(['operations_admin']);

        $this->actingAs($ops, 'admin')
            ->get(route('admin.admins.index'))
            ->assertForbidden();
    }

    #[Test]
    public function super_admin_can_create_assignable_role_admin(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super, 'admin')
            ->post(route('admin.admins.store'), [
                'name' => 'Finance Person',
                'email' => 'finance-panel@iseowoapp.com',
                'password' => 'Secret123',
                'password_confirmation' => 'Secret123',
                'role' => 'finance_admin',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $created = Admin::query()->where('email', 'finance-panel@iseowoapp.com')->firstOrFail();
        $this->assertTrue($created->hasRole('finance_admin'));
    }

    #[Test]
    public function cannot_create_admin_with_non_iseowoapp_email(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super, 'admin')
            ->post(route('admin.admins.store'), [
                'name' => 'Invalid Email',
                'email' => 'finance-panel@test.example',
                'password' => 'Secret123',
                'password_confirmation' => 'Secret123',
                'role' => 'finance_admin',
            ])
            ->assertSessionHasErrors(['email']);
    }

    #[Test]
    public function cannot_assign_super_admin_via_store(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super, 'admin')
            ->post(route('admin.admins.store'), [
                'name' => 'Fake Super',
                'email' => 'fake-super@test.example',
                'password' => 'Secret123',
                'password_confirmation' => 'Secret123',
                'role' => 'super_admin',
            ])
            ->assertSessionHasErrors(['role']);
    }

    #[Test]
    public function cannot_suspend_last_active_super_admin(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super, 'admin')
            ->patch(route('admin.admins.suspend', $super))
            ->assertSessionHasErrors(['admin']);
    }
}
