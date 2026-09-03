<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AppSetting;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PlatformSettingsVideoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_update_video_upload_max_size(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->patch('/admin/settings', [
                'customer_booking_kyc_job_threshold' => 2,
                'chat_open_at_job_status' => 'accepted',
                'fees_free_until' => '2026-09-30',
                'pre_booking_inactivity_hours' => 72,
                'pre_booking_expiry_nudge_hours' => 12,
                'recurring_billing_weekly_day' => 3,
                'recurring_billing_monthly_day' => 28,
                'mobile_latest_version' => '1.0.0',
                'mobile_require_latest' => false,
                'artisan_browse_card_section_header' => 'Browse',
                'artisan_browse_card_headlines' => "Line one\nLine two",
                'artisan_browse_card_headline_rotate_hours' => 24,
                'artisan_browse_card_promo_line_2' => 'Promo 2',
                'artisan_browse_card_promo_line_3' => 'Promo 3',
                'video_upload_max_mb' => 150,
                'showcase_max_active' => 1,
                'showcase_lifetime_hours' => 72,
                'showcase_open' => true,
                'showcase_opens_at' => '',
            ])
            ->assertRedirect();

        $this->assertSame(
            150 * 1024 * 1024,
            AppSetting::getInt(AppSetting::KEY_VIDEO_UPLOAD_MAX_BYTES, 0),
        );
        $this->assertSame(1, AppSetting::getInt(AppSetting::KEY_SHOWCASE_MAX_ACTIVE, 0));
        $this->assertSame(72, AppSetting::getInt(AppSetting::KEY_SHOWCASE_LIFETIME_HOURS, 0));
        $this->assertTrue(AppSetting::getBool(AppSetting::KEY_SHOWCASE_OPEN, false));
    }
}
