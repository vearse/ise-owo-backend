<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\PaymentAuditLog;
use App\Models\User;
use App\Services\Payments\PaymentAuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PaymentAuditLogActorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_logs_user_actor_for_artisan_initiated_events(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);

        app(PaymentAuditLogger::class)->log('payout.requested', $profile, $user, ['amount_kobo' => 1000]);

        $log = PaymentAuditLog::query()->firstOrFail();

        $this->assertSame('payout.requested', $log->action);
        $this->assertSame($user->id, $log->user_actor_id);
        $this->assertNull($log->admin_actor_id);
    }

    public function test_logs_admin_actor_for_admin_initiated_events(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        app(PaymentAuditLogger::class)->log('payout.completed', null, $admin);

        $log = PaymentAuditLog::query()->firstOrFail();

        $this->assertSame($admin->id, $log->admin_actor_id);
        $this->assertNull($log->user_actor_id);
    }
}
