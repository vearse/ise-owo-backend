<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobEscrowStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RefundRecordStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\RefundRecord;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminFinanceSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_dashboard_shows_admin_wallet_instead_of_completed_job_value(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $wallet = Wallet::query()->create([
            'user_id' => $customer->id,
            'available_kobo' => 0,
            'escrow_kobo' => 50_000,
            'currency' => 'NGN',
            'status' => 'active',
        ]);

        [$job, $service] = $this->createJobWithService($customer, JobStatus::Completed);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'customer_wallet_id' => $wallet->id,
            'escrow_status' => JobEscrowStatus::Released,
            'service_amount_kobo' => 1_000_000,
            'booking_fee_kobo' => 25_000,
            'platform_fee_kobo' => 47_500,
            'released_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('metrics.admin_wallet_kobo', 72_500)
                ->where('metrics.booking_fees_kobo', 25_000)
                ->where('metrics.platform_fees_kobo', 47_500)
                ->missing('metrics.revenue_month')
            );
    }

    public function test_payments_page_includes_finance_summary_cards(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $wallet = Wallet::query()->create([
            'user_id' => $customer->id,
            'available_kobo' => 0,
            'escrow_kobo' => 0,
            'currency' => 'NGN',
            'status' => 'active',
        ]);

        [$job] = $this->createJobWithService($customer, JobStatus::Cancelled);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'customer_wallet_id' => $wallet->id,
            'escrow_status' => JobEscrowStatus::Refunded,
            'booking_fee_kobo' => 10_000,
        ]);

        RefundRecord::query()->create([
            'job_id' => $job->id,
            'party' => 'cancel',
            'rule_applied' => 'customer_cancel_early',
            'amounts' => [
                'customer_refund_kobo' => 90_000,
                'booking_fee_forfeited_kobo' => 10_000,
            ],
            'status' => RefundRecordStatus::Completed,
            'completed_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Payments/Index')
                ->where('summary.admin_wallet_kobo', 10_000)
                ->where('summary.booking_fees_kobo', 10_000)
                ->where('summary.refunds_issued_kobo', 90_000)
                ->has('summary.platform_fees_kobo')
                ->has('summary.escrow_held_kobo')
            );
    }

    /**
     * @return array{0: Job, 1: Service}
     */
    private function createJobWithService(User $customer, JobStatus $status): array
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-finance-'.Str::random(6),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Fix tap',
            'slug' => 'fix-tap-finance-'.Str::random(6),
            'price' => 10_000,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Finance test job',
            'status' => $status,
            'publication_status' => JobPublicationStatus::Published,
            'agreed_price' => 10_000,
            'completed_at' => $status === JobStatus::Completed ? now() : null,
        ]);

        return [$job, $service];
    }
}
