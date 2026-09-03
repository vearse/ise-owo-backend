<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\Payments\FeeQuoteService;
use App\Services\Payments\PlatformFeesPromoService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformFeesPromoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_default_fees_free_until_is_july_17_2026(): void
    {
        $service = app(PlatformFeesPromoService::class);

        $this->assertSame('2026-07-17', $service->feesFreeUntilDate());
    }

    public function test_fee_quote_zeros_booking_and_platform_fees_during_promo(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $quote = app(FeeQuoteService::class)->quoteFromServiceAmountNgn(100_000.0);

        $this->assertTrue($quote['fees_promo_active']);
        $this->assertSame('2026-07-17', $quote['fees_free_until']);
        $this->assertSame(0, $quote['booking_fee_kobo']);
        $this->assertSame(0, $quote['platform_fee_kobo']);
        $this->assertSame(0.0, $quote['booking_fee_percent']);
        $this->assertSame(0.0, $quote['platform_fee_percent']);
    }

    public function test_fee_quote_applies_normal_fees_after_promo_end_date(): void
    {
        Carbon::setTestNow('2026-07-18 12:00:00');

        $quote = app(FeeQuoteService::class)->quoteFromServiceAmountNgn(100_000.0);

        $this->assertFalse($quote['fees_promo_active']);
        $this->assertGreaterThan(0, $quote['booking_fee_kobo']);
        $this->assertGreaterThan(0, $quote['platform_fee_kobo']);
    }

    public function test_fee_quote_stays_free_on_last_day_of_promo(): void
    {
        Carbon::setTestNow('2026-07-17 23:59:00');

        $quote = app(FeeQuoteService::class)->quoteFromServiceAmountNgn(50_000.0);

        $this->assertTrue($quote['fees_promo_active']);
        $this->assertSame(0, $quote['booking_fee_kobo']);
        $this->assertSame(0, $quote['platform_fee_kobo']);
    }

    public function test_admin_can_update_fees_free_until_setting(): void
    {
        Carbon::setTestNow('2026-07-01 12:00:00');

        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings/Index')
                ->where('fees_free_until', '2026-07-17')
                ->where('fees_promo_active', true));

        $this->actingAs($admin, 'admin')
            ->patch('/admin/settings', [
                'customer_booking_kyc_job_threshold' => 2,
                'chat_open_at_job_status' => 'accepted',
                'fees_free_until' => '2026-09-30',
                'pre_booking_inactivity_hours' => 72,
                'pre_booking_expiry_nudge_hours' => 12,
                'recurring_billing_weekly_day' => 3,
                'recurring_billing_monthly_day' => 28,
                'mobile_latest_version' => '1.1.3',
                'mobile_require_latest' => false,
                'artisan_browse_card_section_header' => 'Browse',
                'artisan_browse_card_headlines' => "Line one\nLine two",
                'artisan_browse_card_headline_rotate_hours' => 24,
                'artisan_browse_card_promo_line_2' => 'Promo 2',
                'artisan_browse_card_promo_line_3' => 'Promo 3',
                'video_upload_max_mb' => 100,
                'showcase_max_active' => 1,
                'showcase_lifetime_hours' => 72,
                'showcase_open' => true,
                'showcase_opens_at' => '',
            ])
            ->assertRedirect();

        $this->assertSame('2026-09-30', AppSetting::getString(AppSetting::KEY_FEES_FREE_UNTIL, ''));
        $this->assertTrue(app(PlatformFeesPromoService::class)->isActive());

        Carbon::setTestNow('2026-10-01 12:00:00');
        AppSetting::forgetCacheForKey(AppSetting::KEY_FEES_FREE_UNTIL);

        $this->assertFalse(app(PlatformFeesPromoService::class)->isActive());
    }

    public function test_auth_me_includes_fees_promo_payload(): void
    {
        Carbon::setTestNow('2026-07-01 12:00:00');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.fees_promo.launch_promo.active', true)
            ->assertJsonPath('data.fees_promo.launch_promo.free_until', '2026-07-17')
            ->assertJsonPath('data.fees_promo.launch_promo.label', 'Launch promo')
            ->assertJsonPath('data.fees_promo.welcome_credits.label', 'Welcome credits')
            ->assertJsonStructure([
                'data' => [
                    'fees_promo' => [
                        'launch_promo' => ['active', 'free_until', 'label'],
                        'booking_fee_percent',
                        'platform_fee_percent',
                        'welcome_credits' => [
                            'label',
                            'free_booking_fees_allowance',
                            'free_booking_fees_remaining',
                        ],
                        'early_adopter' => ['label', 'active', 'threshold', 'extra_allowance'],
                    ],
                ],
            ]);
    }
}
